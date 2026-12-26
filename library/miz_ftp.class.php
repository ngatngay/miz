<?php

class miz_ftp
{
    private const MAP_USER = 'www';
    private const USER_CONF_DIR = '/etc/vsftpd/virt_users.d';
    private const DB_FILE = '/etc/vsftpd/virt_users.db';

    public static function validate(string $user, string $password, bool $editing = false): ?string
    {
        if (!preg_match('/^[A-Za-z0-9._-]+$/D', $user) || !preg_match('/[A-Za-z0-9]/', $user)) {
            return 'User không hợp lệ.';
        }
        if ((!$editing && $password === '') || preg_match('/[\x00\r\n]/', $password)) {
            return 'Password không hợp lệ.';
        }
        return null;
    }

    public static function sanitize_user(string $user): string
    {
        $user = trim($user);
        $user = preg_replace('/[^A-Za-z0-9._-]/', '_', $user);

        return trim((string) $user);
    }

    public static function normalize_path(string $path): ?string
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $path)) {
            return null;
        }

        $path = trim($path);
        $path = trim($path, '/');
        $path = (string) preg_replace('#/+#', '/', $path);

        $parts = [];

        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }

            if ($part === '..') {
                return null;
            }

            $parts[] = $part;
        }

        return implode('/', $parts);
    }

    public static function apply(): array
    {
        global $DB;

        $tmp_source = null;
        try {
            $items = $DB->query(
                'SELECT `user`, `password`, `path` FROM `ftps` ORDER BY `user`'
            )->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

            $conf_dir = escapeshellarg(self::USER_CONF_DIR);

            $cmd = "(rm -rf -- $conf_dir && mkdir -p -- $conf_dir)";
            $cmd_out = [];
            exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
            if ($cmd_code !== 0) {
                return [false, 'Không tạo lại được ' . self::USER_CONF_DIR . "\n" . implode("\n", $cmd_out)];
            }

            $virt = '';

            foreach ($items as $user => $data) {
                $dir = '/home/www/' . $data['path'];

                if (!is_dir($dir)) {
                    $cmd = 'sudo -u ' . escapeshellarg(self::MAP_USER) . ' mkdir -p -- ' . escapeshellarg($dir);
                    $cmd_out = [];
                    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
                    if ($cmd_code !== 0) {
                        return [false, 'Không tạo được thư mục ' . $dir . "\n" . implode("\n", $cmd_out)];
                    }
                }

                $conf = "local_root=" . $dir . "\n"
                    . "guest_username=" . self::MAP_USER . "\n"
                    . "virtual_use_local_privs=YES\n";

                $conf_file = self::USER_CONF_DIR . '/' . $user;

                if (file_put_contents($conf_file, $conf) === false) {
                    return [false, 'Không ghi được ' . $conf_file];
                }

                chmod($conf_file, 0644);

                $virt .= $user . "\n" . $data['password'] . "\n";
            }

            $tmp_source = @tempnam('/miz-data', 'miz-ftp-');

            if ($tmp_source === false || strpos($tmp_source, '/miz-data/') !== 0) {
                return [false, 'Không tạo được file tạm DB.'];
            }

            if (!chmod($tmp_source, 0600)) {
                return [false, 'Không chmod được file tạm DB.'];
            }

            if (file_put_contents($tmp_source, $virt) === false) {
                return [false, 'Không ghi được file tạm DB.'];
            }

            $cmd = 'rm -f -- ' . escapeshellarg(self::DB_FILE);
            $cmd_out = [];
            exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
            if ($cmd_code !== 0) {
                return [false, "Không xoá được DB cũ.\n" . implode("\n", $cmd_out)];
            }

            $cmd = 'db_load -T -t hash -f '
                . escapeshellarg($tmp_source)
                . ' ' . escapeshellarg(self::DB_FILE);

            $old_umask = umask(0077);

            try {
                $cmd_out = [];
                exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
            } finally {
                umask($old_umask);
            }

            if ($cmd_code !== 0) {
                return [false, 'db_load lỗi' . ($cmd_out ? "\n" . implode("\n", $cmd_out) : '')];
            }

            clearstatcache(true, self::DB_FILE);

            if (!is_file(self::DB_FILE) || (int) filesize(self::DB_FILE) === 0) {
                return [false, 'DB không được tạo.'];
            }

            if (!chmod(self::DB_FILE, 0600)) {
                return [false, 'Không chmod được DB.'];
            }

            $pam = "auth required pam_userdb.so db=/etc/vsftpd/virt_users\n"
                . "account required pam_userdb.so db=/etc/vsftpd/virt_users\n";

            if (file_put_contents('/etc/pam.d/vsftpd', $pam) === false) {
                return [false, 'Không ghi được /etc/pam.d/vsftpd'];
            }

            chmod('/etc/pam.d/vsftpd', 0644);

            if (!copy('/miz/template/vsftpd.conf', '/etc/vsftpd.conf')) {
                return [false, 'Không copy được /etc/vsftpd.conf'];
            }

            chmod('/etc/vsftpd.conf', 0644);

            $cmd = 'systemctl restart vsftpd';
            $cmd_out = [];
            exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
            if ($cmd_code !== 0) {
                return [false, 'Restart vsftpd lỗi' . ($cmd_out ? "\n" . implode("\n", $cmd_out) : '')];
            }

            return [true, ''];
        } catch (PDOException $e) {
            return [false, 'Không đọc được dữ liệu FTP.'];
        } finally {
            if (is_string($tmp_source) && is_file($tmp_source)) {
                @unlink($tmp_source);
            }
        }
    }
}
