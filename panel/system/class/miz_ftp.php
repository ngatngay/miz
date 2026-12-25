<?php

class miz_ftp
{
    private const MAP_USER = 'www';
    private const USER_CONF_DIR = '/etc/vsftpd/virt_users.d';
    private const DB_FILE = '/etc/vsftpd/virt_users.db';

    public static function validate(string $user, string $password, bool $editing = false): void
    {
        if (!preg_match('/^[A-Za-z0-9._-]+$/D', $user) || !preg_match('/[A-Za-z0-9]/', $user)) {
            throw new DomainException('User không hợp lệ.');
        }
        if ((!$editing && $password === '') || preg_match('/[\x00\r\n]/', $password)) {
            throw new DomainException('Password không hợp lệ.');
        }
    }

    public static function sanitize_user(string $user): string
    {
        $user = trim($user);
        $user = preg_replace('/[^A-Za-z0-9._-]/', '_', $user);

        return trim((string) $user);
    }

    public static function normalize_path(string $path): string
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $path)) {
            throw new RuntimeException('Path chứa ký tự không hợp lệ.');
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
                throw new RuntimeException('Path không được chứa "..".');
            }

            $parts[] = $part;
        }

        return implode('/', $parts);
    }

    private static function run(string $cmd, ?string &$output = null): bool
    {
        $lines = [];
        exec($cmd . ' 2>&1', $lines, $exit_code);
        $output = implode("\n", $lines);

        return $exit_code === 0;
    }

    public static function apply(): array
    {
        global $DB;

        $tmp_source = null;
        try {
            $lock = fopen('/miz-data/ftp.lock', 'c');
            if (!$lock || !flock($lock, LOCK_EX)) {
                throw new RuntimeException('Không thể khóa cấu hình FTP.');
            }
            $items = $DB->query(
                'SELECT `user`, `password`, `path` FROM `ftps` ORDER BY `user`'
            )->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

            $conf_dir = escapeshellarg(self::USER_CONF_DIR);

            if (!self::run("(rm -rf -- $conf_dir && mkdir -p -- $conf_dir)", $output)) {
                throw new RuntimeException('Không tạo lại được ' . self::USER_CONF_DIR . "\n" . $output);
            }

            $virt = '';

            foreach ($items as $user => $data) {
                $dir = '/home/www/' . $data['path'];

                if (!is_dir($dir)) {
                    $cmd = 'sudo -u ' . escapeshellarg(self::MAP_USER) . ' mkdir -p -- ' . escapeshellarg($dir);

                    if (!self::run($cmd, $output)) {
                        throw new RuntimeException('Không tạo được thư mục ' . $dir . "\n" . $output);
                    }
                }

                $conf = "local_root=" . $dir . "\n"
                    . "guest_username=" . self::MAP_USER . "\n"
                    . "virtual_use_local_privs=YES\n";

                $conf_file = self::USER_CONF_DIR . '/' . $user;

                if (file_put_contents($conf_file, $conf) === false) {
                    throw new RuntimeException('Không ghi được ' . $conf_file);
                }

                chmod($conf_file, 0644);

                $virt .= $user . "\n" . $data['password'] . "\n";
            }

            $tmp_source = @tempnam('/miz-data', 'miz-ftp-');

            if ($tmp_source === false || strpos($tmp_source, '/miz-data/') !== 0) {
                throw new RuntimeException('Không tạo được file tạm DB.');
            }

            if (!chmod($tmp_source, 0600)) {
                throw new RuntimeException('Không chmod được file tạm DB.');
            }

            if (file_put_contents($tmp_source, $virt, LOCK_EX) === false) {
                throw new RuntimeException('Không ghi được file tạm DB.');
            }

            if (!self::run('rm -f -- ' . escapeshellarg(self::DB_FILE), $output)) {
                throw new RuntimeException("Không xoá được DB cũ.\n" . $output);
            }

            $output = '';
            $cmd = 'db_load -T -t hash -f '
                . escapeshellarg($tmp_source)
                . ' ' . escapeshellarg(self::DB_FILE);

            $old_umask = umask(0077);

            try {
                $db_loaded = self::run($cmd, $output);
            } finally {
                umask($old_umask);
            }

            if (!$db_loaded) {
                throw new RuntimeException(
                    'db_load lỗi' . ($output !== '' ? "\n" . $output : '')
                );
            }

            clearstatcache(true, self::DB_FILE);

            if (!is_file(self::DB_FILE) || (int) filesize(self::DB_FILE) === 0) {
                throw new RuntimeException('DB không được tạo.');
            }

            if (!chmod(self::DB_FILE, 0600)) {
                throw new RuntimeException('Không chmod được DB.');
            }

            $pam = "auth required pam_userdb.so db=/etc/vsftpd/virt_users\n"
                . "account required pam_userdb.so db=/etc/vsftpd/virt_users\n";

            if (file_put_contents('/etc/pam.d/vsftpd', $pam) === false) {
                throw new RuntimeException('Không ghi được /etc/pam.d/vsftpd');
            }

            chmod('/etc/pam.d/vsftpd', 0644);

            if (!copy('/miz/template/vsftpd.conf', '/etc/vsftpd.conf')) {
                throw new RuntimeException('Không copy được /etc/vsftpd.conf');
            }

            chmod('/etc/vsftpd.conf', 0644);

            $output = '';

            if (!self::run('systemctl restart vsftpd', $output)) {
                throw new RuntimeException(
                    'Restart vsftpd lỗi' . ($output !== '' ? "\n" . $output : '')
                );
            }

            return [true, ''];
        } catch (Throwable $e) {
            return [false, $e->getMessage()];
        } finally {
            if (is_string($tmp_source) && is_file($tmp_source)) {
                @unlink($tmp_source);
            }
        }
    }
}
