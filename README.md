# miz

manager easy

## Requirement

- Ubuntu 26.04 LTS
- `root` user

## Install

```bash
cd /
git clone --depth 1 https://github.com/ngatngay/miz.git
git config --global --add safe.directory /miz
cd /miz
bash install.sh
/miz/bin/miz-init
```

The first initialization generates and displays the admin password if no password is set.

To choose a password manually, run `/miz/bin/miz-passwd` before `/miz/bin/miz-init`.
