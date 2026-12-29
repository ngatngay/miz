# MIZ

manager easy

## Requirements

- Ubuntu 26.04 LTS
- `root` user

## Install

Install the packages, tools and applications first.

```bash
cd /
git clone --depth 1 https://github.com/ngatngay/miz.git
git config --global --add safe.directory /miz
cd /miz
bash install.sh
```

## Configure

To set the admin password yourself, run `/miz/bin/miz-passwd` after installation and before configuration.

```bash
/miz/bin/miz-config
```

If no password is set, `miz-config` generates one and displays it only after configuration succeeds.

Run `/miz/bin/miz-config` again to reapply the system configuration. If new packages are required, run `bash /miz/install.sh` first.

**Reconfiguring replaces PHP-FPM pools, Apache virtual hosts and the HAProxy configuration.** If you already host domains, open **settings** in the panel afterwards and save the current value of `http_keepalive` to regenerate their configuration from SQLite.
