# BookMe - Setup Guide

## Quick Setup (5 minutes)

### Option A: Shared Hosting (No SSH needed)
1. Upload all files via FTP to your public_html folder
2. Create a MySQL database in cPanel
3. Visit `https://yourdomain.com/install.php`
4. Follow the installer wizard
5. Done! Delete install.php after setup

### Option B: VPS / Cloud (Ubuntu/Debian)
```bash
# 1. Install dependencies
sudo apt update
sudo apt install nginx mysql-server php8.2 php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-curl php8.2-gd php8.2-xml -y

# 2. Clone/unzip to /var/www/bookme
cd /var/www && sudo mkdir bookme && sudo chown $USER:$USER bookme
# Upload or git clone your files here

# 3. Set permissions
sudo chmod -R 755 /var/www/bookme
sudo chown -R www-data:www-data /var/www/bookme

# 4. Import database
mysql -u root -p
CREATE DATABASE bookme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit
mysql -u root -p bookme < install/schema.sql

# 5. Configure
cd /var/www/bookme
cp .env.example .env
# Edit .env with your database details

# 6. Run installer
# Visit http://your-server-ip/install.php

# 7. Setup Nginx (copy bookme-nginx.conf to /etc/nginx/sites-available/bookme)
sudo ln -s /etc/nginx/sites-available/bookme /etc/nginx/sites-enabled/
sudo systemctl restart nginx
```

### Option C: Docker (Easiest)
```bash
cd /path/to/bookme
cp .env.example .env
# Edit .env with your details
docker compose up -d
# Visit http://localhost:8080/install.php
```

### Option D: Local (XAMPP / WAMP / MAMP)
1. Extract to htdocs/bookme
2. Create database in phpMyAdmin
3. Visit http://localhost/bookme/install.php
4. Follow the wizard

## Post-Setup
1. Login to admin panel at `/admin.php`
2. Customize your landing page in Pages > Edit
3. Add your services and staff
4. Set working hours in Staff > Schedules
5. Connect WhatsApp in Settings
6. Configure email notifications
7. Share your page URL with customers

## Security Checklist
- [ ] Delete install.php and install/ folder after setup
- [ ] Change default admin password
- [ ] Enable HTTPS (SSL certificate)
- [ ] Set strong DB password
- [ ] Keep .env file outside web root (or restrict access)
- [ ] Regular backups of database

## WhatsApp Setup
1. Go to Meta for Developers → Create WhatsApp Business App
2. Get your Phone Number ID and Access Token
3. Add webhook URL: `https://yourdomain.com/api/whatsapp.php`
4. Enter credentials in admin Settings > WhatsApp

## Troubleshooting
- PHP 8.0+ required
- PDO MySQL extension must be enabled
- Write permissions on config/, uploads/, cache/, logs/
- Check logs/ folder for errors
