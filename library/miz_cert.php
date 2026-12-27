<?php

define('MIZ_CERT_ACME_HOME', '/miz-data/acme');
define('MIZ_CERT_DIR', '/var/lib/haproxy/cert');

function miz_cert_exists(string $domain): bool
{
    return is_file(MIZ_CERT_ACME_HOME . "/{$domain}/fullchain.cer")
        && is_file(MIZ_CERT_ACME_HOME . "/{$domain}/{$domain}.key");
}

function miz_cert_write(string $path, string $pem): ?string
{
    $tmp = tempnam(dirname(MIZ_CERT_DIR), 'miz-cert-');
    if (!$tmp) {
        return "Không tạo được file tạm cho {$path}";
    }

    try {
        if (file_put_contents($tmp, $pem) !== strlen($pem)
            || !chown($tmp, 'haproxy') || !chgrp($tmp, 'haproxy')
            || !rename($tmp, $path)
        ) {
            return "Không ghi được {$path}";
        }
    } finally {
        if (is_file($tmp)) {
            unlink($tmp);
        }
    }
    return null;
}

function miz_cert_commit(string $domain, array &$previous): ?string
{
    $dir = MIZ_CERT_ACME_HOME . "/{$domain}";
    $chain = file_get_contents("{$dir}/fullchain.cer");
    $key = file_get_contents("{$dir}/{$domain}.key");
    if (!$chain || !$key || !openssl_x509_check_private_key($chain, $key)) {
        return "Certificate hoặc private key không hợp lệ cho {$domain}";
    }

    $path = MIZ_CERT_DIR . "/9-{$domain}.pem";
    $pem = rtrim($chain) . "\n" . $key;
    $old = is_file($path) ? file_get_contents($path) : null;
    if ($old === false) {
        return "Không đọc được {$path}";
    }
    if ($pem !== $old) {
        $error = miz_cert_write($path, $pem);
        if ($error !== null) {
            return $error;
        }
        $previous[$path] = $old;
    }
    return null;
}

function miz_cert_sync(array $active, array $previous): bool
{
    foreach (glob(MIZ_CERT_DIR . '/9-*.pem') as $path) {
        $domain = substr(basename($path), 2, -4);
        if (!isset($active[$domain])) {
            $old = file_get_contents($path);
            if ($old !== false && unlink($path)) {
                $previous[$path] = $old;
            }
        }
    }

    if (!$previous) {
        return true;
    }

    $cmd = 'systemctl reload haproxy';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code === 0) {
        return true;
    }

    fwrite(STDERR, "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n");
    foreach ($previous as $path => $old) {
        if ($old === null) {
            unlink($path);
        } else {
            $error = miz_cert_write($path, $old);
            if ($error !== null) {
                fwrite(STDERR, $error . "\n");
            }
        }
    }
    return false;
}
