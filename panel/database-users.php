<?php

require __DIR__ . '/database-init.php';

[$action, $id, $current] = miz_database_form_target('SELECT `user` FROM `database_users` WHERE `id` = ?');
$error = $current === false ? 'Tài khoản không tồn tại.' : '';
$user = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    if ($action === 'delete') {
        $stmt = $DB->prepare('DELETE FROM `database_users` WHERE `id` = ?');
        $params = [$id];
    } else {
        if ($action === 'add') {
            $user = miz_database_post_name('user');
        }
        $password = $_POST['password'] ?? '';
        if ($action === 'add' && !miz_database_valid_name($user)) {
            $error = 'Tên tài khoản chỉ được chứa chữ cái không dấu, chữ số và dấu gạch dưới.';
        } elseif (!is_string($password) || $password === '' || str_contains($password, "\0")) {
            $error = 'Mật khẩu không hợp lệ.';
        } elseif ($action === 'add') {
            $stmt = $DB->prepare('INSERT INTO `database_users` (`user`, `password`) VALUES (?, ?)');
            $params = [MIZ_DATABASE_PREFIX . $user, $password];
        } else {
            $stmt = $DB->prepare('UPDATE `database_users` SET `password` = ? WHERE `id` = ?');
            $params = [$password, $id];
        }
    }

    if ($error === '') {
        $error = miz_database_change($stmt, $params, 'Tài khoản');
        if ($error === '') {
            header('Location: /database-users.php?done=' . $action);
            exit;
        }
    }
}

miz_database_header('Users', $error);
?>

<?php if ($current === false) { ?>
<a class="btn btn-outline-secondary btn-sm" href="/database-users.php">Quay lại</a>
<?php } elseif ($action === 'delete') { ?>
<form method="post" class="card card-body mb-3 small">
    <p>Xoá tài khoản <strong class="text-break"><?= e($current) ?></strong> và các quyền liên quan? Các database được giữ nguyên.</p>
    <div class="d-flex gap-2">
        <button class="btn btn-sm btn-danger" type="submit">Xoá tài khoản</button>
        <a class="btn btn-sm btn-outline-secondary" href="/database-users.php">Huỷ</a>
    </div>
</form>
<?php } else { ?>
<form method="post" class="card card-body mb-3 small">
    <div class="row g-2 align-items-end">
        <div class="col-md">
            <?php if ($action === 'add') { ?>
            <label class="form-label" for="user">User</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text"><?= MIZ_DATABASE_PREFIX ?></span>
                <input class="form-control" id="user" name="user" value="<?= e($user) ?>" required>
            </div>
            <?php } else { ?>
            <div class="form-label">User</div>
            <div class="form-control-plaintext form-control-sm text-break"><?= e($current) ?></div>
            <?php } ?>
        </div>
        <div class="col-md">
            <label class="form-label" for="password">Password</label>
            <input class="form-control form-control-sm" id="password" name="password" type="password"
                autocomplete="new-password" required>
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-sm btn-primary" type="submit"><?= $action === 'add' ? 'Add' : 'Lưu' ?></button>
            <?php if ($action === 'edit') { ?>
            <a class="btn btn-sm btn-outline-secondary" href="/database-users.php">Huỷ</a>
            <?php } ?>
        </div>
    </div>
</form>
<?php } ?>

<?php
if ($action === 'add') {
    miz_database_items(miz_database_users(), 'Chưa có tài khoản nào.', true);
}

require SITE_FOOTER;
