#!/usr/bin/env bash
# BookMe — One-Click Deployment Script
# Supports: Shared hosting (cPanel), VPS, Cloud (AWS/GCP/Azure), Docker
# Usage: bash deploy.sh [platform]
set -euo pipefail

PLATFORM="${1:-auto}"
APP_NAME="bookme-php"
APP_DIR="/var/www/bookme-php"
DB_NAME="${DB_NAME:-bookme}"
DB_USER="${DB_USER:-bookme_user}"
DB_PASS="${DB_PASS:-$(openssl rand -base64 16)}"

log() { echo -e "\033[1;32m[+]\033[0m $1"; }
warn() { echo -e "\033[1;33m[!]\033[0m $1"; }
err() { echo -e "\033[1;31m[x]\033[0m $1"; exit 1; }

detect_platform() {
    if [[ -f /etc/debian_version ]] || [[ -f /etc/redhat-release ]]; then
        echo "vps"
    elif [[ -n "${CPANEL:-}" ]] || [[ -f /usr/local/cpanel/cpanel ]]; then
        echo "shared"
    elif [[ -f /.dockerenv ]]; then
        echo "cloud"
    else
        echo "vps"
    fi
}

install_deps_vps() {
    log "Installing dependencies (VPS/Cloud)..."
    if command -v apt-get &>/dev/null; then
        sudo apt-get update -qq
        sudo apt-get install -y -qq nginx php8.1-fpm php8.1-mysql php8.1-mbstring php8.1-curl php8.1-xml php8.1-gd php8.1-zip php8.1-bcmath php8.1-intl mysql-server redis-server unzip certbot python3-certbot-nginx fail2ban ufw
        sudo systemctl enable --now mysql nginx php8.1-fpm redis-server fail2ban
    elif command -v yum &>/dev/null; then
        sudo yum install -y nginx php php-mysqlnd php-mbstring php-curl php-xml php-gd php-zip php-bcmath php-intl redis mysql-server certbot fail2ban
        sudo systemctl enable --now mysqld nginx php-fpm redis fail2ban
    else
        warn "Unknown package manager."
    fi
}

setup_database() {
    log "Setting up database..."
    if command -v mysql &>/dev/null; then
        sudo mysql -e "CREATE DATABASE IF NOT EXISTS \\\`${DB_NAME}\\\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
        sudo mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
        sudo mysql -e "GRANT ALL PRIVILEGES ON \\\`${DB_NAME}\\\`.* TO '${DB_USER}'@'localhost'; FLUSH PRIVILEGES;"
        log "DB: ${DB_NAME} | User: ${DB_USER}"
    else
        warn "MySQL not found."
    fi
}

deploy_files() {
    log "Deploying application files..."
    if [[ "$PLATFORM" == "shared" ]]; then
        log "Shared hosting: copy files to public_html/"
        return
    fi
    sudo mkdir -p "$APP_DIR"
    sudo rsync -av --exclude='.git' --exclude='cache' --exclude='logs' --exclude='bookme_install.php' --exclude='install.php' --exclude='installer.php' "$(pwd)/" "$APP_DIR/"
    sudo chown -R www-data:www-data "$APP_DIR"
    sudo chmod -R 755 "$APP_DIR"
}

configure_nginx() {
    if [[ "$PLATFORM" == "shared" ]]; then return; fi
    log "Configuring Nginx..."
    DOMAIN="${DOMAIN:-_}"
    sudo tee /etc/nginx/sites-available/bookme.conf > /dev/null << 'NGEOF'
server {
    listen 80;
    server_name _;
    root /var/www/bookme-php;
    index index.php;
    client_max_body_size 20M;
    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options SAMEORIGIN always;
    add_header X-XSS-Protection "1; mode=block" always;
    location / { try_files $uri $uri/ /index.php?$args; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
    location ~* ^/(config|\.env|composer) { deny all; }
    location ~* /(cache|logs|backups|vendor)/ { deny all; }
    location ~* ^/(bookme_install|install|installer)\.php$ { return 404; }
    location ~* ^/uploads/.*\.php$ { deny all; }
}
NGEOF
    sudo ln -sf /etc/nginx/sites-available/bookme.conf /etc/nginx/sites-enabled/
    sudo rm -f /etc/nginx/sites-enabled/default 2>/dev/null || true
    sudo nginx -t && sudo systemctl reload nginx
}

setup_cron() {
    log "Setting up cron..."
    CRON="*/5 * * * * cd ${APP_DIR} && /usr/bin/php cron.php > /dev/null 2>&1"
    if [[ "$PLATFORM" == "shared" ]]; then
        echo "Add cron in cPanel: */5 * * * * cd /home/you/public_html && /usr/local/bin/php cron.php"
    else
        (crontab -l 2>/dev/null | grep -v "cron.php"; echo "$CRON") | crontab -
        log "Cron: every 5 min"
    fi
}

configure_firewall() {
    [[ "$PLATFORM" == "shared" ]] && return
    sudo ufw allow 22/tcp 2>/dev/null || true
    sudo ufw allow 80/tcp 2>/dev/null || true
    sudo ufw allow 443/tcp 2>/dev/null || true
    sudo ufw --force enable 2>/dev/null || true
}

print_summary() {
    echo ""
    echo "========================================"
    echo "  BookMe Deployment Complete!"
    echo "========================================"
    echo ""
    echo "  DB: ${DB_NAME} / ${DB_USER} / ${DB_PASS}"
    echo "  App: ${APP_DIR}"
    echo ""
    echo "  Next: visit /bookme_install.php"
    echo "  Then: DELETE installer files!"
    echo ""
}

main() {
    [[ "$PLATFORM" == "auto" ]] && PLATFORM=$(detect_platform)
    log "Platform: $PLATFORM"

    case "$PLATFORM" in
        shared|cpanel) install_deps_shared ;;
        vps|cloud) install_deps_vps; setup_database; deploy_files; configure_nginx; setup_cron; configure_firewall ;;
        *) err "Unknown platform: $PLATFORM" ;;
    esac
    print_summary
}
main
