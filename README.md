# BookMe — All-in-One Booking & Landing Page Platform

Complete PHP booking system with drag-and-drop landing page builder, chat wizard, WhatsApp integration, meeting scheduler, admin panel, e-commerce, and zero-config deployment.

## What You Get

| Module | Description |
|--------|-------------|
| **Booking Engine** | Calendar-based booking with services, staff, time slots, recurring bookings |
| **Landing Page Builder** | 22+ drag-and-drop blocks, publishable pages, custom CSS, themes |
| **Chat Wizard** | Live chat widget, visitor sessions, automation rules, admin inbox |
| **WhatsApp Integration** | API-driven chat triggers, auto-replies, booking flows via WhatsApp |
| **Meeting Scheduler** | Video meeting links, calendar sync, notifications, share links |
| **Admin Panel** | Full dashboard with 25+ management views |
| **E-Commerce** | Products, cart, checkout, orders, shop settings |
| **CRM & Finance** | Invoicing, customers, deals, payments, shipments |
| **Team & HR** | Staff management, schedules, roles, permissions |
| **Marketing** | Campaigns, email templates, automation, lead capture |
| **Integrations** | Google, Microsoft, webhooks, payment gateways |
| **Form Builder** | Custom forms, submissions, field validation |
| **Inventory** | Stock tracking, SKU management, low-stock alerts |
| **Reports** | Bookings analytics, revenue, customer insights |

## System Requirements

- PHP 8.0 or higher
- MySQL 5.7+ / MariaDB 10.3+
- Apache or Nginx with mod_rewrite
- cURL extension (WhatsApp API)
- OpenSSL extension
- Minimum 256MB RAM
- 50MB disk space

## Installation — 3 Steps

### Step 1: Upload Files
Upload all files to your web server's public directory (htdocs, public_html, www, or /var/www/html).

### Step 2: Run Installer
Visit `http://yourdomain.com/installer.php` in your browser.

Enter your database credentials:
- Database Host: `localhost`
- Database Name: Your MySQL database name
- Database User: MySQL username
- Database Password: MySQL password

### Step 3: Create Admin Account
After database setup, create your admin email and password (min 8 characters).

**Delete `installer.php` after installation for security.**

## Configuration

### Essential Settings
Go to **Admin → Settings** to configure:
- **Site Name** — Your business name
- **Theme Color** — Primary brand color
- **Currency** — Default currency symbol
- **Timezone** — Your local timezone
- **SMTP** — Email sending credentials

### WhatsApp Setup
Go to **Admin → WhatsApp**:
1. Enter your WhatsApp Business API number
2. Configure webhook URL
3. Set auto-reply templates
4. Enable booking triggers

### Meeting Integration
Go to **Admin → Meetings**:
1. Connect Google Calendar or Outlook
2. Set available hours
3. Configure notification templates
4. Set meeting duration defaults

## Deployment

### Shared Hosting (cPanel, Plesk)
1. Upload via FTP or File Manager
2. Create MySQL database in cPanel
3. Run installer.php
4. Done. No server configuration needed.

### Cloud VPS (AWS, DigitalOcean, Linode)
```bash
# On Ubuntu/Debian
sudo apt install nginx mysql-server php8.1 php8.1-mysql php8.1-curl php8.1-xml php8.1-mbstring

# Clone or upload files to /var/www/html/bookme
# Set permissions
sudo chown -R www-data:www-data /var/www/html/bookme
sudo chmod -R 755 /var/www/html/bookme
sudo chmod 644 /var/www/html/bookme/.installed

# Run installer at http://your-ip/bookme/installer.php
```

### Docker
```dockerfile
FROM php:8.1-apache
RUN docker-php-ext-install pdo_mysql curl mbstring
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/
EXPOSE 80
```

### Environment Variables (Optional)
```env
DB_HOST=localhost
DB_NAME=bookme
DB_USER=root
DB_PASS=password
SITE_URL=https://yourdomain.com
```

## Landing Page Builder

### 22+ Block Types
- Hero, Heading, Text, Buttons, CTAs
- Features, Services, Pricing, FAQ
- Testimonials, Team, Counters
- Image Gallery, Video, Map
- Booking Form, Contact Form, Chat Wizard
- WhatsApp Float, Spacer, Divider, Custom HTML, Footer

### Publishing
1. Design your page in the visual builder
2. Preview instantly
3. Publish with one click
4. Share URL: `http://yourdomain.com/p/your-page-slug`
5. SEO fields auto-generated

### Embedding
```html
<!-- Embed landing page in any site -->
<iframe src="http://yourdomain.com/p/your-page-slug" width="100%" height="800px"></iframe>
```

## Chat Wizard

### Frontend (Visitor Widget)
```html
<script src="http://yourdomain.com/chat/widget.js" data-admin="YOUR_ADMIN_ID"></script>
```

### Features
- Real-time visitor chat
- Auto-greeting messages
- Keyword-triggered responses
- Email notifications on new messages
- Chat history per visitor

## WhatsApp Integration

### Setup
1. Get WhatsApp Business API credentials
2. Enter phone number in settings
3. Configure webhook endpoint
4. Set message templates

### Triggers
- New booking → WhatsApp confirmation
- Appointment reminder → 1hr before
- Follow-up → After service
- Support → Chat escalation

## Meeting Scheduler

### Features
- Book time slots with Google/Outlook sync
- Email + WhatsApp meeting link
- 15min/30min/60min presets
- Custom meeting durations
- Buffer time between meetings
- Prior notifications (configurable)

### Notifications
- Instant confirmation (email + WhatsApp)
- 1 hour reminder (email + WhatsApp)
- 24 hour reminder (email + WhatsApp)
- Reschedule/cancel alerts

## Admin Panel

### 25+ Views
- Dashboard, Bookings, Calendar, POS
- Customers, Inventory, Billing
- Finance, Marketing, Team
- Meetings, Payments, Shipments
- Landing Builder, Form Builder
- Chat Wizard, WhatsApp
- Settings, Integrations, Resources, Tools

### Customization
- Brand colors, logo, site name
- Custom email templates
- Notification templates
- Payment gateway config
- Working hours per staff member
- Service categories, durations, pricing
- Invoice templates
- Report dashboards

## Security

- CSRF protection on all forms
- Session security with regeneration
- Input sanitization (SQL injection safe)
- XSS prevention
- IDOR protection on bookings
- Password hashing (bcrypt)
- .htaccess file included
- installer.php auto-delete reminder

## Troubleshooting

### 500 Error
Check PHP error log. Common causes:
- PHP version below 8.0
- Missing MySQL extension
- Wrong file permissions

### Database Connection Failed
Verify database credentials in config/db.php

### Installer Wont Run
Check file permissions: config/ directory must be writable

### Landing Pages Not Loading
Verify .htaccess exists and mod_rewrite is enabled

## File Structure

```
bookme-php/
  admin.php          — Admin panel entry
  login.php          — Authentication
  installer.php      — Setup wizard
  public_landing.php — Public landing pages
  chat.php           — Chat widget endpoint
  form.php           — Public form handler
  config/
    config.php       — App config
    db.php           — Database credentials
  includes/
    functions.php    — Core functions
    landing.php      — Landing page renderer
    security.php     — Auth & security
  api/v2/
    api.php          — REST API (all endpoints)
    handlers/        — Feature handlers
  views/             — Admin view templates
  templates/
    layout.php       — Admin layout shell
  assets/
    css/, js/, img/  — Frontend assets
  install/
    schema.sql       — Database schema (41 tables)
```

## Support

For issues or feature requests, check the code documentation in each file header.

## License

This software is provided as-is for commercial and personal use.
