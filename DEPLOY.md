# BookMe Deployment Checklist

## Pre-Deployment

- [ ] PHP 8.0+ installed (`php -v`)
- [ ] MySQL 5.7+ running
- [ ] Apache/Nginx configured with mod_rewrite
- [ ] cURL extension enabled (`php -m | grep curl`)
- [ ] 50MB+ disk space available
- [ ] SSL certificate ready (for WhatsApp, email)

## Installation Steps

### 1. Upload Files
Upload entire `bookme-php/` folder to your server's web root.

### 2. Set Permissions
```bash
chmod 755 /path/to/bookme-php/
chmod 644 /path/to/bookme-php/installer.php
chmod 644 /path/to/bookme-php/.htaccess  # if exists
```

### 3. Run Installer
Visit: `http://yourdomain.com/installer.php`

Fill in:
- Database name
- MySQL username & password
- Admin email
- Admin password (8+ chars)

### 4. Secure Installation
```bash
# DELETE the installer
rm installer.php
```

### 5. Initial Configuration
Login to admin panel and set:
- Site name
- Theme color
- Timezone
- Currency
- SMTP settings (for emails)
- WhatsApp phone number
- Working hours

## Post-Installation

### Add Services
Admin → Settings → Services
- Service name
- Duration (min)
- Price
- Color (for calendar)

### Add Staff
Admin → Team → Members
- Name, email, role
- Schedule (availability)
- Color (for calendar)

### Create Landing Page
Admin → Landing Builder
- Drag blocks to canvas
- Customize content
- Publish page
- Share URL: /p/your-slug

### Enable Chat Wizard
The chat widget auto-generates. Place on landing pages:
```html
<!-- Auto-loads from landing page blocks -->
```

### WhatsApp Integration
Admin → WhatsApp
- Phone number (E.164 format: 1234567890)
- API credentials
- Webhook URL
- Test connection

### Meeting Setup
Admin → Meetings
- Connect calendar (Google/Outlook)
- Set availability
- Notification templates
- Test booking flow

## Server-Specific Guides

### cPanel / Shared Hosting
1. Upload via File Manager or FTP
2. Create database via MySQL Databases
3. Run installer
4. Done. No terminal needed.

### Ubuntu / VPS
```bash
# Install dependencies
sudo apt update
sudo apt install nginx mysql-server php8.1 php8.1-fpm php8.1-mysql php8.1-curl php8.1-xml php8.1-mbstring php8.1-gd php8.1-zip

# Configure Nginx
sudo nano /etc/nginx/sites-available/bookme
```

### Docker
```bash
docker run -d \
  --name bookme \
  -p 80:80 \
  -e DB_HOST=host.docker.internal \
  -e DB_NAME=bookme \
  -e DB_USER=root \
  -e DB_PASS=password \
  -v ./bookme:/var/www/html \
  php:8.1-apache
```

### Laravel Forge / Server Pilot
1. Create new site
2. Upload files
3. Create database
4. Run installer
5. Configure SSL

## Verification

After setup, verify these work:
- [ ] Admin login works
- [ ] Dashboard loads
- [ ] Create a test service
- [ ] Create a test booking
- [ ] Calendar shows booking
- [ ] Landing page builder opens
- [ ] Publish a landing page
- [ ] Visit /p/your-page publicly
- [ ] Chat wizard loads on landing page
- [ ] WhatsApp button shows
- [ ] Settings save correctly
- [ ] Email notifications send

## Backup

### Database Backup
```bash
mysqldump -u root -p bookme_db > backup.sql
```

### File Backup
```bash
tar -czf bookme-backup.tar.gz /path/to/bookme-php/
```

## Updates

Update by replacing these core files:
- admin.php
- config/config.php
- includes/*.php
- api/v2/api.php

Database schema updates are automatic (CREATE TABLE IF NOT EXISTS).
