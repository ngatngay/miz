<?php

class miz_cert
{
    private const DIR = '/var/lib/haproxy/cert';

    public static function exists(string $domain): bool
    {
        return is_file("/miz-data/acme/{$domain}/fullchain.cer")
            && is_file("/miz-data/acme/{$domain}/{$domain}.key");
    }

    private static function write(string $path, string $pem): ?string
    {
        $tmp = tempnam(dirname(self::DIR), 'miz-cert-');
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

    public static function commit(string $domain, array &$previous): ?string
    {
        $dir = "/miz-data/acme/{$domain}";
        $chain = file_get_contents("{$dir}/fullchain.cer");
        $key = file_get_contents("{$dir}/{$domain}.key");
        if (!$chain || !$key || !openssl_x509_check_private_key($chain, $key)) {
            return "Certificate hoặc private key không hợp lệ cho {$domain}";
        }

        $path = self::DIR . "/9-{$domain}.pem";
        $pem = rtrim($chain) . "\n" . $key;
        $old = is_file($path) ? file_get_contents($path) : null;
        if ($old === false) {
            return "Không đọc được {$path}";
        }
        if ($pem !== $old) {
            $error = self::write($path, $pem);
            if ($error !== null) {
                return $error;
            }
            $previous[$path] = $old;
        }
        return null;
    }

    public static function sync(array $active, array $previous): bool
    {
        foreach (glob(self::DIR . '/9-*.pem') as $path) {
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

        if (miz_haproxy::reload()) {
            return true;
        }

        foreach ($previous as $path => $old) {
            if ($old === null) {
                unlink($path);
            } else {
                $error = self::write($path, $old);
                if ($error !== null) {
                    error_log($error);
                }
            }
        }
        return false;
    }
}
