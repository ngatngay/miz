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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');

    $id = $_POST['id'] ?? '';
    if (!is_string($id) || !isset($services[$id])) {
        http_response_code(400);
        exit('Invalid ID.');
    }

    $cmd = 'systemctl status ' . escapeshellarg($services[$id]) . ' --no-pager 2>&1';
    $cmd_out = [];
    exec($cmd, $cmd_out, $cmd_code);

    echo implode("\n", $cmd_out);
    exit;
}

$site_title = 'logs';
require SITE_HEADER;
?>

<h1 class="h4 mb-3">Logs</h1>

<div class="mb-3">
    <select id="log-id" class="form-select form-select-sm">
        <?php foreach ($services as $id => $service) { ?>
        <option value="<?= e($id) ?>" <?= $id === 'config' ? 'selected' : '' ?>><?= e($id) ?></option>
        <?php } ?>
    </select>
</div>

<div class="d-flex gap-3 mb-2 small">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="auto-reload" checked>
        <label class="form-check-label" for="auto-reload">Auto Reload</label>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="wrap" checked>
        <label class="form-check-label" for="wrap">Wrap</label>
    </div>
</div>

<pre id="log-output" class="code-custom" style="height: 65vh; overflow: auto; font-size: small; white-space: pre-wrap; overflow-wrap: anywhere;"></pre>

<script>
$(() => {
    const $log_id = $("#log-id");
    const $auto_reload = $("#auto-reload");
    const $wrap = $("#wrap");
    const $output = $("#log-output");
    let request = null;

    const reload = () => {
        if (request) {
            return;
        }

        request = $.ajax({
            url: "logs.php",
            method: "POST",
            data: {id: $log_id.val()},
            dataType: "text"
        }).done((data) => {
            if ($output.text() !== data) {
                $output.text(data);
            }
        }).fail((xhr, status) => {
            if (status !== "abort") {
                $output.text(xhr.responseText || "Không tải được log.");
            }
        }).always(() => {
            request = null;
        });
    };

    $log_id.on("change", () => {
        if (request) {
            request.abort();
        }
        $output.text("");
        reload();
    });

    $auto_reload.on("change", () => {
        if ($auto_reload.prop("checked")) {
            reload();
        }
    });

    $wrap.on("change", () => {
        $output.css({
            "white-space": $wrap.prop("checked") ? "pre-wrap" : "pre",
            "overflow-wrap": $wrap.prop("checked") ? "anywhere" : "normal"
        });
    });

    setInterval(() => {
        if ($auto_reload.prop("checked")) {
            reload();
        }
    }, 5000);

    reload();
});
</script>

<?php require SITE_FOOTER; ?>
