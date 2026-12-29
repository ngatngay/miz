<?php

require __DIR__ . '/database-init.php';

[$action, $id, $current] = miz_database_form_target('SELECT `name` FROM `databases` WHERE `id` = ?');
$error = $current === false ? 'Database không tồn tại.' : '';
$name = $current === false ? '' : substr($current, strlen(MIZ_DATABASE_PREFIX));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    if ($action === 'delete') {
        $stmt = $DB->prepare('DELETE FROM `databases` WHERE `id` = ?');
        $params = [$id];
    } else {
        $name = miz_database_post_name('name');
        if (!miz_database_valid_name($name)) {
            $error = 'Tên database chỉ được chứa chữ cái không dấu, chữ số và dấu gạch dưới.';
        } elseif ($action === 'add') {
            $stmt = $DB->prepare('INSERT INTO `databases` (`name`) VALUES (?)');
            $params = [MIZ_DATABASE_PREFIX . $name];
        } else {
            $stmt = $DB->prepare('UPDATE `databases` SET `name` = ? WHERE `id` = ?');
            $params = [MIZ_DATABASE_PREFIX . $name, $id];
        }
    }

    if ($error === '') {
        $error = miz_database_change($stmt, $params, 'Database');
        if ($error === '') {
            header('Location: /database-list.php?done=' . $action);
            exit;
        }
    }
}

miz_database_header('Databases', $error);
?>

<?php if ($current === false) { ?>
<a class="btn btn-outline-secondary btn-sm" href="/database-list.php">Quay lại</a>
<?php } elseif ($action === 'delete') { ?>
<form method="post" class="card card-body mb-3 small">
    <p>Xoá database <strong class="text-break"><?= e($current) ?></strong> và các quyền liên quan? Các tài khoản được giữ nguyên.</p>
    <div class="d-flex gap-2">
        <button class="btn btn-sm btn-danger" type="submit">Xoá database</button>
        <a class="btn btn-sm btn-outline-secondary" href="/database-list.php">Huỷ</a>
    </div>
</form>
<?php } else { ?>
<form method="post" class="card card-body mb-3 small">
    <div class="row g-2 align-items-end">
        <div class="col-md">
            <label class="form-label" for="name">Name</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text"><?= MIZ_DATABASE_PREFIX ?></span>
                <input class="form-control" id="name" name="name" value="<?= e($name) ?>" required>
            </div>
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-sm btn-primary" type="submit"><?= $action === 'add' ? 'Add' : 'Lưu' ?></button>
            <?php if ($action === 'edit') { ?>
            <a class="btn btn-sm btn-outline-secondary" href="/database-list.php">Huỷ</a>
            <?php } ?>
        </div>
    </div>
</form>
<?php } ?>

<?php
if ($action === 'add') {
    miz_database_items(miz_database_list(), 'Chưa có database nào.');
}

require SITE_FOOTER;
