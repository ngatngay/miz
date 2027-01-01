<?php

defined('ACCESS') or exit('Not access');

function ftp_fields(array $item, bool $is_edit): void
{
    echo '<div class="row g-2 mb-2">';
    echo '<div class="col-md-4">';
    echo '<label class="form-label">user</label>';
    echo '<input class="form-control form-control-sm" type="text" name="user" value="' . e($item['user']) . '" placeholder="site1"' . ($is_edit ? ' readonly' : ' required') . '>';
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

$errors = [];
$item = ['user' => '', 'path' => ''];
if ($id > 0) {
    $stmt = $DB->prepare('SELECT `user`, `path` FROM `ftps` WHERE `id` = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    $stmt->closeCursor();
    if (!$item) {
        $errors[] = 'Tài khoản FTP không tồn tại.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item) {
    if (
        ($id === 0 && !is_string($_POST['user'] ?? ''))
        || !is_string($_POST['password'] ?? '')
        || !is_string($_POST['path'] ?? '')
    ) {
        $errors[] = 'Dữ liệu FTP không hợp lệ.';
    } else {
        if ($id === 0) {
            $item['user'] = trim($_POST['user'] ?? '');
        }

        $path = trim(trim($_POST['path'] ?? ''), '/');
        $password = $_POST['password'] ?? '';

        if (
            preg_match('/[\x00-\x1F\x7F]/', $path)
            || str_contains($path, '//')
            || preg_match('#(?:^|/)\.{1,2}(?:/|$)#D', $path)
        ) {
            $errors[] = 'Path không hợp lệ.';
        } else {
            $item['path'] = $path;
        }

        if (
            $id === 0
            && (!preg_match('/^[A-Za-z0-9._-]+$/D', $item['user']) || !preg_match('/[A-Za-z0-9]/', $item['user']))
        ) {
            $errors[] = 'User không hợp lệ.';
        } elseif (($id === 0 && $password === '') || preg_match('/[\x00\r\n]/', $password)) {
            $errors[] = 'Password không hợp lệ.';
        }
    }

    if (!$errors && $id === 0) {
        $stmt = $DB->prepare('SELECT `id` FROM `ftps` WHERE `user` = ? LIMIT 1');
        if (!$stmt || !$stmt->execute([$item['user']])) {
            $errors[] = 'Không kiểm tra được user FTP.';
        } elseif ($stmt->fetchColumn() !== false) {
            $errors[] = 'User đã tồn tại.';
        }
    }

    if (!$errors) {
        $dir = '/home/www/' . $item['path'];

        if (!is_dir($dir)) {
            $cmd = 'sudo -u www -g www -- sh -c '
                . escapeshellarg('umask 022; mkdir -p -- "$1"')
                . ' sh ' . escapeshellarg($dir);
            $cmd_out = [];
            exec($cmd . ' 2>&1', $cmd_out, $cmd_code);

            if ($cmd_code !== 0) {
                $errors[] = 'Không tạo được thư mục FTP.';
            }
        }
    }

    if (!$errors) {
        $action = $id === 0 ? 'add' : 'edit';
        if ($id === 0) {
            $stmt = $DB->prepare('INSERT INTO `ftps` (`user`, `path`, `password`) VALUES (?, ?, ?)');
            if (!$stmt || !$stmt->execute([$item['user'], $item['path'], $password])) {
                $errors[] = 'Không tạo được tài khoản FTP.';
            }
        } else {
            $stmt = $DB->prepare(
                "UPDATE `ftps` SET `path` = ?, `password` = COALESCE(NULLIF(?, ''), `password`)
                 WHERE `id` = ?"
            );
            if (!$stmt || !$stmt->execute([$item['path'], $password, $id])) {
                $errors[] = 'Không cập nhật được tài khoản FTP.';
            } elseif (!$stmt->rowCount()) {
                $errors[] = 'Tài khoản FTP không còn tồn tại.';
            }
        }

        if (!$errors) {
            setting_set_update('ftps', true);
            header('Location: /ftp-list.php?done=' . $action);
            exit;
        }
    }
}

$is_edit = $id > 0;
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
    <div class="card shadow-sm mb-3 small">
        <div class="card-body">
            <?php ftp_fields($item, $is_edit); ?>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><?= $is_edit ? 'Lưu' : 'Thêm' ?></button>
                <a class="btn btn-outline-secondary btn-sm" href="/ftp-list.php">Hủy</a>
            </div>
        </div>
    </div>
</form>
<?php } else { ?>
<a class="btn btn-outline-secondary btn-sm" href="/ftp-list.php">Quay lại danh sách</a>
<?php } ?>

<?php require SITE_FOOTER; ?>
