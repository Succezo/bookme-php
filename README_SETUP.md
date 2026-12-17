# BookMe PHP — Full Setup Guide

## 🚀 One-Command Setup (No Coder Needed)

### Option A: Shared/Hosting (cPanel, Plesk, etc.)

1. Upload the entire `bookme-php/` folder to your `public_html/` or `www/` directory
2. Create MySQL database via cPanel
3. Open `https://yourdomain.com/admin.php` — first user = admin
4. Configure in Settings:
   - SMTP (for emails)
   - WhatsApp (Twilio or Meta)
   - SMS (MSG91, TextLocal, Twilio)
   - Payments (Razorpay/PhonePe/Paytm/UPI)
   - Shipments (Delhivery/Shiprocket/BlueDart/India Post)

### Option B: VPS / Cloud (Ubuntu/CentOS)

```bash
# 1. Install LAMP/LEMP
sudo apt update && sudo apt install nginx php php-fpm php-mysql php-curl php-json php-mbstring mariadb-server

# 2. Upload files
sudo cp -r bookme-php/* /var/www/html/
sudo chown -R www-data:www-data /var/www/html/
sudo chmod -R 755 /var/www/html/
sudo chmod 600 /var/www/html/config/config.php

# 3. Create DB
sudo mysql -u root -p
CREATE DATABASE bookme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bookme'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL ON bookme.* TO 'bookme'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# 4. Import schema
mysql -u root -p bookme < config/schema.sql

# 5. Create config.php
sudo nano /var/www/html/config/config.php
# Paste your DB credentials

# 6. Open browser
# https://yourdomain.com/admin.php
```

### Option C: Docker (Any server)

```bash
# docker-compose.yml provided — run:
docker-compose up -d
```

## 🔧 Settings Configuration (Admin Panel)

### 1. SMTP Email
**Settings → Email**
- SMTP Host: smtp.gmail.com
- SMTP Port: 587
- SMTP User: your-email@gmail.com
- SMTP Pass: app-password
- From Name: Your Business

### 2. WhatsApp Integration
**Admin → WhatsApp**
- **Free method:** Use WhatsApp Business API via Meta Developers
- **Paid/Easy:** Use Twilio WhatsApp sandbox
- **No-code:** Use Meta WhatsApp Cloud API (free tier available)

### 3. SMS Notifications
**Settings → SMS**
- Provider: MSG91 / TextLocal / Twilio / Vonage
- API Key & Secret from provider
- Sender ID: 6-char approved ID (e.g., TXTMSG)

### 4. Payments (Indian Gateways)

**Razorpay:**
1. Sign up at razorpay.com → Dashboard → Settings → API Keys
2. Copy Key ID & Key Secret
3. Set webhook URL: https://yourdomain.com/api/payments/webhook/razorpay.php
4. Add Webhook Secret

**PhonePe:**
1. Sign up at phonepe.com/developer
2. Get Client ID, Client Version, Client Secret
3. Configure in Payment Settings

**Paytm:**
1. Sign up at business.paytm.com
2. Get Merchant ID, Merchant Key, Website name
3. Configure in Payment Settings

**UPI (QR/Deep Link):**
1. Just add your UPI ID (e.g., business@ybl)
2. Works with Google Pay, PhonePe, Paytm, BHIM

### 5. Shipments (Indian Couriers)

**Delhivery:**
1. Sign up at delhivery.com → Developer API
2. Get API Key
3. Configure in Shipments → Courier Settings

**Shiprocket:**
1. Sign up at shiprocket.in
2. Get Email & Password for API

**Blue Dart:**
1. Contact Blue Dart for API credentials
2. Configure API Key, License Key, Login ID

**India Post:**
1. Visit indiapost.gov.in → Tracking API
2. Add API Key (or use without for basic tracking)

## 📱 Features Overview

| Feature | Description |
|---------|-------------|
| **Landing Pages** | Drag-and-drop builder, 50+ templates |
| **Forms** | Contact, inquiry, booking, feedback forms |
| **Chat Wizard** | Live chat, AI bot, auto-responses |
| **WhatsApp** | Broadcast, templates, automated responses |
| **Meetings** | Calendly-style scheduling, Zoom/Meet links |
| **Billing** | GST invoices, auto-numbering, PDF |
| **Payments** | Razorpay, PhonePe, Paytm, UPI QR |
| **Shipments** | Delhivery, Shiprocket, BlueDart, India Post |
| **SMS** | MSG91, TextLocal, Twilio, Vonage |
| **POS** | Barcode scanner, offline mode, print |
| **Inventory** | Stock tracking, alerts, reorder |
| **CRM** | Customer profiles, history, notes |
| **Reports** | Revenue, bookings, inventory analytics |

## 🔒 Security
- CSRF protection on all forms
- SQL injection prevention (prepared statements)
- XSS protection (output escaping)
- Password hashing (bcrypt)
- Session security
- Rate limiting ready

## 🌐 Deployment

**Shared Hosting:** Just upload files and run the installer
**VPS:** Full LAMP/LEMP stack, 1GB RAM minimum
**Cloud:** AWS, GCP, Azure — works on any Linux instance
**Docker:** Run anywhere with Docker installed

## 📞 Support
- Check `/views/settings.php` for SMTP/WhatsApp/SMS/Payment/Shipment configs
- All settings stored in `settings` table
- Admin panel fully customizable (colors, logo, fonts)

## 🛠 Troubleshooting

| Issue | Solution |
|-------|----------|
| 500 Error | Check PHP version (8.0+) and file permissions |
| DB Error | Verify config.php credentials |
| Email not sending | Check SMTP settings, enable "less secure apps" for Gmail |
| WhatsApp not working | Verify Twilio/Meta API credentials |
| Payment not capturing | Check webhook URL is accessible from internet |
| Tracking not updating | Verify courier API key and environment (sandbox/production) |
| SMS not sending | Check provider credentials and sender ID approval |
| Scheduling conflicts | Check timezone settings in admin panel |
