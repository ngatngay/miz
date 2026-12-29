<?php

define('ACCESS', true);
require __DIR__ . '/init.php';

$database_page = $database_page ?? 'Database';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
    exit('Yêu cầu không hợp lệ.');
}

function database_header(string $error = ''): void
{
    global $database_page;

    $database_pages = [
        'Users' => ['/database-users.php', 'Quản lý tài khoản'],
        'Databases' => ['/database-list.php', 'Quản lý database'],
        'Grants' => ['/database-grants.php', 'Quản lý quyền truy cập'],
    ];
    $site_title = $database_page;
    require SITE_HEADER;
    ?>
    <h1 class="h4 mb-3">Database</h1>
    <div class="small text-body-secondary mb-3">Cấu hình chỉ lưu trong miz, chưa áp dụng vào MariaDB.</div>

    <?php if ($database_page === 'Database') { ?>
    <div class="list-group">
        <?php foreach ($database_pages as $title => [$url, $description]) { ?>
        <a class="list-group-item list-group-item-action" href="<?= e($url) ?>">
            <strong><?= e($title) ?></strong>
            <div class="small text-body-secondary"><?= e($description) ?></div>
        </a>
        <?php } ?>
    </div>
    <?php } else { ?>
    <nav class="d-flex gap-2 mb-3" aria-label="Database">
        <?php foreach ($database_pages as $title => [$url]) { ?>
        <a class="btn btn-sm btn-outline-primary<?= $database_page === $title ? ' active' : '' ?>"
            href="<?= e($url) ?>"><?= e($title) ?></a>
        <?php } ?>
    </nav>
    <?php } ?>

    <?php if ($error !== '') { ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
    <?php } elseif (isset($_GET['done'])) {
        $message = match ($_GET['done']) {
            'add' => $database_page === 'Grants' ? 'Đã thêm quyền.' : 'Thêm thành công!',
            'edit' => 'Sửa thành công!',
            'delete' => $database_page === 'Grants' ? 'Đã thu hồi quyền.' : 'Xoá thành công!',
            default => '',
        };
        if ($message !== '') {
            t_success($message);
        }
    }
}

function database_items(PDOStatement $items, string $empty_message): void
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
            <a class="btn btn-sm btn-warning" href="?edit=<?= $item['id'] ?>">Sửa</a>
            <a class="btn btn-sm btn-danger" href="?delete=<?= $item['id'] ?>">Xoá</a>
        </div>
        <?php } while ($item = $items->fetch()); ?>
    </div>
    <?php
}

if ($database_page === 'Database') {
    database_header();
    require SITE_FOOTER;
}
