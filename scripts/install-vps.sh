#!/usr/bin/env bash
# ──────────────────────────────────────────────────────────────────
# Territorial Army Field Guide — fresh-VPS install script.
#
# Target: a brand-new Ubuntu 24.04 VPS.
# Tested on:
#   - Hostinger KVM 1 / 2
#   - Oracle Cloud VM.Standard.E2.1.Micro (Always Free, x86, 1 GB RAM)
#   - Oracle Cloud VM.Standard.A1.Flex    (Always Free, ARM)
#   - Hetzner CX22+ / DigitalOcean / any plain Ubuntu 24.04
#
# Default database: SQLite (zero-config, one file on disk). The
# project runs fine on SQLite at this scale (admin + subscribers +
# orders). Pass DB_DRIVER=mysql to install MySQL instead when the
# box has ≥ 2 GB of RAM.
#
# Runs as root; use `sudo bash ...` if you're not root.
# Safe to re-run — every step is idempotent.
# ──────────────────────────────────────────────────────────────────

set -euo pipefail

# ──────── config ────────
REPO_URL="${REPO_URL:-https://github.com/cyberking-coder/TA_new.git}"
REPO_BRANCH="${REPO_BRANCH:-claude/zealous-fermat-skd1yu}"
APP_DIR="${APP_DIR:-/var/www/ta}"
APP_USER="www-data"
PHP_VERSION="8.3"
NGINX_SERVER_NAMES="${NGINX_SERVER_NAMES:-_}"
DB_DRIVER="${DB_DRIVER:-sqlite}"       # sqlite | mysql
SWAP_SIZE_MB="${SWAP_SIZE_MB:-2048}"   # 0 to skip swap creation

# Secrets (prompt if unset).
APP_KEY="${APP_KEY:-}"
OPS_TOKEN="${OPS_TOKEN:-}"
MYSQL_APP_PASSWORD="${MYSQL_APP_PASSWORD:-}"
MYSQL_ROOT_PASSWORD="${MYSQL_ROOT_PASSWORD:-}"
APP_URL_INPUT="${APP_URL:-}"

# ──────── helpers ────────
say()  { printf "\n\033[1;36m==>\033[0m %s\n" "$*"; }
warn() { printf "\033[1;33m!!\033[0m %s\n" "$*" >&2; }
die()  { printf "\033[1;31m!!\033[0m %s\n" "$*" >&2; exit 1; }
need() { command -v "$1" >/dev/null 2>&1 || die "missing required command: $1"; }

prompt_secret() {
    local var="$1"
    local prompt="$2"
    local existing=""
    eval "existing=\"\${$var:-}\""
    if [ -n "$existing" ]; then return 0; fi
    read -rsp "$prompt: " value
    echo
    [ -z "$value" ] && die "empty value for $var"
    printf -v "$var" "%s" "$value"
}

[ "$(id -u)" -eq 0 ] || die "run as root (sudo bash $0)"
need curl; need awk; need sed

say "Starting Territorial Army install on $(hostname). Branch: $REPO_BRANCH. DB: $DB_DRIVER."

# ──────── prompts ────────
if [ -z "$APP_URL_INPUT" ]; then
    public_ip="$(curl -s ifconfig.me || echo "")"
    read -rp "Domain or IP for APP_URL [http://${public_ip:-your.domain}]: " APP_URL_INPUT
    APP_URL_INPUT="${APP_URL_INPUT:-http://${public_ip}}"
fi

prompt_secret APP_KEY    "Paste APP_KEY (starts with base64:…)"
prompt_secret OPS_TOKEN  "Paste OPS_TOKEN (hex, 32+ chars)"
if [ "$DB_DRIVER" = "mysql" ]; then
    prompt_secret MYSQL_APP_PASSWORD   "Paste MySQL app-user password"
    prompt_secret MYSQL_ROOT_PASSWORD  "Paste MySQL root password"
fi

# ──────── swap file (1 GB RAM boxes OOM during composer install) ────────
if [ "$SWAP_SIZE_MB" -gt 0 ]; then
    if ! swapon --show | grep -q '/swapfile'; then
        say "Creating ${SWAP_SIZE_MB} MB swap file at /swapfile"
        fallocate -l "${SWAP_SIZE_MB}M" /swapfile
        chmod 600 /swapfile
        mkswap /swapfile >/dev/null
        swapon /swapfile
        grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
    fi
