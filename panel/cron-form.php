<?php

defined('ACCESS') or exit('Not access');

function cron_form_fields(array $item): void
{
    echo '<div class="row g-2 mb-2">';
    echo '<div class="col-md-3">';
    echo '<label class="form-label">user</label>';
    echo '<input class="form-control form-control-sm" type="text" name="user" value="' . e($item['user'] ?? 'www') . '" placeholder="www" required>';
    echo '</div>';
    echo '<div class="col-md-9">';
    echo '<label class="form-label">expression</label>';
    echo '<input class="form-control form-control-sm font-monospace" type="text" name="expression" value="' . e($item['expression'] ?? '') . '" placeholder="* * * * *" required>';
    echo '</div>';
    echo '</div>';

    echo '<div class="mb-2">';
    echo '<label class="form-label">cmd</label>';
    echo '<input class="form-control form-control-sm font-monospace" type="text" name="cmd" value="' . e($item['cmd'] ?? '') . '" placeholder="command..." required>';
    echo '</div>';

    echo '<div class="mb-2">';
    echo '<label class="form-label">desc</label>';
    echo '<textarea class="form-control form-control-sm font-monospace" name="desc" rows="3" placeholder="mô tả...">' . e($item['desc'] ?? '') . '</textarea>';
    echo '</div>';
}

$errors = [];
$item = [];
if ($id > 0) {
    $stmt = $DB->prepare('SELECT `user`, `expression`, `cmd`, `desc` FROM `crons` WHERE `id` = ?');
    if (!$stmt || !$stmt->execute([$id])) {
        $item = false;
        $errors[] = 'Không đọc được cron.';
    } else {
        $item = $stmt->fetch();
        if ($item === false) {
            $errors[] = $stmt->errorCode() === '00000' ? 'Cron không tồn tại.' : 'Không đọc được cron.';
        }
        $stmt->closeCursor();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item !== false) {
    foreach (['user', 'expression', 'cmd', 'desc'] as $key) {
        $item[$key] = $_POST[$key] ?? '';
        if (!is_string($item[$key]) || str_contains($item[$key], "\0")) {
            $item[$key] = '';
            $errors[] = "Trường cron không hợp lệ ($key).";
        }
    }

    if (!$errors) {
        if (!preg_match('/^[a-zA-Z0-9_.-]+[$]?$/D', $item['user'])) {
            $errors[] = 'User cron không hợp lệ.';
        }

        if (
            !preg_match('/^@(reboot|yearly|annually|monthly|weekly|daily|midnight|hourly)$/D', $item['expression'])
            && !preg_match('/^([*0-9a-zA-Z,\/-]+[ \t]+){4}[*0-9a-zA-Z,\/-]+$/D', $item['expression'])
        ) {
            $errors[] = 'Biểu thức cron không hợp lệ.';
        }

        if (trim($item['cmd']) === '' || preg_match('/[\r\n]/', $item['cmd'])) {
            $errors[] = 'Lệnh cron phải nằm trên một dòng.';
        }
    }

    if (!$errors) {
        $action = $id === 0 ? 'add' : 'edit';
        if ($id === 0) {
            $sql = 'INSERT INTO `crons` (`user`, `expression`, `cmd`, `desc`)
                    VALUES (:user, :expression, :cmd, :desc)';
        } else {
            $sql = 'UPDATE `crons` SET `user` = :user, `expression` = :expression,
                        `cmd` = :cmd, `desc` = :desc WHERE `id` = :id';
            $item['id'] = $id;
        }

        $stmt = $DB->prepare($sql);
        if (!$stmt || !$stmt->execute($item)) {
            $errors[] = 'Không lưu được cron.';
        } elseif (!$stmt->rowCount()) {
            $errors[] = 'Cron không còn tồn tại.';
        } else {
            setting_set_update('crons', true);
            header('Location: /cron-list.php?done=' . $action);
            exit;
        }
    }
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

<?php if ($item !== false) { ?>
<form method="post">
    <div class="card shadow-sm mb-3 small">
        <div class="card-body">
            <?php cron_form_fields($item); ?>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><?= $is_edit ? 'Lưu' : 'Thêm' ?></button>
                <a class="btn btn-outline-secondary btn-sm" href="/cron-list.php">Hủy</a>
            </div>
            <div class="mt-3 small text-muted">
                <strong>Lưu ý</strong>
                <div><code>* * * * *</code> lần lượt là phút (0–59), giờ (0–23), ngày (1–31),
                    tháng (1–12 hoặc JAN đến DEC), thứ (0–7 hoặc SUN đến SAT, 0 và 7 là Chủ nhật).</div>
                <div class="mt-2"><strong>Ví dụ</strong></div>
                <div><code>* * * * *</code> — Mỗi phút.</div>
                <div><code>*/5 * * * *</code> — Mỗi 5 phút.</div>
                <div><code>0 0 * * *</code> — 00:00 mỗi ngày.</div>
                <div><code>0 8 * * 1-5</code> — 08:00 từ thứ Hai đến thứ Sáu.</div>
                <div><code>0 0 1,15 * *</code> — 00:00 ngày 1 và 15 mỗi tháng.</div>
                <div class="mt-2"><strong>Biểu thức đặc biệt</strong></div>
                <div><code>@reboot</code> — Khi dịch vụ cron khởi động.</div>
                <div><code>@yearly</code>, <code>@annually</code> — Mỗi năm.</div>
                <div><code>@monthly</code> — Mỗi tháng.</div>
                <div><code>@weekly</code> — Mỗi tuần.</div>
                <div><code>@daily</code>, <code>@midnight</code> — Mỗi ngày.</div>
                <div><code>@hourly</code> — Mỗi giờ.</div>
            </div>
        </div>
    </div>
</form>
<?php } else { ?>
<a class="btn btn-outline-secondary btn-sm" href="/cron-list.php">Quay lại danh sách</a>
<?php } ?>

<?php require SITE_FOOTER; ?>
