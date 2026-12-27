<?php

if (PHP_SAPI !== 'cli' || getenv('MIZ_SERVICE') !== 'true') {
    exit(1);
}

define('ACCESS', true);
define('START_TIME', time());
require '/miz/miz.php';

set_time_limit(0);

// CLEANUP
$cutoff = time() - 2 * MIZ_CERT_EXPIRED_DAY * 86400;
foreach (glob(MIZ_CERT_DIR . '/9-*.pem') as $path) {
    if (miz_cert_is_old($path, $cutoff)) {
        unlink($path);
    }
}

foreach (glob(MIZ_CERT_ACME_HOME . '/*.*', GLOB_ONLYDIR) as $dir) {
    if (is_link($dir)
        || !filter_var(basename($dir, '_ecc'), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || !miz_cert_is_old("{$dir}/ca.cer", $cutoff)
    ) {
        continue;
    }

    $cmd = 'rm -rf -- ' . escapeshellarg($dir);
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
    }
}

$retry_at = [];
$reload = false;
$reload_start = time();

while (true) {
    $next_retry_at = [];

    $stmt = $DB->query('SELECT * FROM `domains`');
    while ($row = $stmt->fetch()) {
        if ($row['status'] !== 'on') {
            continue;
        }

        $data = json_decode($row['data'], true);
        if ($data['ssl_mode'] !== 'auto') {
            continue;
        }

        foreach (explode("\n", trim($row['domains'], "\n")) as $domain) {
            if ($domain === '' || str_starts_with($domain, '*.')) {
                continue;
            }

            reload_certificates($reload, $reload_start);

            $dir = MIZ_CERT_ACME_HOME . "/{$domain}";
            $conf = "{$dir}/{$domain}.conf";
            $cert = "{$dir}/fullchain.cer";
            $path = MIZ_CERT_DIR . "/9-{$domain}.pem";

            // CHECK CERTIFICATE
            $action = null;
            $exists = miz_cert_exists($domain);
            $sync = false;
            if (($retry_at[$domain] ?? 0) > time()) {
                $next_retry_at[$domain] = $retry_at[$domain];
            } elseif (!$exists) {
                $action = '--issue --standalone --httpport 18082';
            } elseif (($config = @file_get_contents($conf)) === false) {
                echo "Không đọc được {$conf}\n";
                $next_retry_at[$domain] = time() + 3600;
            } elseif (!preg_match('/^Le_NextRenewTime=([\'"]?)([0-9]+)\1\r?$/m', $config, $match)
                || time() >= (int) $match[2]
            ) {
                $action = '--renew';
            }

            // ISSUE / RENEW
            if ($action !== null) {
                $issue_start = time();
                $cmd = '/miz/bin/acme.sh --home ' . escapeshellarg(MIZ_CERT_ACME_HOME) . ' --server letsencrypt'
                    . " {$action} --keylength 2048 -d " . escapeshellarg($domain);
                $cmd_out = [];
                exec($cmd . ' 2>&1', $cmd_out, $cmd_code);

                clearstatcache();
                $exists = miz_cert_exists($domain);
                // acme.sh returns 2 when renewal is not due.
                if ($cmd_code === 0 && $exists) {
                    $sync = true;
                } elseif ($cmd_code !== 2 || !$exists) {
                    echo "ACME {$domain} ({$cmd_code}): " . implode(' ', array_slice($cmd_out, -10)) . "\n";
                    $next_retry_at[$domain] = time() + 3600;
                }
            }

            // SYNC PEM
            if ($exists && ($sync || !is_file($path) || filemtime($path) < filemtime($cert))) {
                $chain = file_get_contents($cert);
                $key = file_get_contents("{$dir}/{$domain}.key");

                if ($chain && $key && openssl_x509_check_private_key($chain, $key)) {
                    $pem = rtrim($chain) . "\n" . $key;
                    $error = miz_cert_write($path, $pem);
                    if ($error !== null) {
                        echo $error . "\n";
                    } else {
                        $reload = true;
                    }
                } else {
                    echo "Certificate hoặc private key không hợp lệ cho {$domain}\n";
                }
            }

            if ($action !== null) {
                $issue_end = time();
                sleep(max(0, MIZ_CERT_ISSUE_TIME - ($issue_end - $issue_start)) + 5);
            }
        }
    }

    $retry_at = $next_retry_at;

    $stopping = time() - START_TIME >= 86400;
    reload_certificates($reload, $reload_start, $stopping);

    if ($stopping) {
        exit;
    }
    sleep(300);
}

function reload_certificates(bool &$reload, int &$reload_start, bool $force = false): void
{
    if (!$reload || (!$force && time() - $reload_start < 900)) {
        return;
    }

    $cmd = 'systemctl reload haproxy';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
    } else {
        $reload = false;
    }
    $reload_start = time();
}
