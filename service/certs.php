<?php

if (PHP_SAPI !== 'cli' || getenv('MIZ_SERVICE') !== 'true') {
    exit(1);
}

define('ACCESS', true);
define('START_TIME', time());
require '/miz/miz.php';

set_time_limit(0);
$next = [];
$pending = [];

while (true) {
    $active = [];
    $groups = $DB->query(
        "SELECT `domains` FROM `domains`
         WHERE `status` = 'on' AND json_extract(`data`, '$.ssl_mode') = 'auto'"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($groups as $group) {
        foreach (explode("\n", trim($group, "\n")) as $domain) {
            if (str_starts_with($domain, '*.')) {
                continue;
            }
            $active[$domain] = true;
        }
    }

    $next = array_intersect_key($next, $active);
    $pending = array_intersect_key($pending, $active);
    foreach ($active as $domain => $_) {
        if (($next[$domain] ?? 0) > time()) {
            continue;
        }

        $next[$domain] = time() + 3600;
        $action = miz_cert_exists($domain) ? '--renew' : '--issue --standalone --httpport 18082';
        $cmd = '/miz/bin/acme.sh --home ' . escapeshellarg(MIZ_CERT_ACME_HOME) . ' --server letsencrypt'
            . " {$action} --keylength 2048 -d " . escapeshellarg($domain);
        $cmd_out = [];
        exec($cmd . ' 2>&1', $cmd_out, $cmd_code);

        // acme.sh returns 2 when renewal is not due.
        if (!in_array($cmd_code, [0, 2], true) || !miz_cert_exists($domain)) {
            fwrite(STDERR, "ACME {$domain} ({$cmd_code}): " . implode(' ', array_slice($cmd_out, -10)) . "\n");
            continue;
        }

        $next[$domain] = time() + 43200;
        $pending[$domain] = true;
    }

    $previous = [];
    foreach ($pending as $domain => $_) {
        $error = miz_cert_commit($domain, $previous);
        if ($error !== null) {
            fwrite(STDERR, $error . "\n");
            $next[$domain] = time() + 3600;
        }
    }

    if (miz_cert_sync($active, $previous)) {
        $pending = [];
    } else {
        fwrite(STDERR, "HAProxy certificate rollback attempted.\n");
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }
    sleep(60);
}
