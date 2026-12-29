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
chmod +x /miz/bin/*

echo 'Installing Miz...'

# Công cụ hệ thống
apt-get update --yes
apt-get install --yes --no-upgrade \
    sudo software-properties-common cron logrotate rsyslog dos2unix e2fsprogs whiptail \
    lsb-release ca-certificates openssl curl db-util \
    git tmux fish neovim zoxide ripgrep jq strace direnv zip unzip socat netcat-openbsd \
    python3 python3-dev python3-venv python3-pip python3-full python-is-python3 \
    gcc libaugeas-dev fail2ban libarchive-tools p7zip-full wget shellcheck

pip install ps_mem --break-system-packages

# PHP và các dịch vụ
curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
dpkg -i /tmp/debsuryorg-archive-keyring.deb
echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" > /etc/apt/sources.list.d/php.list

apt-get update --yes
php_packages=$(/miz/bin/miz-php-install "$PHP_DEFAULT")
read -r -a packages <<< "$php_packages"
apt-get install --yes --no-upgrade \
    haproxy apache2 libapache2-mod-xsendfile ssl-cert wrk goaccess \
    "${packages[@]}" mariadb-server vsftpd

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
mkdir -p /miz-data/app /miz-data/domains /var/log/apache2-stats
chmod 750 /miz /miz-data
chown miz-admin:miz-admin /miz /miz-data

chmod 711 /miz-data/app
chown root:root /miz-data/app
install -d -m 700 -o root -g root /miz-data/acme
install -d -m 700 -o haproxy -g haproxy /var/lib/haproxy/cert

mkdir -p /home/www/web
chown www:www /home/www /home/www/web
chmod 711 /home
chmod 750 /home/www

mkdir -p /var/lib/php/sessions
chown root:root /var/lib/php/sessions
chmod 1733 /var/lib/php/sessions

mkdir -p /var/lib/php/opcaches
chown www:www /var/lib/php/opcaches
chmod 700 /var/lib/php/opcaches

# Công cụ và ứng dụng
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

echo 'Miz installed. Run /miz/bin/miz-config to configure it.'