fi

# ──────── system packages ────────
export DEBIAN_FRONTEND=noninteractive
say "Updating apt cache"
apt-get update -y >/dev/null

say "Installing software-properties-common & adding ondrej/php PPA (for PHP ${PHP_VERSION})"
apt-get install -y software-properties-common gnupg ca-certificates lsb-release apt-transport-https >/dev/null
if ! apt-cache policy | grep -q ondrej/php; then
    LC_ALL=C.UTF-8 add-apt-repository -y ppa:ondrej/php >/dev/null
    apt-get update -y >/dev/null
fi

BASE_PKGS=(nginx git unzip zip curl ufw certbot python3-certbot-nginx
    php${PHP_VERSION}-fpm php${PHP_VERSION}-cli php${PHP_VERSION}-xml
    php${PHP_VERSION}-mbstring php${PHP_VERSION}-curl php${PHP_VERSION}-zip
    php${PHP_VERSION}-gd php${PHP_VERSION}-intl php${PHP_VERSION}-bcmath
    php${PHP_VERSION}-sqlite3)

if [ "$DB_DRIVER" = "mysql" ]; then
    BASE_PKGS+=(mysql-server php${PHP_VERSION}-mysql)
fi

say "Installing packages: ${BASE_PKGS[*]}"
apt-get install -y "${BASE_PKGS[@]}" >/dev/null

