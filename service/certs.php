<?php

if (PHP_SAPI !== 'cli' || getenv('MIZ_SERVICE') !== 'true') {
    exit(1);
}

define('ACCESS', true);
define('START_TIME', time());
require '/miz/miz.php';

set_time_limit(0);
$reload = false;
$retry_at = [];

// CLEANUP
$cutoff = time() - 2 * MIZ_CERT_EXPIRED_DAY * 86400;
foreach (glob(MIZ_CERT_DIR . '/9-*.pem') as $path) {
    if (miz_cert_is_old($path, $cutoff) && unlink($path)) {
        $reload = true;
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

while (true) {
    // LOAD DOMAINS
    $groups = $DB->query(
        "SELECT `domains` FROM `domains`
         WHERE `status` = 'on' AND json_extract(`data`, '$.ssl_mode') = 'auto'"
    )->fetchAll(PDO::FETCH_COLUMN);

    $domains = [];
    foreach ($groups as $group) {
        foreach (explode("\n", trim($group, "\n")) as $domain) {
            if ($domain !== '' && !str_starts_with($domain, '*.')) {
                $domains[$domain] = true;
            }
        }
    }

    $retry_at = array_intersect_key($retry_at, $domains);
    $domains = array_keys($domains);
    $count = count($domains);
    $i = 0;

    // Reload after each 15-minute batch, including the final partial batch.
    do {
        $reload_start = time();
        $previous = [];

        while ($i < $count && time() - $reload_start < 900) {
            $domain = $domains[$i++];
            $dir = MIZ_CERT_ACME_HOME . "/{$domain}";
            $conf = "{$dir}/{$domain}.conf";

            // CHECK CERTIFICATE
            $action = null;
            $sync = miz_cert_exists($domain);
            if (($retry_at[$domain] ?? 0) <= time()) {
                if (!$sync) {
                    $action = '--issue --standalone --httpport 18082';
                } elseif (($config = @file_get_contents($conf)) === false) {
                    echo "Không đọc được {$conf}\n";
                    $retry_at[$domain] = time() + 3600;
                } elseif (!preg_match('/^Le_NextRenewTime=([\'"]?)([0-9]+)\1\r?$/m', $config, $match)
                    || time() >= (int) $match[2]
                ) {
                    $action = '--renew';
                }
            }

            // ISSUE / RENEW
            if ($action !== null) {
                $issue_start = time();
                $cmd = '/miz/bin/acme.sh --home ' . escapeshellarg(MIZ_CERT_ACME_HOME) . ' --server letsencrypt'
                    . " {$action} --keylength 2048 -d " . escapeshellarg($domain);
                $cmd_out = [];
                exec($cmd . ' 2>&1', $cmd_out, $cmd_code);

                // acme.sh returns 2 when renewal is not due.
                $sync = in_array($cmd_code, [0, 2], true) && miz_cert_exists($domain);
                if (!$sync) {
                    echo "ACME {$domain} ({$cmd_code}): " . implode(' ', array_slice($cmd_out, -10)) . "\n";
                    $retry_at[$domain] = time() + 3600;
                }
            }

            // SYNC PEM
            if ($sync) {
                $path = MIZ_CERT_DIR . "/9-{$domain}.pem";
                $chain = file_get_contents("{$dir}/fullchain.cer");
                $key = file_get_contents("{$dir}/{$domain}.key");
                $pem = rtrim($chain) . "\n" . $key;
                $old = is_file($path) ? file_get_contents($path) : null;

                if ($old === false) {
                    echo "Không đọc được {$path}\n";
                } elseif ($pem !== $old) {
                    $error = $chain && $key && openssl_x509_check_private_key($chain, $key)
                        ? miz_cert_write($path, $pem)
                        : "Certificate hoặc private key không hợp lệ cho {$domain}";
                    if ($error !== null) {
                        echo $error . "\n";
                    } else {
                        $previous[$path] = $old;
                        $reload = true;
                    }
                }
            }

            if ($action !== null) {
                $issue_end = time();
                sleep(max(0, MIZ_CERT_ISSUE_TIME - ($issue_end - $issue_start)) + 5);
            }
        }

        // RELOAD HAPROXY
        if (!$reload) {
            continue;
        }

        $cmd = 'systemctl reload haproxy';
        $cmd_out = [];
        exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
        if ($cmd_code === 0) {
            $reload = false;
            $previous = [];
            continue;
        }

        // ROLLBACK
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        foreach ($previous as $path => $old) {
            if ($old === null) {
                unlink($path);
            } else {
                $error = miz_cert_write($path, $old);
                if ($error !== null) {
                    echo $error . "\n";
                }
            }
        }
    } while ($i < $count);

    if (time() - START_TIME >= 86400) {
        exit;
    }
    sleep(300);
}
