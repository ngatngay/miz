<?php

define('MIZ_HAPROXY_CONFIG_FILE', '/etc/haproxy/haproxy.cfg');

function miz_haproxy_reload(): bool
{
    $cmd = 'haproxy -c -f ' . escapeshellarg(MIZ_HAPROXY_CONFIG_FILE);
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
