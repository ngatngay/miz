<?php

define('ACCESS', true);
require __DIR__ . '/init.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id < 0 || (string) $id !== ($_GET['id'] ?? '0')) {
    exit('ID không hợp lệ.');
}

$is_edit_mode = $id > 0;
$show_success = !empty($_GET['success']);
$success_act = $_GET['act'] ?? '';
$modes = ['php', 'static', 'proxy'];
$php_versions = ['0' => 'Tắt'];
foreach (miz_php_list_fpm() as $version) {
    $php_versions[$version] = 'PHP ' . $version;
}

if ($is_edit_mode) {
    $stmt = $DB->prepare('SELECT `domains`, `status`, `mode`, `data` FROM `domains` WHERE `id` = ?');
    $stmt->execute([$id]);
    $site = $stmt->fetch();
    $stmt->closeCursor();
    if (!$site) {
        require SITE_HEADER;
        echo '<div class="alert alert-danger">Domain không tồn tại.</div>';
        require SITE_FOOTER;
        exit;
    }

    $forms = json_decode($site['data'], true);
    $forms['domains'] = trim($site['domains'], "\n");
    $forms['status'] = $site['status'];
    $forms['mode'] = $site['mode'];
} else {
    $forms = miz_domain_config_tpl();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_intersect_key($_POST, miz_domain_config_tpl()) as $key => $value) {
        if (!is_string($value)) {
            $errors[] = "Giá trị không hợp lệ ($key).";
        } else {
            $forms[$key] = trim($value);
        }
    }

    if ($forms['mode'] === 'php' && !isset($php_versions[$forms['mode_php']])) {
        $errors[] = 'Phiên bản PHP-FPM đã chọn chưa được cài đặt.';
    }

    if (!$errors) {
        $result = miz_domain_save($forms, $id);
        if (is_int($result)) {
            $id = $result;
            setting_set_update('domains', true);
        } else {
            $errors[] = $result;
        }

        if (!$errors) {
            header('Location: domain-edit.php?id=' . $id . '&success=1&act=' . ($is_edit_mode ? 'edit' : 'add'));
            exit;
        }
    }
}

$site_title = $is_edit_mode ? 'Cập nhật domain' : 'Thêm domain';

require SITE_HEADER;

?>

<h1 class="h4 mb-3"><?= e($site_title) ?></h1>

<?php if (!empty($errors)) { ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $error_message) { ?>
    <div><?= e($error_message) ?></div>
    <?php } ?>
</div>
<?php } ?>

<?php if ($show_success) { ?>
<div class="alert alert-success">
    <div><?= e($success_act === 'add' ? 'Thêm domain thành công.' : 'Cập nhật domain thành công.') ?></div>

</div>
<?php } ?>

