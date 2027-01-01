<?php

define('ACCESS', true);
require __DIR__ . '/init.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1 || (string) $id !== $_GET['id']) {
    exit('ID không hợp lệ.');
}

$stmt = $DB->prepare('SELECT `domains`, `mode`, `status`, `data` FROM `domains` WHERE `id` = ?');
$stmt->execute([$id]);
$domain = $stmt->fetch();
$stmt->closeCursor();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $domain) {
    $DB->prepare('DELETE FROM `domains` WHERE `id` = ?')->execute([$id]);
    setting_set_update('domains', true);
    header('Location: /');
    exit;
}

if ($domain) {
    $data = json_decode($domain['data'], true);
    unset(
        $domain['data'],
        $data['mode_haproxy_tpl_origin'],
        $data['mode_apache_tpl_origin'],
        $data['mode_php_fpm_tpl_origin']
    );
    $domain['domains'] = trim($domain['domains']);
    $domain += $data;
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
