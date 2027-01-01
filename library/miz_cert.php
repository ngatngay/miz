<?php

define('MIZ_CERT_ACME_HOME', '/miz-data/acme');
define('MIZ_CERT_DIR', '/var/lib/haproxy/cert');
define('MIZ_CERT_EXPIRED_DAY', 90);
define('MIZ_CERT_ISSUE_TIME', 60);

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
        if (
            file_put_contents($tmp, $pem) !== strlen($pem)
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

function miz_cert_is_old(string $path, int $cutoff): bool
{
    if (is_link($path) || !is_file($path)) {
        return false;
    }

    $mtime = filemtime($path);
    return $mtime !== false && $mtime < $cutoff;
}
