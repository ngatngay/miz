<?php

$database_page = 'Databases';
require __DIR__ . '/database-index.php';

$action = isset($_GET['delete']) ? 'delete' : (isset($_GET['edit']) ? 'edit' : 'add');
$error = '';
$current = '';
$name = '';

if ($action !== 'add') {
    $id = filter_var($_GET[$action], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $stmt = $DB->prepare('SELECT `name` FROM `databases` WHERE `id` = ?');
    $stmt->execute([$id]);
    $current = $stmt->fetchColumn();
    $stmt->closeCursor();
    if ($current === false) {
        $error = 'Database không tồn tại.';
    } else {
        $name = substr($current, 3);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    if ($action === 'delete') {
        $stmt = $DB->prepare('DELETE FROM `databases` WHERE `id` = ?');
        $params = [$id];
    } else {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $name)) {
            $error = 'Tên database chỉ được chứa chữ cái không dấu, chữ số và dấu gạch dưới.';
        } elseif ($action === 'add') {
            $stmt = $DB->prepare('INSERT INTO `databases` (`name`) VALUES (?)');
            $params = ['db_' . $name];
        } else {
            $stmt = $DB->prepare('UPDATE `databases` SET `name` = ? WHERE `id` = ?');
            $params = ['db_' . $name, $id];
        }
    }

    if ($error === '') {
        if (!$stmt->execute($params)) {
            $error = $stmt->errorCode() === '23000' ? 'Database đã tồn tại.' : 'Không thể lưu thay đổi.';
        } elseif ($stmt->rowCount() === 0) {
            $error = 'Database không còn tồn tại.';
        } else {
            header('Location: /database-list.php?done=' . $action);
            exit;
        }
    }
}

database_header($error);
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
                <span class="input-group-text">db_</span>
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
    database_items($DB->query('SELECT `id`, `name` FROM `databases` ORDER BY `name`'), 'Chưa có database nào.');
}

require SITE_FOOTER;
