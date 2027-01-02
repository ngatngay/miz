<?php

if (PHP_SAPI !== 'cli' || getenv('MIZ_SERVICE') !== 'true') {
    exit(1);
}

set_time_limit(0);

$log_dir = '/var/log/apache2';
$report_dir = '/var/log/apache2-webstats';

if (!is_dir($report_dir) && !mkdir($report_dir, 0755, true)) {
    echo "GOACCESS ERROR: Không tạo được thư mục báo cáo.\n";
    exit(1);
}

$html_prefs = '{"autoHideTables":false,"layout":"horizontal","perPage":100,"theme":"bright","hiddenPanels":[],"showTables":true,"visitors":{"plot":{"chartType":"bar","metric":"hits-visitors"},"chart":false,"columns":{"bytes":{"hide":true}}},"requests":{"chart":false,"columns":{"protocol":{"hide":true},"visitors":{"hide":true},"bytes":{"hide":true}}},"static_requests":{"chart":false,"columns":{"visitors":{"hide":true},"protocol":{"hide":true},"bytes":{"hide":true}}},"not_found":{"chart":false,"columns":{"visitors":{"hide":true},"bytes":{"hide":true},"protocol":{"hide":true}}},"hosts":{"chart":false,"columns":{"visitors":{"hide":true},"bytes":{"hide":true}}},"os":{"chart":false,"columns":{"bytes":{"hide":true},"hits":{"hide":true}}},"browsers":{"chart":false,"columns":{"hits":{"hide":true},"bytes":{"hide":true}}},"referrers":{"chart":false,"columns":{"bytes":{"hide":true},"visitors":{"hide":true}}},"referring_sites":{"chart":false,"columns":{"bytes":{"hide":true},"visitors":{"hide":true}}},"status_codes":{"chart":false,"columns":{"visitors":{"hide":true},"bytes":{"hide":true}}}}';

foreach (glob($log_dir . '/*.access.log.1') as $log_file) {
    if (!is_file($log_file)) {
        continue;
    }

    $filename = basename($log_file);
    $report_file = $report_dir . '/' . $filename . '.html';

    $cmd = '/usr/bin/goaccess ' . escapeshellarg($log_file)
        . ' -o ' . escapeshellarg($report_file)
        . ' --no-global-config'
        . ' --time-format=' . escapeshellarg('%H:%M:%S')
        . ' --date-format=' . escapeshellarg('%d/%b/%Y')
        . ' --log-format=COMBINED'
        . ' --ignore-panel=KEYPHRASES'
        . ' --ignore-panel=VISIT_TIMES'
        . ' --html-prefs=' . escapeshellarg($html_prefs)
        . ' 2>&1';

    $cmd_out = [];
    exec($cmd, $cmd_out, $cmd_code);

    if ($cmd_code !== 0) {
        echo "GOACCESS ERROR: {$filename}\n";
        echo implode("\n", $cmd_out) . "\n";
    }
}

$expired = time() - 90 * 86400;

foreach (glob($report_dir . '/*.html') as $file) {
    if (!is_file($file)) {
        continue;
    }

    $mtime = filemtime($file);

    if ($mtime !== false && $mtime < $expired) {
        unlink($file);
    }
}

sleep(86400);
exit;
