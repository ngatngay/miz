<?php

if (PHP_SAPI !== 'cli' || getenv('MIZ_SERVICE') !== 'true') {
    exit(1);
}

define('ACCESS', true);
define('START_TIME', time());

require '/miz/miz.php';

set_time_limit(0);

function config_write(string $path, string $content): bool
{
    if ($content === '' || file_put_contents($path, $content) !== strlen($content)) {
        echo "ERROR: Không ghi được cấu hình {$path}.\n";
        return false;
    }

    return true;
}

function deploy_domains(): bool
{
    global $DB;

    $http_keepalive = setting_get_keepalive();
    $versions = miz_php_list_fpm();
    $domains_runtime = [];
    $previews = [];
    $stmt = $DB->query(
        "SELECT `id`, `domains`, `mode`, `data` FROM `domains` WHERE `status` = 'on'"
    );

    while ($row = $stmt->fetch()) {
        $domain = json_decode($row['data'], true);
        if (!is_array($domain)) {
            echo "DOMAIN ERROR: Dữ liệu cấu hình không hợp lệ.\n";
            return false;
        }

        $domain['mode'] = $row['mode'];
        $domain['domains_arr'] = explode("\n", trim($row['domains'], "\n"));
        $domain['domain'] = $domain['domains_arr'][0];
        $domain['domains'] = implode(' ', $domain['domains_arr']);
        $domain_id = miz_domain_parse_id($row['domains']);

        if (
            $domain['mode'] === 'php' && $domain['mode_php'] !== '0'
            && !in_array($domain['mode_php'], $versions, true)
        ) {
            echo "Chưa cài PHP-FPM {$domain['mode_php']} cho {$domain['domain']}.\n";
            return false;
        }

        if ($domain['mode'] === 'php' && (!is_string($domain['dir'] ?? null) || $domain['dir'] === '')) {
            echo "DOMAIN ERROR: Thiếu Dir cho {$domain['domain']}.\n";
            return false;
        }

        if ($domain['dir'] === '') {
            $domain['dir'] = '/var/www/html';
        } else {
            $domain['dir'] = '/home/www/' . $domain['dir'];
        }

        $domain['dir_run'] = $domain['dir'] . '/' . $domain['dir_run'];

        $domain['apache_xsendfile_dir'] = $domain['dir'];

        $previews[$domain_id] = [
            'id' => $row['id'],
            'data' => [
                'mode_haproxy_tpl_origin' => '',
                'mode_apache_tpl_origin' => '',
                'mode_php_fpm_tpl_origin' => '',
            ],
        ];
        $domains_runtime[$domain_id] = $domain;
    }

    ksort($domains_runtime, SORT_STRING);

    // PHP-FPM
    $cmd = 'rm -rf /etc/php/*/fpm/pool.d/9-*.conf';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    foreach ($domains_runtime as $domain_id => $domain) {
        if ($domain['mode'] !== 'php' || $domain['mode_php'] === '0') {
            continue;
        }

        $php_tpl = tpl_gen('php-fpm-pool.conf', $domain);
        $previews[$domain_id]['data']['mode_php_fpm_tpl_origin'] = $php_tpl;

        $php_runtime_conf = $php_tpl;

        $custom_max_process = $domain['mode_php_fpm_max_process'];
        if ($custom_max_process !== '') {
            $php_runtime_conf = preg_replace('/^pm\.max_children\s*=\s*.*$/m', 'pm.max_children = ' . $custom_max_process, $php_runtime_conf);
            $php_runtime_conf = preg_replace('/^listen\.backlog\s*=\s*.*$/m', 'listen.backlog = ' . ($custom_max_process * 3), $php_runtime_conf);
        }

        $custom_open_basedir = $domain['mode_php_fpm_ini_open_basedir'];
        if ($custom_open_basedir !== '') {
            $php_runtime_conf = preg_replace('/^php_admin_value\[open_basedir\]\s*=\s*.*$/m', 'php_admin_value[open_basedir] = ' . $custom_open_basedir, $php_runtime_conf);
        }

        if ($domain['mode_php_fpm_ini'] !== '') {
            $php_runtime_conf .= "\n\n" . $domain['mode_php_fpm_ini'];
        }

        if (!config_write('/etc/php/' . $domain['mode_php'] . '/fpm/pool.d/9-' . $domain_id . '.conf', $php_runtime_conf)) {
            return false;
        }
    }

    foreach ($versions as $v) {
        $cmd = 'php-fpm' . escapeshellarg($v) . ' -t';
        $cmd_out = [];
        exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
        if ($cmd_code !== 0) {
            echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
            return false;
        }
    }

    foreach ($versions as $v) {
        $cmd = 'systemctl reload ' . escapeshellarg("php{$v}-fpm");
        $cmd_out = [];
        exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
        if ($cmd_code !== 0) {
            echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
            return false;
        }
    }

    $cmd = 'rm -rf /var/lib/php/opcaches/*';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    // Apache
    $cmd = 'rm -rf /etc/apache2/sites-available/9-*.conf';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    $cmd = 'rm -rf /etc/apache2/sites-enabled/9-*.conf';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    foreach ($domains_runtime as $domain_id => $domain) {
        if (!in_array($domain['mode'], ['php', 'static'])) {
            continue;
        }

        // gen tpl
        $apache_tpl = tpl_gen('apache-vhost.conf', $domain);

        if ($domain['mode'] !== 'php') {
            $apache_tpl = tpl_replace_block($apache_tpl, 'php', '');
        } elseif ($domain['mode_php'] === '0') {
            $apache_tpl = tpl_replace_block($apache_tpl, 'php_handler', '    Require all denied');
        }

        $previews[$domain_id]['data']['mode_apache_tpl_origin'] = $apache_tpl;
        $apache_site_conf = $domain['mode_apache_tpl'] ?: $apache_tpl;

        $available = '/etc/apache2/sites-available/9-' . $domain_id . '.conf';
        $enabled   = '/etc/apache2/sites-enabled/9-' . $domain_id . '.conf';

        if (!config_write($available, $apache_site_conf)) {
            return false;
        }
        if (!symlink($available, $enabled)) {
            return false;
        }
    }

    $cmd = 'apachectl configtest';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    $cmd = 'systemctl reload apache2';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    // HAProxy
    $haproxy_fe = "";
    $haproxy_be = "\n\n";
    $i = 0;

    foreach ($domains_runtime as $domain_id => $domain) {
        $i++;

        // build info
        if ($domain['mode'] == 'proxy') {
            $curr_host = $domain['mode_proxy_host'];
            $curr_port = $domain['mode_proxy_port'];
        } else {
            $curr_host = '127.0.0.1';
            $curr_port = '18080';
        }

        $curr_fe = '';
        $curr_be = '';

        // build acl
        $acl_name = "miz_acl_{$i}";
        $acl_name_full = '';

        foreach ($domain['domains_arr'] as $d) {
            if (str_starts_with($d, '*.')) {
                $domain_pattern = str_replace('*.', '.', $d);
                $acl_name_full .= "    acl {$acl_name} ssl_fc_sni -m end {$domain_pattern}\n";
            } else {
                $acl_name_full .= "    acl {$acl_name} ssl_fc_sni -i {$d}\n";
            }
        }

        $acl_name_full = "\n$acl_name_full\n";
        $curr_fe .= $acl_name_full;

        // build backend
        $backend_name = "miz_backend_$i";
        $curr_fe .= "    use_backend {$backend_name} if $acl_name\n\n";

        $max_conn = (int) $domain['max_conn'];
        $max_conn_option = $max_conn === 0 ? '' : "maxconn {$max_conn}";

        $curr_be .= "
backend $backend_name
    description " . $domain['domains'] . "
    mode http

    http-reuse always

    option forwardfor except 127.0.0.1

    server " . $domain['mode'] . " {$curr_host}:{$curr_port} check {$max_conn_option} pool-purge-delay 300s alpn http/1.1
";

        $previews[$domain_id]['data']['mode_haproxy_tpl_origin'] = "$curr_fe\n###\n\n$curr_be";

        // ghi đè nếu có tpl
        if (!empty($domain['mode_haproxy_tpl'])) {
            $domain['mode_haproxy_tpl'] = str_replace('{{ id }}', $i, $domain['mode_haproxy_tpl']);
            $domain['mode_haproxy_tpl'] = str_replace('{{ domains }}', $domain['domains'], $domain['mode_haproxy_tpl']);
            $domain['mode_haproxy_tpl'] = str_replace('{{ frontend_acl }}', $acl_name_full, $domain['mode_haproxy_tpl']);
            $domain['mode_haproxy_tpl'] = str_replace('{{ frontend }}', $acl_name, $domain['mode_haproxy_tpl']);
            $domain['mode_haproxy_tpl'] = str_replace('{{ backend }}', $backend_name, $domain['mode_haproxy_tpl']);

            $haproxy_parts = explode('###', $domain['mode_haproxy_tpl'], 2);
            $curr_fe = $haproxy_parts[0];
            $curr_be = $haproxy_parts[1] ?? '';
        }

        // ghi vào global config
        $haproxy_fe .= "\n$curr_fe\n";
        $haproxy_be .= "\n$curr_be\n";
    }

    $haproxy = $haproxy_fe . $haproxy_be;
    $template = tpl_get('haproxy.cfg');
    $config = str_replace(['30s#miz_fe', '#miz_generator'], [$http_keepalive . 's', $haproxy], $template);

    if (!config_write(MIZ_HAPROXY_CONFIG_FILE, $config)) {
        return false;
    }

    $cmd = 'haproxy -c -f ' . escapeshellarg(MIZ_HAPROXY_CONFIG_FILE);
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    $cmd = 'systemctl reload haproxy';
    $cmd_out = [];
    exec($cmd . ' 2>&1', $cmd_out, $cmd_code);
    if ($cmd_code !== 0) {
        echo "ERROR: {$cmd}\n" . implode("\n", $cmd_out) . "\n";
        return false;
    }

    // Lỗi lưu preview không ảnh hưởng đến kết quả deploy.
    $stmt = $DB->prepare(
        'UPDATE `domains` SET `data` = json_patch(`data`, :data) WHERE `id` = :id'
    );
    if ($stmt) {
        foreach ($previews as $preview) {
            $data = json_encode($preview['data']);
            if ($data === false) {
                continue;
            }

            $stmt->execute([
                'id' => $preview['id'],
                'data' => $data,
            ]);
            $stmt->closeCursor();
        }
    }

    return true;
}

if (setting_get_update('domains') === 2) {
    echo "Cập nhật domains bị gián đoạn.\n";
    if (!setting_finish_update('domains', true)) {
        exit(1);
    }
}

while (true) {
    if (setting_start_update('domains')) {
        $error = !deploy_domains();
        if (!setting_finish_update('domains', $error)) {
            echo "Không lưu được kết quả cập nhật domains.\n";
            exit(1);
        }
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }

    sleep(15);
}
