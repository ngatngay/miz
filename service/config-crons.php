<?php

if (PHP_SAPI !== 'cli' || getenv('MIZ_SERVICE') !== 'true') {
    exit(1);
}

define('ACCESS', true);
define('START_TIME', time());

require '/miz/miz.php';

set_time_limit(0);

if (setting_get_update('crons') === 2) {
    echo "Cập nhật cron bị gián đoạn.\n";
    if (!setting_finish_update('crons', true)) {
        exit(1);
    }
}

while (true) {
    if (setting_start_update('crons')) {
        $message = miz_cron_deploy();
        if ($message !== null) {
            echo "CRON ERROR: {$message}\n";
        }

        if (!setting_finish_update('crons', $message !== null)) {
            echo "Không lưu được kết quả cập nhật cron.\n";
            exit(1);
        }
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }

    sleep(15);
}
