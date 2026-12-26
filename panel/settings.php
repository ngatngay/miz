<?php

define('ACCESS', true);
require __DIR__ . '/system/init.php';

$site_title = 'settings';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $seconds = filter_var($_POST['http_keepalive'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($seconds === false) {
        $error = 'Keepalive phải là số nguyên không âm (giây).';
    } else {
        $DB->prepare(
            "INSERT INTO `settings` (`key`, `value`) VALUES ('http_keepalive', ?)
             ON CONFLICT (`key`) DO UPDATE SET `value` = excluded.`value`"
        )->execute([$seconds]);
        setting_set_update('domains', true);
    }
}

$http_keepalive = setting_get_keepalive();

require SITE_HEADER;

?>

<h1 class="h4 mb-3">Settings</h1>

<?php if ($error !== null) { ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') { ?>
<div class="alert alert-success">
    Lưu thành công!
</div>
<?php } ?>

<form method="post">
    <div class="mb-3">
        <label class="form-label">http_keepalive</label>
        <input class="form-control" type="number" min="0" required name="http_keepalive" value="<?= $http_keepalive ?>">
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Lưu</button>
        <a class="btn btn-outline-secondary" href="/">Hủy</a>
    </div>
</form>

<?php require SITE_FOOTER; ?>
