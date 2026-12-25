# Miz

## Install

Run as root on a fresh Ubuntu 26.04 LTS server. Miz uses PHP 8.3 by default.
The installer creates four empty tables in `/miz-data/data.db` using PDO SQLite.
It leaves existing JSON files untouched and never imports them.

```bash
cd /
git clone --depth 1 https://github.com/ngatngay/miz.git
git config --global --add safe.directory /miz
cd /miz
bash install.sh
/miz/bin/miz-admin-pwd
/miz/bin/miz-install
```
