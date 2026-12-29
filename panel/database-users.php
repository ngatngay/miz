<?php

$database_page = 'Users';
require __DIR__ . '/database-index.php';

$action = isset($_GET['delete']) ? 'delete' : (isset($_GET['edit']) ? 'edit' : 'add');
$error = '';
$current = '';
$user = '';

if ($action !== 'add') {
    $id = filter_var($_GET[$action], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $stmt = $DB->prepare('SELECT `user` FROM `database_users` WHERE `id` = ?');
    $stmt->execute([$id]);
    $current = $stmt->fetchColumn();
    $stmt->closeCursor();
    if ($current === false) {
        $error = 'Tài khoản không tồn tại.';
    } else {
        $user = substr($current, 3);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    if ($action === 'delete') {
        $stmt = $DB->prepare('DELETE FROM `database_users` WHERE `id` = ?');
        $params = [$id];
    } else {
        $user = is_string($_POST['user'] ?? null) ? trim($_POST['user']) : '';
        $password = $_POST['password'] ?? '';
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $user)) {
            $error = 'Tên tài khoản chỉ được chứa chữ cái không dấu, chữ số và dấu gạch dưới.';
        } elseif (!is_string($password) || ($action === 'add' && $password === '') || str_contains($password, "\0")) {
            $error = 'Mật khẩu không hợp lệ.';
        } elseif ($action === 'add') {
            $stmt = $DB->prepare('INSERT INTO `database_users` (`user`, `password`) VALUES (?, ?)');
            $params = ['db_' . $user, $password];
        } else {
            $stmt = $DB->prepare(
                "UPDATE `database_users` SET `user` = ?, `password` = COALESCE(NULLIF(?, ''), `password`) WHERE `id` = ?"
            );
            $params = ['db_' . $user, $password, $id];
        }
    }

    if ($error === '') {
        if (!$stmt->execute($params)) {
            $error = $stmt->errorCode() === '23000' ? 'Tài khoản đã tồn tại.' : 'Không thể lưu thay đổi.';
        } elseif ($stmt->rowCount() === 0) {
            $error = 'Tài khoản không còn tồn tại.';
        } else {
            header('Location: /database-users.php?done=' . $action);
            exit;
        }
    }
}

database_header($error);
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
            <label class="form-label" for="user">User</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text">db_</span>
                <input class="form-control" id="user" name="user" value="<?= e($user) ?>" required>
            </div>
        </div>
        <div class="col-md">
            <label class="form-label" for="password">Password</label>
            <input class="form-control form-control-sm" id="password" name="password" type="password"
                autocomplete="new-password" <?= $action === 'add' ? 'required' : 'placeholder="Để trống nếu không đổi"' ?>>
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
    database_items($DB->query('SELECT `id`, `user` AS `name` FROM `database_users` ORDER BY `user`'), 'Chưa có tài khoản nào.');
}

require SITE_FOOTER;