<form method="post">
    <ul class="nav nav-pills flex-wrap gap-2" id="config-tab" role="tablist" aria-label="Cấu hình domain" style="font-size: 12px;">
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-secondary active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general-pane" type="button" role="tab" aria-controls="general-pane" aria-selected="true">Chung</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-secondary" id="haproxy-tab" data-bs-toggle="tab" data-bs-target="#haproxy-pane" type="button" role="tab" aria-controls="haproxy-pane" aria-selected="false">HAProxy</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-secondary" id="apache-tab" data-bs-toggle="tab" data-bs-target="#apache-pane" type="button" role="tab" aria-controls="apache-pane" aria-selected="false">Apache</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-secondary" id="php-fpm-tab" data-bs-toggle="tab" data-bs-target="#php-fpm-pane" type="button" role="tab" aria-controls="php-fpm-pane" aria-selected="false">PHP-FPM</button>
        </li>
    </ul>

    <div class="tab-content mt-2" id="config-tab-content">
        <div class="tab-pane fade show active" id="general-pane" role="tabpanel" aria-labelledby="general-tab" tabindex="0">
            <div class="mb-3">
                <label class="form-label" for="status">STATUS</label>
                <select id="status" name="status" class="form-select">
                    <option value="on" <?= $forms['status'] === 'on' ? 'selected' : '' ?>>On</option>
                    <option value="off" <?= $forms['status'] === 'off' ? 'selected' : '' ?>>Off</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">MODE</label>
                <select id="mode" name="mode" class="form-select">
                    <?php foreach ($modes as $m) { ?>
                    <option value="<?= e($m) ?>" <?= ($forms['mode'] == $m ? 'selected' : '') ?>>
                        <?= e($m) ?>
                    </option>
                    <?php } ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label" for="domains">Domains</label>
                <textarea class="form-control" id="domains" name="domains" rows="3" placeholder="example.com *.example.com"><?= e($forms['domains']) ?></textarea>
            </div>

            <div class="mb-3 miz_mode miz_mode_php miz_mode_static" id="dir_group">
                <label class="form-label" for="dir">Dir</label>
                <input type="text" class="form-control" id="dir" name="dir" value="<?= e($forms['dir']) ?>" placeholder="web/miz.com">
                <div><small><code id="dir_demo"></code></small></div>
            </div>

            <div class="mb-3 miz_mode miz_mode_php miz_mode_static" id="dir_run_group">
                <label class="form-label" for="dir_run">Dir Run</label>
                <input type="text" class="form-control" id="dir_run" name="dir_run" value="<?= e($forms['dir_run']) ?>">
                <div class="form-text">Chỉ định thư mục chạy <code>public/</code> và sửa lỗi <code>open_basedir</code> khi code cần chạy nằm trong thư mục con của dự án , dùng khi CMS như Laravel, Symfony. Phải biết Code chạy thế nào mà quyết định đặt hay không!</div>
            </div>

            <div class="miz_mode miz_mode_php">
                <div class="mb-3">
                    <label class="form-label" for="mode_php">PHP</label>
                    <select id="mode_php" name="mode_php" class="form-select">
                        <?php if (!isset($php_versions[$forms['mode_php']])) { ?>
                        <option value="<?= e($forms['mode_php']) ?>" selected>PHP <?= e($forms['mode_php']) ?> (chưa cài đặt)</option>
                        <?php } ?>
                        <?php foreach ($php_versions as $php_value => $php_label) { ?>
                        <option value="<?= e($php_value) ?>" <?= $forms['mode_php'] === (string) $php_value ? 'selected' : '' ?>>
                            <?= e($php_label) ?>
                        </option>
                        <?php } ?>
                    </select>
                </div>
            </div>

            <div class="miz_mode miz_mode_proxy">
                <div class="mb-3">
                    <label class="form-label">Proxy Config</label>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label mb-1">Scheme</label>
                        <select name="mode_proxy_scheme" class="form-select">
                            <option value="http" <?= $forms['mode_proxy_scheme'] === 'http' ? 'selected' : '' ?>>http</option>
                            <option value="https" <?= $forms['mode_proxy_scheme'] === 'https' ? 'selected' : '' ?>>https</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label mb-1">Host</label>
                        <input type="text" class="form-control" name="mode_proxy_host" value="<?= e($forms['mode_proxy_host']) ?>" placeholder="127.0.0.1">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label mb-1">Port</label>
                        <input type="text" class="form-control" name="mode_proxy_port" value="<?= e($forms['mode_proxy_port']) ?>" placeholder="8080">
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="ssl_mode">SSL Mode</label>
                <select id="ssl_mode" name="ssl_mode" class="form-select">
                    <option value="auto" <?= $forms['ssl_mode'] === 'auto' ? 'selected' : '' ?>>Auto</option>
                    <option value="self_signed" <?= $forms['ssl_mode'] === 'self_signed' ? 'selected' : '' ?>>Self Signed</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label" for="max_conn">Max Connection</label>
                <input type="number" class="form-control" id="max_conn" name="max_conn" value="<?= e($forms['max_conn']) ?>">
                <div class="form-text text-danger">Giới hạn request/s. Chỉ dùng khi bị DDOS hoặc có lý do đặc biệt như bảo mật thư mục,...</div>
            </div>
        </div>

        <div class="tab-pane fade" id="haproxy-pane" role="tabpanel" aria-labelledby="haproxy-tab" tabindex="0" style="font-size: 12px;">
            <div class="mb-2">Custom CONFIG (nâng cao, không chỉnh lung tung)</div>
            <textarea class="form-control font-monospace" name="mode_haproxy_tpl" rows="14" style="white-space: nowrap; overflow-x: auto; font-size: 12px;"><?= e($forms['mode_haproxy_tpl']) ?></textarea>

            <div class="mt-3 mb-1"><i>default</i></div>
            <pre class="code-custom" style="font-size: 12px;"><?= e($forms['mode_haproxy_tpl_origin'] ?? '') ?></pre>
        </div>

        <div class="tab-pane fade" id="apache-pane" role="tabpanel" aria-labelledby="apache-tab" tabindex="0" style="font-size: 12px;">
            <div class="mb-2">Custom CONFIG (nâng cao, không chỉnh lung tung)</div>
            <textarea class="form-control font-monospace" name="mode_apache_tpl" rows="14" style="white-space: nowrap; overflow-x: auto; font-size: 12px;"><?= e($forms['mode_apache_tpl']) ?></textarea>

            <div class="mt-3 mb-1"><i>default</i></div>
            <pre class="code-custom" style="font-size: 12px;"><?= e($forms['mode_apache_tpl_origin'] ?? '') ?></pre>
        </div>

        <div class="tab-pane fade" id="php-fpm-pane" role="tabpanel" aria-labelledby="php-fpm-tab" tabindex="0" style="font-size: 12px;">
            <div class="mb-2">Custom CONFIG (nâng cao, không chỉnh lung tung)</div>
            <div class="row g-2 mb-2">
                <div class="col-12 col-md-4">
                    <label class="form-label mb-1">max_process</label>
                    <input type="text" class="form-control" name="mode_php_fpm_max_process" placeholder="max_process" value="<?= e($forms['mode_php_fpm_max_process']) ?>">
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label mb-1">ini_open_basedir</label>
                    <input type="text" class="form-control" name="mode_php_fpm_ini_open_basedir" placeholder="ini_open_basedir" value="<?= e($forms['mode_php_fpm_ini_open_basedir']) ?>">
                </div>
            </div>
            <label class="form-label mb-1">ini</label>
            <div class="form-text mb-1">Chỉ chấp nhận ini set: <code>php_value</code>, <code>php_admin_value</code>.</div>
            <textarea class="form-control font-monospace" name="mode_php_fpm_ini" rows="14" placeholder="php_value[ini_key] = value..." style="white-space: nowrap; overflow-x: auto; font-size: 12px;"><?= e($forms['mode_php_fpm_ini']) ?></textarea>

            <div class="mt-3 mb-1"><i>default</i></div>
            <pre class="code-custom" style="font-size: 12px;"><?= e($forms['mode_php_fpm_tpl_origin'] ?? '') ?></pre>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-primary"><?= $is_edit_mode ? 'Lưu' : 'Thêm' ?></button>
        <a class="btn btn-outline-secondary" href="/domain-list.php">Hủy</a>
    </div>
</form>

<script>
$(() => {
    const $dir = $("#dir");
    const $dirRun = $("#dir_run");
    const $demo = $("#dir_demo");

    const normalize_dir = (value) => {
        const clean = (value || "").trim();
        return clean === "" ? "" : clean.replace(/^\/+|\/+$/g, "");
    };

    const sync_demo = () => {
        const d = normalize_dir($dir.val());
        const r = normalize_dir($dirRun.val());
        let base = "/home/www" + (d ? "/" + d : "");
        if (r) {
            base += '/<span style="color:green">' + r + '</span>';
        }
        $demo.html(base);
    };

    $dir.on("input", sync_demo);
    $dirRun.on("input", sync_demo);
    sync_demo();
});

$(() => {
    const $mode = $("#mode");
    const toggle_mode = () => {
        const val = $mode.val();
        $("#dir").prop("required", val === "php");
        $(".miz_mode").hide();
        $(`.miz_mode_${val}`).show();
    };
    $mode.on("change", toggle_mode);
    toggle_mode();
});

document.getElementById("general-pane").addEventListener("invalid", () => {
    bootstrap.Tab.getOrCreateInstance(document.getElementById("general-tab")).show();
}, true);
</script>

<?php require SITE_FOOTER; ?>