if ! command -v composer >/dev/null 2>&1; then
    say "Installing Composer"
    EXPECTED_SIG=$(curl -sS https://composer.github.io/installer.sig)
    php -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
    ACTUAL_SIG=$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")
    [ "$EXPECTED_SIG" = "$ACTUAL_SIG" ] || die "Composer installer checksum mismatch"
    php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer >/dev/null
    rm -f /tmp/composer-setup.php
fi

# ──────── MySQL (only when DB_DRIVER=mysql) ────────
if [ "$DB_DRIVER" = "mysql" ]; then
    say "Configuring MySQL (root password + app DB)"
    systemctl enable --now mysql >/dev/null

    if ! mysql -uroot -p"${MYSQL_ROOT_PASSWORD}" -e "SELECT 1" >/dev/null 2>&1; then
        mysql --user=root <<SQL
ALTER USER 'root'@'localhost' IDENTIFIED WITH caching_sha2_password BY '${MYSQL_ROOT_PASSWORD}';
FLUSH PRIVILEGES;
SQL
    fi

    mysql -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS ta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'ta'@'localhost' IDENTIFIED WITH caching_sha2_password BY '${MYSQL_APP_PASSWORD}';
ALTER USER 'ta'@'localhost' IDENTIFIED WITH caching_sha2_password BY '${MYSQL_APP_PASSWORD}';
GRANT ALL PRIVILEGES ON ta.* TO 'ta'@'localhost';
FLUSH PRIVILEGES;
SQL
fi

# ──────── clone / update repo ────────
git config --global --add safe.directory "$APP_DIR"
if [ ! -d "${APP_DIR}/.git" ]; then
    say "Cloning ${REPO_URL} (branch ${REPO_BRANCH}) into ${APP_DIR}"
    mkdir -p "$(dirname "$APP_DIR")"
    git clone --branch "$REPO_BRANCH" --single-branch "$REPO_URL" "$APP_DIR"
else
    say "Repo already present — pulling latest ${REPO_BRANCH}"
    git -C "$APP_DIR" fetch origin "$REPO_BRANCH"
    git -C "$APP_DIR" checkout "$REPO_BRANCH"
    git -C "$APP_DIR" reset --hard "origin/${REPO_BRANCH}"
fi

# ──────── composer deps ────────
say "composer install (production)"
cd "$APP_DIR"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress

# ──────── .env ────────
if [ ! -f "${APP_DIR}/.env" ]; then
    say "Writing ${APP_DIR}/.env"
    if [ "$DB_DRIVER" = "sqlite" ]; then
        touch "${APP_DIR}/database/database.sqlite"
        cat > "${APP_DIR}/.env" <<ENV
APP_NAME="Territorial Army Field Guide"
APP_ENV=production
APP_KEY=${APP_KEY}
APP_DEBUG=false
APP_URL=${APP_URL_INPUT}

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=info

DB_CONNECTION=sqlite
DB_DATABASE=${APP_DIR}/database/database.sqlite

SESSION_DRIVER=database
SESSION_LIFETIME=1440

CACHE_STORE=file
QUEUE_CONNECTION=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@territorialarmy.com"
MAIL_FROM_NAME="\${APP_NAME}"
RESEND_KEY=

SMS_PROVIDER=log
FAST2SMS_API_KEY=
FAST2SMS_ROUTE=q
FAST2SMS_SENDER_ID=
FAST2SMS_MESSAGE_ID=
FAST2SMS_WHATSAPP_MESSAGE_ID=

OPS_TOKEN=${OPS_TOKEN}

FILESYSTEM_DISK=local
ENV
    else
        cat > "${APP_DIR}/.env" <<ENV
APP_NAME="Territorial Army Field Guide"
APP_ENV=production
APP_KEY=${APP_KEY}
APP_DEBUG=false
APP_URL=${APP_URL_INPUT}

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ta
DB_USERNAME=ta
DB_PASSWORD=${MYSQL_APP_PASSWORD}

SESSION_DRIVER=database
SESSION_LIFETIME=1440

CACHE_STORE=file
QUEUE_CONNECTION=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@territorialarmy.com"
MAIL_FROM_NAME="\${APP_NAME}"
RESEND_KEY=

SMS_PROVIDER=log
FAST2SMS_API_KEY=
FAST2SMS_ROUTE=q
FAST2SMS_SENDER_ID=
FAST2SMS_MESSAGE_ID=
FAST2SMS_WHATSAPP_MESSAGE_ID=

OPS_TOKEN=${OPS_TOKEN}

FILESYSTEM_DISK=local
ENV
    fi
else
    warn "${APP_DIR}/.env already exists — leaving it in place. Edit it manually if needed."
fi

# ──────── migrations + seeds + caches ────────
say "Running migrations + optimising caches"
# psysh / artisan tinker needs a writable config dir for www-data
mkdir -p /var/www/.config /var/www/.cache
chown -R "${APP_USER}:${APP_USER}" /var/www/.config /var/www/.cache
php artisan migrate --force
# Seed only when the pages table is empty — keeps re-runs idempotent.
page_count="$(php artisan tinker --execute="echo \App\Models\Page::count();" 2>/dev/null | tail -n1 | tr -d '[:space:]')"
if [ "${page_count:-0}" = "0" ]; then
    say "Seeding static content (pages, policies, demo data)"
    php artisan db:seed --force || true
fi
php artisan storage:link || true
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan event:cache

# ──────── file permissions ────────
say "Chowning ${APP_DIR} to ${APP_USER}"
chown -R "${APP_USER}:${APP_USER}" "${APP_DIR}"
find "${APP_DIR}/storage" -type d -exec chmod 775 {} \;
find "${APP_DIR}/bootstrap/cache" -type d -exec chmod 775 {} \;
if [ "$DB_DRIVER" = "sqlite" ]; then
    chmod 664 "${APP_DIR}/database/database.sqlite"
    chmod 775 "${APP_DIR}/database"
fi

# ──────── php-fpm worker tuning for 1 GB boxes ────────
say "Tightening php-fpm worker count for a small VPS"
FPM_POOL=/etc/php/${PHP_VERSION}/fpm/pool.d/www.conf
sed -i 's/^pm = .*/pm = ondemand/' "$FPM_POOL"
sed -i 's/^pm.max_children = .*/pm.max_children = 8/' "$FPM_POOL"
sed -i 's/^;\?pm.process_idle_timeout = .*/pm.process_idle_timeout = 20s/' "$FPM_POOL"
# Raise upload limits — default 2M blocks hero image uploads.
PHP_INI=/etc/php/${PHP_VERSION}/fpm/php.ini
sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 32M/' "$PHP_INI"
sed -i 's/^post_max_size = .*/post_max_size = 32M/' "$PHP_INI"
systemctl restart php${PHP_VERSION}-fpm

# ──────── nginx vhost ────────
say "Writing nginx vhost"
cat > /etc/nginx/sites-available/ta <<NGINX
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name ${NGINX_SERVER_NAMES};
    root ${APP_DIR}/public;
    index index.php index.html;

    client_max_body_size 32M;
    add_header X-Content-Type-Options "nosniff";
    add_header X-Frame-Options "SAMEORIGIN";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    charset utf-8;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php\$ {
        fastcgi_pass unix:/var/run/php/php${PHP_VERSION}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
    }

    location ~ /\.(?!well-known).* { deny all; }

    location ~* \.(css|js|svg|woff2|woff|ttf|otf|webp|png|jpg|jpeg|gif|ico)\$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        access_log off;
    }
}
NGINX

