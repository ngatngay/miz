<?php

class miz_haproxy
{
    public static function reload(): bool
    {
        $cmd = 'haproxy -c -f /etc/haproxy/haproxy.cfg';
        $cmd_out = [];
        exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
        if ($cmd_code !== 0) {
            echo "HAProxy config error\n" . implode("\n", $cmd_out) . "\n";
            return false;
        }

        $cmd = 'systemctl reload haproxy';
        $cmd_out = [];
        exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
        if ($cmd_code !== 0) {
            echo "HAProxy reload error\n" . implode("\n", $cmd_out) . "\n";
            return false;
        }

        return true;
    }
}
