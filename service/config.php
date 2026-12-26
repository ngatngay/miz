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
    $rows = $DB->query(
        "SELECT `domains`, `mode`, `data` FROM `domains` WHERE `status` = 'on'"
    )->fetchAll();

    foreach ($rows as $row) {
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

        if ($domain['mode'] === 'php' && $domain['mode_php'] !== '0'
            && !in_array($domain['mode_php'], $versions, true)
        ) {
            fwrite(STDERR, "Chưa cài PHP-FPM {$domain['mode_php']} cho {$domain['domain']}.\n");
            return false;
        }

        if ($domain['dir'] === '') {
            $domain['dir'] = '/var/www/html';
        } else {
            $domain['dir'] = '/home/www/' . $domain['dir'];
        }

        $domain['dir_run'] = $domain['dir'] . '/' . $domain['dir_run'];

        $domain['apache_xsendfile_dir'] = $domain['dir'];

        $domain['domain_tmp_path'] = "/miz-data/domains/$domain_id/tmp";
        $domains_runtime[$domain_id] = $domain;
    }
    unset($rows);

    ksort($domains_runtime, SORT_STRING);
    foreach ($domains_runtime as $domain_id => $domain) {
        miz_domain_clear_preview((string) $domain_id);

        if (!is_dir($domain['domain_tmp_path'])) {
            mkdir($domain['domain_tmp_path'], 0700, true);
        }
    }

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

        $php_conf = $domain['domain_tmp_path'] . '/php-fpm-pool.conf';
        $php_tpl = tpl_gen('php-fpm-pool.conf', $domain);
        if (!config_write($php_conf, $php_tpl)) {
            return false;
        }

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

        if (!config_write($domain['domain_tmp_path'] . '/apache.conf', $apache_tpl)) {
            return false;
        }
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

    server " . $domain['mode'] . " {$curr_host}:{$curr_port} check {$max_conn_option} pool-purge-delay 900s alpn http/1.1
";

        // write file gốc
        if (!config_write($domain['domain_tmp_path'] . '/haproxy.conf', "$curr_fe\n###\n\n$curr_be")) {
            return false;
        }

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

    return true;
}

setting_set_update('domains', true);
setting_set_update('ftps', true);
setting_set_update('crons', true);

while (true) {
    $updated = false;
    $error = false;

    if (setting_has_update('domains')) {
        $updated = true;
        try {
            if (!deploy_domains()) {
                $error = true;
            }
        } catch (Throwable $e) {
            echo "DOMAIN ERROR: {$e->getMessage()}\n";
            $error = true;
        }
        setting_set_update('domains', false);
    }

    if (setting_has_update('ftps')) {
        $updated = true;
        try {
            [$ok, $output] = miz_ftp_apply();
            if (!$ok) {
                echo "FTP ERROR: {$output}\n";
                $error = true;
            }
        } catch (Throwable $e) {
            echo "FTP ERROR: {$e->getMessage()}\n";
            $error = true;
        }
        setting_set_update('ftps', false);
    }

    if (setting_has_update('crons')) {
        $updated = true;
        try {
            $message = miz_cron_deploy();
            if ($message !== null) {
                echo "CRON ERROR: {$message}\n";
                $error = true;
            }
        } catch (Throwable $e) {
            echo "CRON ERROR: {$e->getMessage()}\n";
            $error = true;
        }
        setting_set_update('crons', false);
    }

    if ($updated) {
        setting_set_update_error($error);
    }

    if (time() - START_TIME >= 86400) {
        exit;
    }

    sleep(15);
}
