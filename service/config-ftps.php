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
        $error = null;

        $stmt = $DB->query(
            'SELECT `user`, `password`, `path` FROM `ftps` ORDER BY `user`'
        );

        $conf_dir = escapeshellarg(MIZ_FTP_USER_CONF_DIR);

        $cmd = "(rm -rf -- $conf_dir && mkdir -p -- $conf_dir)";
        $cmd_out = [];
        exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
        if ($cmd_code !== 0) {
            $error = 'Không tạo lại được ' . MIZ_FTP_USER_CONF_DIR . "\n" . implode("\n", $cmd_out);
        }

        $virt = '';

        while ($error === null && ($data = $stmt->fetch())) {
            $user = $data['user'];
            $dir = '/home/www/' . $data['path'];

            if (!is_dir($dir)) {
                $cmd = 'sudo -u ' . escapeshellarg(MIZ_FTP_MAP_USER) . ' mkdir -p -- ' . escapeshellarg($dir);
                $cmd_out = [];
                exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
                if ($cmd_code !== 0) {
                    $error = 'Không tạo được thư mục ' . $dir . "\n" . implode("\n", $cmd_out);
                    break;
                }
            }

            $conf = "local_root=" . $dir . "\n"
                . "guest_username=" . MIZ_FTP_MAP_USER . "\n"
                . "virtual_use_local_privs=YES\n";

            $conf_file = MIZ_FTP_USER_CONF_DIR . '/' . $user;

            if (file_put_contents($conf_file, $conf) === false) {
                $error = 'Không ghi được ' . $conf_file;
                break;
            }

            chmod($conf_file, 0644);

            $virt .= $user . "\n" . $data['password'] . "\n";
        }

        if ($error === null) {
            $old_umask = umask(0077);

            try {
                if (file_put_contents(MIZ_FTP_TMP_FILE, $virt) !== strlen($virt)) {
                    $error = 'Không ghi được file tạm DB.';
                }

                if ($error === null) {
                    $cmd = 'rm -f -- ' . escapeshellarg(MIZ_FTP_DB_FILE);
                    $cmd_out = [];
                    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
                    if ($cmd_code !== 0) {
                        $error = "Không xoá được DB cũ.\n" . implode("\n", $cmd_out);
                    }
                }

                if ($error === null) {
                    $cmd = 'db_load -T -t hash -f '
                        . escapeshellarg(MIZ_FTP_TMP_FILE)
                        . ' ' . escapeshellarg(MIZ_FTP_DB_FILE);

                    $cmd_out = [];
                    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
                }
            } finally {
                umask($old_umask);
                @unlink(MIZ_FTP_TMP_FILE);
            }

            if ($error === null && $cmd_code !== 0) {
                $error = 'db_load lỗi' . ($cmd_out ? "\n" . implode("\n", $cmd_out) : '');
            }
        }

        if ($error === null) {
            clearstatcache(true, MIZ_FTP_DB_FILE);

            if (!is_file(MIZ_FTP_DB_FILE) || (int) filesize(MIZ_FTP_DB_FILE) === 0) {
                $error = 'DB không được tạo.';
            } elseif (!chmod(MIZ_FTP_DB_FILE, 0600)) {
                $error = 'Không chmod được DB.';
            }
        }

        if ($error === null) {
            $pam = "auth required pam_userdb.so db=/etc/vsftpd/virt_users\n"
                . "account required pam_userdb.so db=/etc/vsftpd/virt_users\n";

            if (file_put_contents('/etc/pam.d/vsftpd', $pam) === false) {
                $error = 'Không ghi được /etc/pam.d/vsftpd';
            } else {
                chmod('/etc/pam.d/vsftpd', 0644);
            }
        }

        if ($error === null) {
            if (!copy('/miz/template/vsftpd.conf', '/etc/vsftpd.conf')) {
                $error = 'Không copy được /etc/vsftpd.conf';
            } else {
                chmod('/etc/vsftpd.conf', 0644);
            }
        }

        if ($error === null) {
            $cmd = 'systemctl restart vsftpd';
            $cmd_out = [];
            exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
            if ($cmd_code !== 0) {
                $error = 'Restart vsftpd lỗi' . ($cmd_out ? "\n" . implode("\n", $cmd_out) : '');
            }
        }

        unset($stmt, $virt, $data, $cmd_out);

        if ($error !== null) {
            echo "FTP ERROR: {$error}\n";
        }

        if (!setting_finish_update('ftps', $error !== null)) {
            echo "Không lưu được kết quả cập nhật FTP.\n";
            exit(1);
        }
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }

    sleep(15);
}
