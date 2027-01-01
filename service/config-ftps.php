<?php

if (PHP_SAPI !== 'cli' || getenv('MIZ_SERVICE') !== 'true') {
    exit(1);
}

define('ACCESS', true);
define('START_TIME', time());

require '/miz/miz.php';

set_time_limit(0);

if (setting_get_update('ftps') === 2) {
    echo "Cập nhật FTP bị gián đoạn.\n";
    if (!setting_finish_update('ftps', true)) {
        exit(1);
    }
}

@unlink(MIZ_FTP_TMP_FILE);

while (true) {
    if (setting_start_update('ftps')) {
        [$ok, $output] = miz_ftp_apply();
        if (!$ok) {
            echo "FTP ERROR: {$output}\n";
        }

        if (!setting_finish_update('ftps', !$ok)) {
            echo "Không lưu được kết quả cập nhật FTP.\n";
            exit(1);
        }
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }

    sleep(15);
}
