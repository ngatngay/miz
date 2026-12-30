#!/usr/bin/env bash
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Please run as root."
    exit 1
fi

if [ "$(. /etc/os-release && echo "$ID-$VERSION_ID")" != "ubuntu-26.04" ]; then
    echo "Require Ubuntu 26.04 LTS" >&2
    exit 1
fi

source /miz/miz.sh

echo 'installing miz...'

# APT lần 1 - Gói hệ thống và công cụ nền tảng
apt-get update --yes
apt-get install --yes --no-upgrade \
    sudo software-properties-common cron logrotate rsyslog dos2unix e2fsprogs whiptail \
    lsb-release ca-certificates openssl curl \
    git tmux fish neovim zoxide ripgrep jq strace direnv zip unzip socat netcat-openbsd \
    python3 python3-dev python3-venv python3-pip python3-full python-is-python3 \
    gcc libaugeas-dev \
    libarchive-tools p7zip-full wget shellcheck

# Môi trường dòng lệnh
chmod +x /miz/bin/*

cp -r /miz/template/fish/* /etc/fish/
chsh -s /usr/bin/fish root

update-alternatives --install /usr/bin/vi vi /usr/bin/nvim 60
update-alternatives --set vi /usr/bin/nvim

# Thiết lập PPA và kho APT
curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
dpkg -i /tmp/debsuryorg-archive-keyring.deb
echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" > /etc/apt/sources.list.d/php.list

# APT lần 2 - Ứng dụng và dịch vụ
apt-get update --yes
apt-get install --yes --no-upgrade \
    apache2 libapache2-mod-xsendfile ssl-cert \
    $(/miz/bin/miz-php-install "$PHP_DEFAULT") \
    mariadb-server \
    haproxy \
    vsftpd \
    db-util \
    fail2ban \
    wrk goaccess

# PHP mặc định
bash /miz/bin/miz-php-set-default-version "$PHP_DEFAULT"

# User
if id www &>/dev/null; then
    usermod -s /usr/bin/fish www
else
    useradd -m -s /usr/bin/fish www
fi

if id miz-admin &>/dev/null; then
    usermod -s /usr/sbin/nologin miz-admin
else
    useradd -M -s /usr/sbin/nologin miz-admin
fi

usermod -aG www,miz-admin www-data

# Thư mục và phân quyền
chmod 750 /miz
chown miz-admin:miz-admin /miz

mkdir -p /miz-data
chmod 750 /miz-data
chown miz-admin:miz-admin /miz-data

mkdir -p /miz-data/app
chmod 711 /miz-data/app
chown root:root /miz-data/app

mkdir -p /miz-data/domains

mkdir -p /miz-data/acme
chmod 700 /miz-data/acme
chown root:root /miz-data/acme

mkdir -p /var/log/apache2-stats

mkdir -p /var/lib/haproxy/cert
chmod 700 /var/lib/haproxy/cert
chown haproxy:haproxy /var/lib/haproxy/cert

mkdir -p /home/www
chown www:www /home/www
chmod 711 /home
chmod 750 /home/www

mkdir -p /home/www/web
chown www:www /home/www/web

mkdir -p /var/lib/php/sessions
chown root:root /var/lib/php/sessions
chmod 1733 /var/lib/php/sessions

mkdir -p /var/lib/php/opcaches
chown www:www /var/lib/php/opcaches
chmod 700 /var/lib/php/opcaches

# Công cụ và ứng dụng
pip install ps_mem --break-system-packages

for tool in composer phpstan php-cs-fixer wp; do
    if [ ! -x "/usr/local/bin/$tool" ]; then
        /miz/bin/miz-download-bin "$tool" "https://static.nightmare.top/app/$tool/$tool"
    fi
done

if [ ! -s /miz-data/app/file-manager/index.php ]; then
    /miz/bin/miz-download-file /miz-data/app/file-manager-php.zip https://static.nightmare.top/app/file-manager-php/release.zip
    unzip -oq /miz-data/app/file-manager-php.zip -d /miz-data/app/file-manager
fi

if [ ! -s /miz-data/app/phpmyadmin/index.php ]; then
    /miz/bin/miz-download-file /miz-data/app/phpmyadmin.zip https://files.phpmyadmin.net/snapshots/phpMyAdmin-5.2+snapshot-english.zip
    rm -rf /miz-data/app/phpMyAdmin-* /miz-data/app/phpmyadmin
    unzip -oq /miz-data/app/phpmyadmin.zip -d /miz-data/app
    mv /miz-data/app/phpMyAdmin-* /miz-data/app/phpmyadmin
fi

chown -R www:www /miz-data/app/*

echo 'miz installed.'
echo
echo 'run it to init:'
echo '/miz/bin/miz-init'
