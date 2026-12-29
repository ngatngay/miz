# MIZ

manager easy

## Requirement

- ubuntu 26.04 lts
- `root` user

## Install

```bash
cd /
git clone --depth 1 https://github.com/ngatngay/miz.git
git config --global --add safe.directory /miz
cd /miz
bash install.sh
/miz/bin/miz-install
```

The installer generates and displays the admin password on the first successful installation that creates a password.
To choose a password manually, run `/miz/bin/miz-passwd` before `/miz/bin/miz-install`.
