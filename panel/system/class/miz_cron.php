<?php

class miz_cron
{
    public static function config_tpl(): array
    {
        return [
            'desc' => '',
            'user' => 'www',
            'expression' => '',
            'cmd' => '',
        ];
    }

    public static function validate(array $item): void
    {
        foreach (['user', 'expression', 'cmd', 'desc'] as $key) {
            if (!is_string($item[$key] ?? null) || str_contains($item[$key], "\0")) {
                throw new DomainException("Trường cron không hợp lệ ($key).");
            }
        }
        if (!preg_match('/^[a-zA-Z0-9_.-]+[$]?$/D', $item['user'])) {
            throw new DomainException('User cron không hợp lệ.');
        }
        $expression = $item['expression'];
        if (!preg_match('/^@(reboot|yearly|annually|monthly|weekly|daily|midnight|hourly)$/D', $expression)
            && !preg_match('/^([*0-9a-zA-Z,\/-]+[ \t]+){4}[*0-9a-zA-Z,\/-]+$/D', $expression)
        ) {
            throw new DomainException('Biểu thức cron phải có 5 trường hoặc dùng lịch dạng @daily.');
        }
        if (trim($item['cmd']) === '' || preg_match('/[\r\n]/', $item['cmd'])) {
            throw new DomainException('Lệnh cron phải nằm trên một dòng.');
        }
    }

    public static function deploy(): void
    {
        global $DB;

        $lock = fopen('/miz-data/cron.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Không thể khóa cấu hình cron.');
        }

        $lines = [];
        foreach ($DB->query('SELECT * FROM `crons` ORDER BY `user`, `id`') as $item) {
            if ($lines) {
                $lines[] = '';
            }

            $text = str_replace(["\r\n", "\r"], "\n", (string) $item['desc']);

            foreach (explode("\n", $text) as $line) {
                $lines[] = '# ' . $line;
            }

            $lines[] = $item['expression'] . ' ' . $item['user'] . ' ' . $item['cmd'];
        }

        $path = '/etc/cron.d/miz_crontab';
        $content = $lines ? implode("\n", $lines) . "\n" : '';
        if (file_put_contents($path, $content) !== strlen($content) || !chmod($path, 0644)) {
            throw new RuntimeException('Không ghi được cấu hình cron.');
        }
    }
}
