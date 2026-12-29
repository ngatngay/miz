<?php

$database_page = 'Grants';
require __DIR__ . '/database-index.php';

$user = '';
$database = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $user = is_string($_POST['user'] ?? null) ? trim($_POST['user']) : '';
        $database = is_string($_POST['database'] ?? null) ? trim($_POST['database']) : '';
        $stmt = $DB->prepare(
            'SELECT (SELECT `id` FROM `database_users` WHERE `user` = ?) AS `user_id`,
                    (SELECT `id` FROM `databases` WHERE `name` = ?) AS `database_id`'
        );
        $stmt->execute([$user, $database]);
        $ids = $stmt->fetch();
        $stmt->closeCursor();

        if (!$ids) {
            $error = 'Không thể kiểm tra tài khoản và database.';
        } elseif ($ids['user_id'] === null) {
            $error = 'Tài khoản không tồn tại.';
        } elseif ($ids['database_id'] === null) {
            $error = 'Database không tồn tại.';
        } else {
            $stmt = $DB->prepare(
                'INSERT INTO `database_grants` (`user_id`, `database_id`) VALUES (?, ?)
                 ON CONFLICT (`user_id`, `database_id`) DO NOTHING'
            );
            if (!$stmt->execute([$ids['user_id'], $ids['database_id']])) {
                $error = 'Không thể thêm quyền.';
            } elseif (!$stmt->rowCount()) {
                $error = 'Tài khoản đã có quyền truy cập database này.';
            }
        }
    } elseif ($action === 'delete') {
        $user_id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $database_id = filter_var($_POST['database_id'] ?? null, FILTER_VALIDATE_INT);
        if ($user_id < 1 || $database_id < 1) {
            $error = 'ID không hợp lệ.';
        } else {
            $stmt = $DB->prepare('DELETE FROM `database_grants` WHERE `user_id` = ? AND `database_id` = ?');
            if (!$stmt->execute([$user_id, $database_id])) {
                $error = 'Không thể thu hồi quyền.';
            } elseif (!$stmt->rowCount()) {
                $error = 'Quyền truy cập không tồn tại.';
            }
        }
    } else {
        $error = 'Thao tác không hợp lệ.';
    }

    if ($error === '') {
        header('Location: /database-grants.php?done=' . $action);
        exit;
    }
}

database_header($error);
?>

<form method="post" class="card card-body mb-3 small">
    <div class="row g-2 align-items-end">
        <div class="col-md">
            <label class="form-label" for="user">User</label>
            <input class="form-control form-control-sm" type="text" name="user" id="user" list="users"
                placeholder="Tìm tài khoản..." value="<?= e($user) ?>" required>
            <datalist id="users">
                <?php $users = $DB->query('SELECT `user` FROM `database_users` ORDER BY `user`'); ?>
                <?php while ($item = $users->fetch()) { ?>
                <option value="<?= e($item['user']) ?>"></option>
                <?php } ?>
            </datalist>
        </div>
        <div class="col-md">
            <label class="form-label" for="database">Database</label>
            <input class="form-control form-control-sm" type="text" name="database" id="database" list="databases"
                placeholder="Tìm database..." value="<?= e($database) ?>" required>
            <datalist id="databases">
                <?php $databases = $DB->query('SELECT `name` FROM `databases` ORDER BY `name`'); ?>
                <?php while ($item = $databases->fetch()) { ?>
                <option value="<?= e($item['name']) ?>"></option>
                <?php } ?>
            </datalist>
        </div>
        <div class="col-md-auto">
            <button type="submit" class="btn btn-sm btn-primary" name="action" value="add">Add</button>
        </div>
    </div>
</form>

<?php
$grants = $DB->query(
    'SELECT g.`user_id`, g.`database_id`, u.`user`, d.`name`
     FROM `database_grants` g
     INNER JOIN `database_users` u ON u.`id` = g.`user_id`
     INNER JOIN `databases` d ON d.`id` = g.`database_id`
     ORDER BY u.`user`, d.`name`'
);

$grant = $grants->fetch();
?>

<?php if (!$grant) { ?>
<div class="alert alert-info">Chưa có quyền truy cập nào.</div>
<?php } ?>

<?php while ($grant) { ?>
<?php $last_user_id = $grant['user_id']; ?>
<div class="card card-body small mb-2">
    <strong class="font-monospace text-break mb-2"><?= e($grant['user']) ?></strong>
    <div class="d-flex flex-wrap gap-2">
        <?php do { ?>
        <form method="post" class="d-inline-flex align-items-center border rounded bg-body-tertiary ps-2 mw-100">
            <span class="font-monospace text-break"><?= e($grant['name']) ?></span>
            <input type="hidden" name="user_id" value="<?= $grant['user_id'] ?>">
            <input type="hidden" name="database_id" value="<?= $grant['database_id'] ?>">
            <button type="submit" name="action" value="delete" class="btn btn-sm text-danger"
                aria-label="Thu hồi quyền của <?= e($grant['user']) ?> trên <?= e($grant['name']) ?>">&times;</button>
        </form>
        <?php
            $grant = $grants->fetch();
        } while ($grant && $grant['user_id'] === $last_user_id);
        ?>
    </div>
</div>
<?php } ?>

<?php require SITE_FOOTER; ?>
