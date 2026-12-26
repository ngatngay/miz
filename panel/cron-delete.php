<?php

define('ACCESS', true);
require __DIR__ . '/system/init.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1 || (string) $id !== $_GET['id']) {
    exit('ID không hợp lệ.');
}

$stmt = $DB->prepare('SELECT * FROM `crons` WHERE `id` = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();
$stmt->closeCursor();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item) {
    $DB->prepare('DELETE FROM `crons` WHERE `id` = ?')->execute([$id]);
    setting_set_update('crons', true);
    header('Location: /cron-list.php?done=delete');
    exit;
}

$site_title = 'Xóa cron';
require SITE_HEADER;
?>

<h1 class="h4 mb-3">Xóa cron</h1>

<?php if (!is_array($item)) { ?>
<div class="alert alert-danger">Cron không tồn tại.</div>
<a class="btn btn-outline-secondary btn-sm" href="/cron-list.php">Quay lại danh sách</a>
<?php } else { ?>
<div class="card shadow-sm mb-3 small">
    <div class="card-body">
        <div class="mb-2"><span class="text-body-secondary">user:</span> <?= e($item['user'] ?? '') ?></div>
        <div class="mb-2"><span class="text-body-secondary">expression:</span> <span class="font-monospace"><?= e($item['expression'] ?? '') ?></span></div>
        <div class="mb-2"><span class="text-body-secondary">cmd:</span> <span class="font-monospace text-break"><?= e($item['cmd'] ?? '') ?></span></div>
        <?php if (!empty($item['desc'])) { ?>
        <div class="mb-2"><span class="text-body-secondary">desc:</span><br><?= nl2br(e($item['desc'])) ?></div>
        <?php } ?>
    </div>
</div>

<form method="post" class="d-flex gap-2">
    <button type="submit" class="btn btn-danger btn-sm">Xóa cron</button>
    <a class="btn btn-outline-secondary btn-sm" href="/cron-list.php">Hủy</a>
</form>
<?php } ?>

<?php require SITE_FOOTER; ?>
