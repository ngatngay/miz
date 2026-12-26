<?php

class miz_haproxy
{
    public static function check_config(): bool
    {
        exec('haproxy -c -f /etc/haproxy/haproxy.cfg 2>&1', $output, $code);
        if ($code !== 0) {
            echo "HAProxy config error\n" . implode("\n", $output) . "\n";
            return false;
        }

        return true;
    }

    public static function reload(): bool
    {
        if (!self::check_config()) {
            return false;
        }

        exec('systemctl reload haproxy 2>&1', $output, $code);
        if ($code !== 0) {
            echo "HAProxy reload error\n" . implode("\n", $output) . "\n";
            return false;
        }

        return true;
    }
}