ln -sf /etc/nginx/sites-available/ta /etc/nginx/sites-enabled/ta
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

# ──────── UFW firewall ────────
say "Configuring UFW firewall (SSH, HTTP, HTTPS)"
if command -v ufw >/dev/null 2>&1; then
    ufw allow OpenSSH >/dev/null
    ufw allow 80/tcp >/dev/null
    ufw allow 443/tcp >/dev/null
    yes | ufw enable >/dev/null || true
fi

# ──────── Oracle/AWS internal iptables fix ────────
# Oracle Ubuntu AMIs ship with a generic REJECT rule on INPUT that drops
# anything not explicitly ACCEPT-ed by an earlier rule — including 80/443.
# Local traffic (127.0.0.1) isn't affected so nginx looks fine from curl,
# but the public IP times out. Strip every REJECT in INPUT then persist.
if iptables -S INPUT 2>/dev/null | grep -q '^-A INPUT.*-j REJECT'; then
    say "Removing default REJECT rules in INPUT chain (Oracle AMI quirk)"
    while iptables -S INPUT 2>/dev/null | grep -q '^-A INPUT.*-j REJECT'; do
        rule_num=$(iptables -L INPUT -n --line-numbers 2>/dev/null | awk '$2=="REJECT"{print $1; exit}')
        [ -z "$rule_num" ] && break
        iptables -D INPUT "$rule_num" || break
    done
    if ! command -v netfilter-persistent >/dev/null 2>&1; then
        apt-get install -y iptables-persistent >/dev/null 2>&1 || true
    fi
    netfilter-persistent save 2>/dev/null || true
fi

# ──────── systemd queue worker ────────
say "Installing systemd service: ta-queue"
cat > /etc/systemd/system/ta-queue.service <<UNIT
[Unit]
Description=Territorial Army queue worker
After=network.target

[Service]
Type=simple
User=${APP_USER}
Group=${APP_USER}
Restart=always
RestartSec=5
WorkingDirectory=${APP_DIR}
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --timeout=90

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable --now ta-queue.service >/dev/null

# ──────── cron for scheduler ────────
say "Installing scheduler cron"
cron_line="* * * * * cd ${APP_DIR} && php artisan schedule:run >> /dev/null 2>&1"
( crontab -u ${APP_USER} -l 2>/dev/null | grep -v "artisan schedule:run" ; echo "$cron_line" ) | crontab -u ${APP_USER} -

# ──────── summary ────────
public_ip="$(curl -s ifconfig.me || echo "?")"
cat <<DONE

────────────────────────────────────────────────────────────────
 ✓ Install complete.

 Site           : http://${public_ip}/
 Admin login    : http://${public_ip}/admin/login
 Database       : ${DB_DRIVER}
 .env           : ${APP_DIR}/.env   (edit to add Resend, Fast2SMS, etc.)
 nginx vhost    : /etc/nginx/sites-available/ta
 queue worker   : systemctl status ta-queue
 scheduler cron : crontab -u ${APP_USER} -l

 Next steps:
   1. Point DNS (A record) for your domain → ${public_ip}
      (on Cloudflare: set Proxy status = DNS only for the first run)
   2. Create the admin user by hitting the ops endpoint:
        curl "http://${public_ip}/ops/seed-admin?token=${OPS_TOKEN}&email=you@yourdomain&password=YourAdminPwd"
   3. Once DNS has propagated, enable HTTPS with Let's Encrypt:
        certbot --nginx -d yourdomain.com -d www.yourdomain.com --redirect --agree-tos -m you@yourdomain
   4. Blank OPS_TOKEN in .env to disable the ops endpoints:
        sed -i 's/^OPS_TOKEN=.*/OPS_TOKEN=/' ${APP_DIR}/.env && php ${APP_DIR}/artisan config:cache

────────────────────────────────────────────────────────────────
DONE
