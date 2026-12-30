# miz

manager easy

## Requirement

- Ubuntu 26.04 LTS
- `root` user

## Install

### 1. update system

```bash
apt update
apt upgrade
apt install git ca-certificates whiptail curl
```

`reboot` if needed

### 2. install

```bash
cd /
git clone --depth 1 https://github.com/ngatngay/miz.git
git config --global --add safe.directory /miz
cd /miz
bash install.sh
/miz/bin/miz-init
```
