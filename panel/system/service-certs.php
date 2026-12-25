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
    foreach (miz_domain::get_all() as $site) {
        if ($site['status'] !== 'on' || $site['ssl_mode'] !== 'auto') {
            continue;
        }

        foreach (miz_domain::parse_domains($site['domains']) as $domain) {
            if (str_starts_with($domain, '*.') || !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                continue;
            }
            $active[strtolower($domain)] = true;
        }
    }

    $next = array_intersect_key($next, $active);
    $pending = array_intersect_key($pending, $active);
    foreach ($active as $domain => $_) {
        if (($next[$domain] ?? 0) > time()) {
            continue;
        }

        $next[$domain] = time() + 3600;
        [$code, $output] = miz_cert::exists($domain)
            ? miz_cert::renew($domain)
            : miz_cert::get($domain);

        // acme.sh returns 2 when renewal is not due.
        if (!in_array($code, [0, 2], true) || !miz_cert::exists($domain)) {
            error_log("ACME {$domain} ({$code}): " . implode(' ', array_slice($output, -10)));
            continue;
        }

        $next[$domain] = time() + 43200;
        $pending[$domain] = true;
    }

    $previous = [];
    foreach ($pending as $domain => $_) {
        try {
            miz_cert::commit($domain, $previous);
        } catch (RuntimeException $e) {
            error_log($e->getMessage());
            $next[$domain] = time() + 3600;
        }
    }

    if (miz_cert::sync($active, $previous)) {
        $pending = [];
    } else {
        error_log('HAProxy reload failed, restored previous certificates.');
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }
    sleep(60);
}
