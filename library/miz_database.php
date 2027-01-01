<?php

define('MIZ_DATABASE_PREFIX', 'db_');

function miz_database_users(): PDOStatement
{
    global $DB;

    return $DB->query('SELECT `id`, `user` AS `name` FROM `database_users` ORDER BY `user`');
}

function miz_database_list(): PDOStatement
{
    global $DB;

    return $DB->query('SELECT `id`, `name` FROM `databases` ORDER BY `name`');
}

function miz_database_form_target(string $sql): array
{
    global $DB;

    if (isset($_GET['delete'])) {
        $action = 'delete';
    } elseif (isset($_GET['edit'])) {
        $action = 'edit';
    } else {
        return ['add', 0, ''];
    }

    $id = filter_var($_GET[$action], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        return [$action, 0, false];
    }

    $stmt = $DB->prepare($sql);
    $stmt->execute([$id]);

    return [$action, $id, $stmt->fetchColumn()];
}

function miz_database_post_name(string $field): string
{
    return is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
}

function miz_database_valid_name(string $name): bool
{
    return preg_match('/^[a-zA-Z0-9_]+$/D', $name) === 1;
}

function miz_database_remote_host(string $host): string|false
{
    if ($host === '%') {
        return $host;
    }

    if (!str_ends_with($host, '%')) {
        if (!filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }

        $host = inet_ntop(inet_pton($host));
        if (str_starts_with($host, '::ffff:')) {
            $host = substr($host, 7);
        }

        return in_array($host, ['0.0.0.0', '::', '::1'], true) || str_starts_with($host, '127.') ? false : $host;
    }

    // Hoàn thiện tiền tố để kiểm tra cú pháp, giữ nguyên mẫu khi lưu.
    $prefix = substr($host, 0, -1);
    if (str_contains($prefix, ':')) {
        $ip = str_ends_with($prefix, ':') ? $prefix . '1' : $prefix;
        if (!str_contains($ip, '::') && substr_count($ip, ':') < 7) {
            $ip .= '::';
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? strtolower($host) : false;
    }

    $ip = str_ends_with($prefix, '.') ? $prefix . '0' : $prefix;
    $ip .= str_repeat('.0', max(0, 3 - substr_count($ip, '.')));
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || str_starts_with($ip, '127.')) {
        return false;
    }

    return $host;
}

function miz_database_change(PDOStatement $stmt, array $params, string $label): string
{
    if (!$stmt->execute($params)) {
        return $stmt->errorCode() === '23000' ? "$label đã tồn tại." : 'Không thể lưu thay đổi.';
    }
    if (!$stmt->rowCount()) {
        return "$label không còn tồn tại.";
    }

    return '';
}

function miz_database_header(string $site_title, string $error = ''): void
{
    $database_pages = [
        'Users' => ['/database-users.php', 'Quản lý tài khoản'],
        'Databases' => ['/database-list.php', 'Quản lý database'],
        'Grants' => ['/database-grants.php', 'Quản lý quyền truy cập'],
        'Remote' => ['/database-remote.php', 'Quản lý truy cập từ xa'],
    ];
    require SITE_HEADER;
    ?>
    <h1 class="h4 mb-3">Database</h1>
    <div class="small text-body-secondary mb-3">Cấu hình chỉ lưu trong miz, chưa áp dụng vào MariaDB.</div>

    <?php if ($site_title === 'Database') { ?>
    <div class="list-group">
        <?php foreach ($database_pages as $title => [$url, $description]) { ?>
        <a class="list-group-item list-group-item-action" href="<?= e($url) ?>">
            <strong><?= e($title) ?></strong>
            <div class="small text-body-secondary"><?= e($description) ?></div>
        </a>
        <?php } ?>
    </div>
    <?php } else { ?>
    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Database">
        <?php foreach ($database_pages as $title => [$url]) { ?>
        <a class="btn btn-sm btn-outline-primary<?= $site_title === $title ? ' active' : '' ?>"
            href="<?= e($url) ?>"><?= e($title) ?></a>
        <?php } ?>
    </nav>
    <?php } ?>

    <?php
    if ($error !== '') { ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
        <?php
    } elseif (isset($_GET['done'])) {
        $message = match ($_GET['done']) {
            'add' => $site_title === 'Grants' ? 'Đã thêm quyền.' : 'Thêm thành công!',
            'edit' => $site_title === 'Users' ? 'Đã đổi mật khẩu.' : '',
            'delete' => $site_title === 'Grants' ? 'Đã thu hồi quyền.' : 'Xoá thành công!',
            default => '',
        };
        if ($message !== '') {
            t_success($message);
        }
    }
}

function miz_database_items(PDOStatement $items, string $empty_message, bool $show_password_link = false): void
{
    $item = $items->fetch();
    if (!$item) {
        echo '<div class="alert alert-info">' . e($empty_message) . '</div>';
        return;
    }
    ?>
    <div class="list-group small">
        <?php do { ?>
        <div class="list-group-item d-flex gap-2 align-items-center">
            <span class="font-monospace text-break me-auto"><?= e($item['name']) ?></span>
            <?php if ($show_password_link) { ?>
            <a class="btn btn-sm btn-warning" href="?edit=<?= $item['id'] ?>">Đổi mật khẩu</a>
            <?php } ?>
            <a class="btn btn-sm btn-danger" href="?delete=<?= $item['id'] ?>">Xoá</a>
        </div>
        <?php } while ($item = $items->fetch()); ?>
    </div>
    <?php
}

function miz_database_options(PDOStatement $items): void
{
    while ($item = $items->fetch()) {
        echo '<option value="' . e($item['name']) . '"></option>';
    }
}
