<?php

require __DIR__ . '/database-init.php';

$host = '';
$note = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $host = miz_database_post_name('host');
        $note = miz_database_post_name('note');
        $normalized = miz_database_remote_host($host);
        if ($normalized === false) {
            $error = 'Host không hợp lệ.';
        } else {
            $stmt = $DB->prepare(
                'INSERT INTO `database_remotes` (`host`, `note`) VALUES (?, ?)
                 ON CONFLICT (`host`) DO NOTHING'
            );
            if (!$stmt->execute([$normalized, $note])) {
                $error = 'Không thể thêm host.';
            } elseif (!$stmt->rowCount()) {
                $error = 'Host đã tồn tại.';
            }
        }
    } elseif ($action === 'delete') {
        $stmt = $DB->prepare('DELETE FROM `database_remotes` WHERE `host` = ?');
        if (!$stmt->execute([miz_database_post_name('host')])) {
            $error = 'Không thể xoá host.';
        } elseif (!$stmt->rowCount()) {
            $error = 'Host không tồn tại.';
        }
    } else {
        $error = 'Thao tác không hợp lệ.';
    }

    if ($error === '') {
        header('Location: /database-remote.php?done=' . $action);
        exit;
    }
}

miz_database_header('Remote', $error);
?>

<form method="post" class="card card-body mb-3 small">
    <div class="row g-2 align-items-end">
        <div class="col-md">
            <label class="form-label" for="host">Host</label>
            <input class="form-control form-control-sm" type="text" name="host" id="host"
                value="<?= e($host) ?>" required>
        </div>
        <div class="col-md">
            <label class="form-label" for="note">Note</label>
            <input class="form-control form-control-sm" type="text" name="note" id="note"
                value="<?= e($note) ?>">
        </div>
        <div class="col-md-auto">
            <button type="submit" class="btn btn-sm btn-primary" name="action" value="add">Add</button>
        </div>
    </div>
    <div class="form-text">
        Nhập IPv4, IPv6 hoặc tiền tố kết thúc bằng % (ví dụ 192.168.1.% hoặc 2001:db8:%).
        Nhập % để cho phép mọi IP kết nối đến tất cả tài khoản database do miz quản lý.
    </div>
</form>

<?php
$remotes = $DB->query('SELECT `host`, `note` FROM `database_remotes` ORDER BY `host`');
$remote = $remotes->fetch();
?>

<?php if (!$remote) { ?>
<div class="alert alert-info">Chưa có host truy cập từ xa nào.</div>
<?php } else { ?>
<div class="list-group small">
    <?php do { ?>
    <form method="post" class="list-group-item d-flex gap-2 align-items-center">
        <div class="me-auto text-break">
            <div class="font-monospace"><?= e($remote['host']) ?></div>
            <div class="text-body-secondary"><?= e($remote['note']) ?></div>
        </div>
        <input type="hidden" name="host" value="<?= e($remote['host']) ?>">
        <button type="submit" class="btn btn-sm btn-danger flex-shrink-0" name="action" value="delete">Xoá</button>
    </form>
    <?php } while ($remote = $remotes->fetch()); ?>
</div>
<?php } ?>

<?php require SITE_FOOTER; ?>
