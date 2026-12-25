<?php

define('ACCESS', true);
require __DIR__ . '/system/init.php';

function ftptab_fields(array $item, bool $is_edit): void
{
    echo '<div class="row g-2 mb-2">';
    echo '<div class="col-md-4">';
    echo '<label class="form-label">user</label>';
    echo '<input class="form-control form-control-sm" type="text" name="user" value="' . e($item['user']) . '" placeholder="site1" required>';
    echo '</div>';
    echo '<div class="col-md-8">';
    echo '<label class="form-label">password</label>';
    echo '<input class="form-control form-control-sm font-monospace" type="password" name="password" value="" placeholder="' . ($is_edit ? 'Để trống nếu không đổi' : 'password...') . '"' . ($is_edit ? '' : ' required') . '>';
    echo '</div>';
    echo '</div>';

    echo '<div class="mb-2">';
    echo '<label class="form-label">path</label>';
    echo '<div class="input-group input-group-sm">';
    echo '<span class="input-group-text">/home/www/</span>';
    echo '<input class="form-control font-monospace" type="text" name="path" value="' . e($item['path']) . '" placeholder="site1 (có thể trống)">';
    echo '</div>';
    echo '</div>';
}

$id = panel_item_id();
$errors = [];
$item = ['user' => '', 'path' => ''];
if ($id !== null) {
    $stmt = $DB->prepare('SELECT `user`, `path` FROM `ftps` WHERE `id` = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    $stmt->closeCursor();
    if (!$item) {
        $errors[] = 'Tài khoản FTP không tồn tại.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item) {
    if (!is_string($_POST['user'] ?? '') || !is_string($_POST['password'] ?? '') || !is_string($_POST['path'] ?? '')) {
        $errors[] = 'Dữ liệu FTP không hợp lệ.';
    } else {
        $item['user'] = miz_ftp::sanitize_user($_POST['user'] ?? '');
        $path = miz_ftp::normalize_path($_POST['path'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($path === null) {
            $errors[] = 'Path không hợp lệ.';
        } else {
            $item['path'] = $path;
        }

        $error = miz_ftp::validate($item['user'], $password, $id !== null);
        if ($error !== null) {
            $errors[] = $error;
        }
    }

    if (!$errors) {
        try {
            $stmt = $DB->prepare('SELECT `id` FROM `ftps` WHERE `id` IS NOT :id AND `user` = :user LIMIT 1');
            $stmt->execute(['id' => $id, 'user' => $item['user']]);
            if ($stmt->fetchColumn() !== false) {
                $errors[] = 'User đã tồn tại.';
            } else {
                $action = $id === null ? 'add' : 'edit';
                if ($id === null) {
                    $DB->prepare('INSERT INTO `ftps` (`user`, `path`, `password`) VALUES (?, ?, ?)')
                        ->execute([$item['user'], $item['path'], $password]);
                    $id = (int) $DB->lastInsertId();
                } else {
                    $stmt = $DB->prepare(
                        "UPDATE `ftps` SET `user` = ?, `path` = ?, `password` = COALESCE(NULLIF(?, ''), `password`)
                         WHERE `id` = ?"
                    );
                    $stmt->execute([$item['user'], $item['path'], $password, $id]);
                    if (!$stmt->rowCount()) {
                        $errors[] = 'Tài khoản FTP không còn tồn tại.';
                    }
                }

                if (!$errors) {
                    [$ok, $output] = miz_ftp::apply();
                    if ($ok) {
                        header('Location: /ftptab.php?done=' . $action);
                        exit;
                    }
                    $errors[] = 'Đã lưu trong SQLite. Không áp dụng được cấu hình FTP. ' . $output;
                }
            }
        } catch (PDOException $e) {
            $errors[] = ($e->errorInfo[1] ?? null) === 19 ? 'User đã tồn tại.' : 'Không lưu được tài khoản FTP.';
        }
    }
}

$is_edit = $id !== null;
$site_title = $is_edit ? 'Sửa tài khoản FTP' : 'Thêm tài khoản FTP';
require SITE_HEADER;
?>

<h1 class="h4 mb-3"><?= e($site_title) ?></h1>

<?php if ($errors) { ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $error) { ?>
    <div><?= e($error) ?></div>
    <?php } ?>
</div>
<?php } ?>

<?php if ($item) { ?>
<form method="post">
    <?php if ($is_edit) { ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <?php } ?>

    <div class="card shadow-sm mb-3 small">
        <div class="card-body">
            <?php ftptab_fields($item, $is_edit); ?>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><?= $is_edit ? 'Lưu' : 'Thêm' ?></button>
                <a class="btn btn-outline-secondary btn-sm" href="/ftptab.php">Hủy</a>
            </div>
        </div>
    </div>
</form>
<?php } else { ?>
<a class="btn btn-outline-secondary btn-sm" href="/ftptab.php">Quay lại danh sách</a>
<?php } ?>

<?php require SITE_FOOTER; ?>
