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
        $error = false;
        $stmt = $DB->query('SELECT * FROM `crons` ORDER BY `user`, `id`');
        if (!$stmt) {
            $error = true;
        } else {
            $lines = [];
            while ($item = $stmt->fetch()) {
                if ($lines) {
                    $lines[] = '';
                }

                $text = str_replace(["\r\n", "\r"], "\n", (string) $item['desc']);

                foreach (explode("\n", $text) as $line) {
                    $lines[] = '# ' . $line;
                }

                $lines[] = $item['expression'] . ' ' . $item['user'] . ' ' . $item['cmd'];
            }

            $error = $stmt->errorCode() !== '00000';
            $stmt->closeCursor();
        }

        if ($error) {
            echo "CRON ERROR: Không đọc được danh sách cron.\n";
        } else {
            $content = $lines ? implode("\n", $lines) . "\n" : '';
            if (
                file_put_contents(MIZ_CRON_FILE, $content) !== strlen($content)
                || !chmod(MIZ_CRON_FILE, 0644)
            ) {
                echo "CRON ERROR: Không ghi được cấu hình cron.\n";
                $error = true;
            }
        }

        if (!setting_finish_update('crons', $error)) {
            echo "Không lưu được kết quả cập nhật cron.\n";
            exit(1);
        }
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }

    sleep(15);
}
