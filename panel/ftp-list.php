<?php

define('ACCESS', true);
require __DIR__ . '/init.php';

$site_title = 'ftp';
$total = $DB->query('SELECT COUNT(*) FROM `ftps`')->fetchColumn();
$stmt = $DB->query('SELECT `id`, `user`, `path` FROM `ftps` ORDER BY `user`');
$done = (string) ($_GET['done'] ?? '');

require SITE_HEADER;

if ($done === 'add') {
    t_success('Thêm thành công!');
} elseif ($done === 'edit') {
    t_success('Sửa thành công!');
} elseif ($done === 'delete') {
    t_success('Xoá thành công!');
}
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0">FTP</h1>
    <a class="btn btn-primary btn-sm" href="/ftp-add.php">Thêm tài khoản FTP</a>
</div>

<?php while ($item = $stmt->fetch()) { ?>
<div class="card shadow-sm mb-3 small">
    <div class="card-body">
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <div class="text-body-secondary">user</div>
                <div class="font-monospace"><?= e($item['user']) ?></div>
            </div>
            <div class="col-md-8">
                <div class="text-body-secondary">path</div>
                <div class="font-monospace text-break">/home/www/<?= e((string) $item['path']) ?></div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-warning btn-sm" href="/ftp-edit.php?id=<?= $item['id'] ?>">Sửa</a>
            <a class="btn btn-danger btn-sm" href="/ftp-delete.php?id=<?= $item['id'] ?>">Xóa</a>
        </div>
    </div>
</div>
<?php } ?>

<?php if (!$total) { ?>
<div class="alert alert-info">Chưa có tài khoản FTP nào.</div>
<?php } ?>

<?php require SITE_FOOTER; ?>
