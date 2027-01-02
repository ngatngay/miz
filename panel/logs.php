<?php

define('ACCESS', true);
require __DIR__ . '/init.php';

$services = [
    'config' => 'miz-config',
    'config-ftps' => 'miz-config-ftps',
    'config-crons' => 'miz-config-crons',
    'certs' => 'miz-certs',
    'panel' => 'miz-panel',
    'gen-apache-webstats' => 'miz-gen-apache-webstats',
    'haproxy' => 'haproxy',
    'apache2' => 'apache2',
    'mysql' => 'mariadb',
];

header('Cache-Control: no-store');

$id = $_GET['id'] ?? 'config';
if (!is_string($id) || !isset($services[$id])) {
    http_response_code(400);
    exit('Invalid ID.');
}

$cmd = 'systemctl status ' . escapeshellarg($services[$id]) . ' --no-pager 2>&1';
$cmd_out = [];
exec($cmd, $cmd_out, $cmd_code);

$site_title = 'logs';
require SITE_HEADER;
?>

<h1 class="h4 mb-3">Logs</h1>

<form method="get" action="/logs.php" class="mb-3">
    <select name="id" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach (array_keys($services) as $key) { ?>
        <option value="<?= e($key) ?>" <?= $key === $id ? 'selected' : '' ?>><?= e($key) ?></option>
        <?php } ?>
    </select>
</form>

<div class="d-flex gap-3 mb-2 small">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="wrap" checked>
        <label class="form-check-label" for="wrap">Wrap</label>
    </div>
</div>

<pre id="log-output" class="code-custom" style="height: 65vh; overflow: auto; font-size: small; white-space: pre-wrap; overflow-wrap: anywhere;"><?= e(implode("\n", $cmd_out)) ?></pre>

<script>
$(() => {
    const $wrap = $("#wrap");
    const $output = $("#log-output");

    $wrap.on("change", () => {
        $output.css({
            "white-space": $wrap.prop("checked") ? "pre-wrap" : "pre",
            "overflow-wrap": $wrap.prop("checked") ? "anywhere" : "normal"
        });
    });
});
</script>

<?php require SITE_FOOTER; ?>
