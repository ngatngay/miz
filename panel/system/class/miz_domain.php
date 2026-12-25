<?php

class miz_domain
{
    public static function config_tpl(): array
    {
        return [
            'domains' => '',
            'status' => 'on', // on/off

            'dir' => '',
            'dir_run' => '',
            'ssl_mode' => 'auto',
            'max_conn' => '0',

            'mode' => 'php',

            'mode_proxy_scheme' => 'http',
            'mode_proxy_host' => '127.0.0.1',
            'mode_proxy_port' => '8080',

            'mode_haproxy_tpl' => '',
            'mode_apache_tpl' => '',

            'mode_php' => '8.3', // 0 - disable
            'mode_php_fpm_ini' => '',
            'mode_php_fpm_max_process' => '',

            'mode_php_fpm_ini_open_basedir' => '',
        ];
    }

    // Bên gọi mở transaction trước khi kiểm tra trùng.
    public static function save(array $data, ?int $id = null): int
    {
        global $DB;

        $names = array_unique(preg_split('/\s+/', strtolower($data['domains']), -1, PREG_SPLIT_NO_EMPTY));
        if (!$names) {
            throw new DomainException('Vui lòng nhập ít nhất một domain.');
        }

        foreach ($names as $name) {
            $host = str_starts_with($name, '*.') ? substr($name, 2) : $name;
            if (strlen($host) > 253 || !preg_match('/^(?!-)[a-z0-9-]{1,63}(?<!-)(\.(?!-)[a-z0-9-]{1,63}(?<!-))*$/D', $host)) {
                throw new DomainException("Domain không hợp lệ ($name).");
            }
        }

        if (!in_array($data['status'], ['on', 'off'], true)
            || !in_array($data['mode'], ['php', 'static', 'proxy'], true)
            || !in_array($data['ssl_mode'], ['auto', 'self_signed'], true)
        ) {
            throw new DomainException('Trạng thái, mode hoặc SSL mode không hợp lệ.');
        }

        foreach (['dir', 'dir_run'] as $key) {
            $data[$key] = trim($data[$key], '/');
            if (in_array('..', explode('/', $data[$key]), true) || preg_match('/[\x00\r\n]/', $data[$key])) {
                throw new DomainException("Đường dẫn không hợp lệ ($key).");
            }
        }

        if ($data['max_conn'] === '') {
            $data['max_conn'] = '0';
        }
        if (!preg_match('/^[0-9]+$/D', $data['max_conn'])) {
            throw new DomainException('Max Connection phải là số nguyên không âm.');
        }
        if ($data['mode'] === 'php' && (!preg_match('/^(0|[0-9]+\.[0-9]+)$/D', $data['mode_php'])
            || !preg_match('/^[0-9]*$/D', $data['mode_php_fpm_max_process']))) {
            throw new DomainException('Phiên bản PHP hoặc số process không hợp lệ.');
        }
        if ($data['mode'] === 'proxy') {
            $port = $data['mode_proxy_port'];
            if (!in_array($data['mode_proxy_scheme'], ['http', 'https'], true)
                || !preg_match('/^[a-zA-Z0-9.:\[\]_-]+$/D', $data['mode_proxy_host'])
                || !preg_match('/^[0-9]+$/D', $port) || (int) $port < 1 || (int) $port > 65535
            ) {
                throw new DomainException('Cấu hình proxy không hợp lệ.');
            }
        }

        $stmt = $DB->prepare(
            'SELECT `id` FROM `domains` WHERE `id` IS NOT :id AND `domains` LIKE :domain LIMIT 1'
        );
        foreach ($names as $name) {
            $stmt->execute(['id' => $id, 'domain' => "%\n{$name}\n%"]);
            $owner = $stmt->fetchColumn();
            if ($owner !== false) {
                throw new DomainException("Domain {$name} đã có trong cấu hình #{$owner}.");
            }
        }

        $params = [
            'domains' => "\n" . implode("\n", $names) . "\n",
            'status' => $data['status'],
            'mode' => $data['mode'],
            'date_updated' => time(),
        ];
        unset($data['domains'], $data['status'], $data['mode']);
        $params['data'] = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        if ($id === null) {
            $params['date_created'] = $params['date_updated'];
            $sql = 'INSERT INTO `domains` (`domains`, `status`, `mode`, `data`, `date_created`, `date_updated`)
                    VALUES (:domains, :status, :mode, :data, :date_created, :date_updated)';
        } else {
            $params['id'] = $id;
            $sql = 'UPDATE `domains` SET `domains` = :domains, `status` = :status, `mode` = :mode,
                        `data` = :data, `date_updated` = :date_updated WHERE `id` = :id';
        }

        $stmt = $DB->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->rowCount()) {
            throw new DomainException('Domain không còn tồn tại.');
        }

        return $id ?? (int) $DB->lastInsertId();
    }

    public static function parse_id(string $domains): string
    {
        $first = preg_split('/\s+/', trim($domains), 2)[0];
        return preg_replace('/[^A-Za-z0-9._-]/', '_', $first);
    }

    public static function clear_preview(string $key): void
    {
        $path = "/miz-data/domains/$key/tmp";
        foreach (['apache.conf', 'haproxy.conf', 'php-fpm-pool.conf'] as $file) {
            if (is_file("$path/$file")) {
                unlink("$path/$file");
            }
        }
    }
}
