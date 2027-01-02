<?php

define('MIZ_CERT_ACME_HOME', '/miz-data/acme');
define('MIZ_CERT_DIR', '/var/lib/haproxy/cert');
define('MIZ_CERT_TMP_FILE', '/miz-data/tmp/9-cert.pem');
define('MIZ_CERT_EXPIRED_DAY', 90);
define('MIZ_CERT_ISSUE_TIME', 60);

function miz_cert_exists(string $domain): bool
{
    return is_file(MIZ_CERT_ACME_HOME . "/{$domain}/fullchain.cer")
        && is_file(MIZ_CERT_ACME_HOME . "/{$domain}/{$domain}.key");
}

function miz_cert_write(string $path, string $pem): ?string
{
    try {
        if (
            file_put_contents(MIZ_CERT_TMP_FILE, $pem) !== strlen($pem)
            || !rename(MIZ_CERT_TMP_FILE, $path)
            || !chown($path, 'haproxy')
            || !chgrp($path, 'haproxy')
        ) {
            return "Không ghi được {$path}";
        }
    } finally {
        if (is_file(MIZ_CERT_TMP_FILE)) {
            unlink(MIZ_CERT_TMP_FILE);
        }
    }

    return null;
}

function miz_cert_is_old(string $path, int $cutoff): bool
{
    if (is_link($path) || !is_file($path)) {
        return false;
    }

    $mtime = filemtime($path);
    return $mtime !== false && $mtime < $cutoff;
}
