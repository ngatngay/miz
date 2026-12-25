<?php

define('ACCESS', true);
require __DIR__ . '/system/init.php';

$id = panel_item_id();
$stmt = $DB->prepare('SELECT `domains`, `mode`, `status`, `data` FROM `domains` WHERE `id` = ?');
$stmt->execute([$id]);
$domain = $stmt->fetch();
$stmt->closeCursor();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $domain) {
    $DB->prepare('DELETE FROM `domains` WHERE `id` = ?')->execute([$id]);
    miz_domain::clear_preview(miz_domain::parse_id($domain['domains']));
    header('Location: /');
    exit;
}

if ($domain) {
    $data = json_decode($domain['data'], true);
    unset($domain['data']);
    $domain['domains'] = trim($domain['domains']);
    if (is_array($data)) {
        $domain += $data;
    } else {
        $domain['data_error'] = 'JSON domain không hợp lệ.';
    }
}

$site_title = 'xoá domain';

require SITE_HEADER;

?>

<h1 class="h4 mb-3">Xóa domain</h1>

<?php if (!$domain) { ?>
    <div class="alert alert-danger">Domain không tồn tại</div>
<?php } else { ?>
    <pre class="code-custom"><?= e(var_export($domain, true)) ?></pre>

    <form method="post" class="mt-3">
        <button type="submit" class="btn btn-danger">Xóa</button>
        <a class="btn btn-outline-secondary" href="/domain-list.php">Hủy</a>
    </form>
<?php } ?>

<?php require SITE_FOOTER; ?>
