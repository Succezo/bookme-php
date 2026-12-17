#!/bin/bash
# BookMe - One-Click Installer
set -e

echo "=== BookMe Installation ==="
read -p "Domain/hostname: " DOMAIN
read -p "DB Name [bookme]: " DB_NAME
DB_NAME=${DB_NAME:-bookme}
read -p "DB User [root]: " DB_USER
DB_USER=${DB_USER:-root}
read -s -p "DB Pass: " DB_PASS; echo
read -p "Admin Email: " ADMIN_EMAIL
read -p "Admin Name: " ADMIN_NAME
read -s -p "Admin Password (12+ chars): " ADMIN_PASS; echo

# Create DB
mysql -u "$DB_USER" -p"$DB_PASS" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Install
php install.php

echo "=== Done ==="
echo "Delete install.php when done!"
