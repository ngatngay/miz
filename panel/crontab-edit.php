<?php

define('ACCESS', true);
require __DIR__ . '/system/init.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id < 0 || (string) $id !== ($_GET['id'] ?? '0')) {
    exit('ID không hợp lệ.');
}

function crontab_form_fields(array $item): void
{
    echo '<div class="row g-2 mb-2">';
    echo '<div class="col-md-3">';
    echo '<label class="form-label">user</label>';
    echo '<input class="form-control form-control-sm" type="text" name="user" value="' . e($item['user']) . '" placeholder="www" required>';
    echo '</div>';
    echo '<div class="col-md-9">';
    echo '<label class="form-label">expression</label>';
    echo '<input class="form-control form-control-sm font-monospace" type="text" name="expression" value="' . e($item['expression']) . '" placeholder="* * * * *" required>';
    echo '</div>';
    echo '</div>';

    echo '<div class="mb-2">';
    echo '<label class="form-label">cmd</label>';
    echo '<input class="form-control form-control-sm font-monospace" type="text" name="cmd" value="' . e($item['cmd']) . '" placeholder="command..." required>';
    echo '</div>';

    echo '<div class="mb-2">';
    echo '<label class="form-label">desc</label>';
    echo '<textarea class="form-control form-control-sm font-monospace" name="desc" rows="3" placeholder="mô tả...">' . e($item['desc']) . '</textarea>';
    echo '</div>';
}

$errors = [];
$item = miz_cron::config_tpl();
if ($id > 0) {
    $stmt = $DB->prepare('SELECT `user`, `expression`, `cmd`, `desc` FROM `crons` WHERE `id` = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    $stmt->closeCursor();
    if (!$item) {
        $errors[] = 'Cron không tồn tại.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item) {
    $data = array_intersect_key($_POST, $item) + $item;
    $error = miz_cron::validate($data);
    if ($error !== null) {
        $errors[] = $error;
    } else {
        try {
            $action = $id === 0 ? 'add' : 'edit';
            if ($id === 0) {
                $sql = 'INSERT INTO `crons` (`user`, `expression`, `cmd`, `desc`)
                        VALUES (:user, :expression, :cmd, :desc)';
            } else {
                $sql = 'UPDATE `crons` SET `user` = :user, `expression` = :expression,
                            `cmd` = :cmd, `desc` = :desc WHERE `id` = :id';
                $data['id'] = $id;
            }

            $stmt = $DB->prepare($sql);
            $stmt->execute($data);
            if (!$stmt->rowCount()) {
                $errors[] = 'Cron không còn tồn tại.';
            } else {
                if ($id === 0) {
                    $id = (int) $DB->lastInsertId();
                }
                $error = miz_cron::deploy();
                if ($error === null) {
                    header('Location: /crontab.php?done=' . $action);
                    exit;
                }
                $errors[] = 'Đã lưu cron trong SQLite. ' . $error;
            }
        } catch (PDOException $e) {
            $errors[] = 'Không lưu hoặc áp dụng được cron.';
        }
    }

    $item = array_replace($item, array_filter($data, 'is_string'));
}

$is_edit = $id > 0;
$site_title = $is_edit ? 'Sửa cron' : 'Thêm cron';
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
            <?php crontab_form_fields($item); ?>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><?= $is_edit ? 'Lưu' : 'Thêm' ?></button>
                <a class="btn btn-outline-secondary btn-sm" href="/crontab.php">Hủy</a>
            </div>
        </div>
    </div>
</form>
<?php } else { ?>
<a class="btn btn-outline-secondary btn-sm" href="/crontab.php">Quay lại danh sách</a>
<?php } ?>

<?php require SITE_FOOTER; ?>
