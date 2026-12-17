# BookMe Landing Page Platform — Complete Setup Guide

## 🚀 No-Code Installation (5 Minutes)

### Step 1: Upload to Your Server
Upload the entire `bookme-php/` folder to your web server using FTP, cPanel File Manager, or any upload tool.

Place it in the root of your domain or a subdomain:
- Main: `yourdomain.com/` → Upload to `public_html/`
- Subdomain: `pages.yourdomain.com/` → Upload to `pages/public_html/`

### Step 2: Create MySQL Database
1. Log in to your hosting control panel (cPanel, Plesk, DirectAdmin, etc.)
2. Go to **MySQL Databases** or **Database Management**
3. Create a new database (e.g., `bookme_db`)
4. Create a MySQL user with a strong password
5. Grant ALL privileges on the database to the user

### Step 3: Run Installation
Visit in your browser: **https://yourdomain.com/install**

The installer will:
1. Create all required database tables
2. Set up admin account (first account = Super Admin)
3. Configure default settings

### Step 4: Login and Build!
- Go to: **https://yourdomain.com/admin** or **https://yourdomain.com/login**
- Login with your admin credentials
- Create your first page from the Pages section
- Customize every element, colors, fonts, layouts

---

## 📋 System Requirements

| Requirement | Minimum | Recommended |
|-------------|---------|-------------|
| PHP | 8.0+ | 8.2+ |
| MySQL/MariaDB | 5.7+ / 10.3+ | 8.0+ |
| Web Server | Any (Apache/Nginx/Lighttpd) | Apache with mod_rewrite |
| Extensions | PDO, mbstring, fileinfo | + gd, curl |
| PHP Memory | 128MB | 256MB+ |
| Upload Max | 10MB | 50MB+ |

## 🛠️ Supported Hosting

- Shared Hosting (cPanel, Plesk, DirectAdmin, Plesk)
- Cloud (AWS, GCP, Azure, DigitalOcean, Vultr, Linode)
- VPS (Ubuntu, Debian, CentOS, AlmaLinux)
- Local (XAMPP, WAMP, MAMP, Docker)

## 🏗️ Architecture Overview

```
bookme-php/
├── .htaccess              # URL rewriting & security
├── config/
│   ├── config.php         # App configuration
│   ├── database.php       # PDO database class
│   └── init.php           # Init constants
├── includes/
│   ├── functions.php      # Helper functions
│   ├── middleware.php     # Auth middleware
│   └── mailer.php         # Email sending
├── api/
│   ├── index.php          # REST API gateway
│   ├── pages.php          # Pages CRUD
│   ├── services.php       # Services CRUD
│   ├── bookings.php       # Bookings CRUD
│   ├── staff.php          # Staff & schedules
│   ├── contacts.php       # CRM contacts
│   ├── all-api.php        # All other endpoints
│   ├── auth.php           # Authentication
│   └── upload.php         # File uploads
├── admin/
│   ├── admin.php          # Admin panel shell
│   ├── login.php          # Login page
│   ├── manage.php         # Public booking management
│   ├── reset.php          # Password reset
│   └── pages/             # Admin modules
│       ├── dashboard.php
│       ├── settings.php
│       ├── pages-edit.php
│       ├── bookings.php
│       ├── services.php
│       ├── contacts.php
│       ├── staff.php
│       ├── campaigns.php
│       ├── email-marketing.php
│       ├── automation.php
│       ├── notifications.php
│       ├── webhooks.php
│       ├── team.php
│       ├── invoices.php
│       ├── products.php
│       ├── media.php
│       └── integrations.php
├── public/
│   ├── page.php           # Public page renderer
│   └── assets/            # Public assets
├── install/
│   └── index.php          # Installation script
└── uploads/               # Uploaded files
```

## ⚙️ Configuration

### config/config.php — Key Settings

```php
// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'bookme_db');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');

// App
define('SITE_URL', 'https://yourdomain.com');
define('APP_NAME', 'BookMe');
define('TIMEZONE', 'UTC');

// Email (SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your@gmail.com');
define('SMTP_PASS', 'your-app-password');

// WhatsApp (optional)
define('WHATSAPP_API_TOKEN', 'your_token'); // twilio/custom api

// File uploads
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB

// JWT
define('JWT_SECRET', 'random-secret-key-here');
```

### config/database.php — Installer & Database

The installer (`install/index.php`) automatically creates these tables:

```
admins (users)
pages (landing pages)
services (booking services)
staff (team members)
staff_schedules (availability)
time_slots (available slots)
bookings (appointments)
contacts (CRM)
crm_deals (pipeline)
notifications (bell alerts)
campaigns (drip/broadcast)
media (file library)
webhooks (integrations)
workflows (automation)
invoices (billing)
products (e-commerce)
orders (purchases)
forms (form builder)
surveys (survey builder)
integration_configs (api keys)
activity_logs (audit trail)
settings (key-value store)
chat_messages (chat data)
email_templates (template library)
automation_logs (workflow logs)
```

## 🎨 Customization Guide

### 1. Customize Landing Page Elements

Edit any page from Admin → Pages → Edit. Each page has:

**Visual Elements (all editable):**
- Headers: Title, subtitle, badge text, background image/gradient/video
- Hero section: CTA button text, link, style, icon
- Services: Name, description, icon/image, color, duration, price
- About: Image, title, description
- Team members: Photo, name, role, bio
- Testimonials: Text, author name, photo, rating stars
- Pricing: Plan name, features list, price, CTA, popular badge
- FAQ: Question, answer, icon
- Contact form: Fields, button text, success message
- Footer: Links, social icons, copyright text
- CTA sections anywhere

**Theme Settings:**
- Primary color, font family
- Custom CSS for any styling
- Background image/gradient
- Dark/light mode toggle

### 2. Branding & White-label

Admin → Settings → General:
- Site name, logo upload
- Custom CSS (override anything)
- Custom header/footer HTML (scripts, tracking)
- Favicon

### 3. Colors & Typography

Every element has a color picker. Choose from:
- Solid colors
- Gradients
- Brand color presets

### 4. Booking Form Customization

Per service you can configure:
- Required fields
- Time slot duration
- Buffer time between bookings
- Max attendees per slot
- Staff selection (mandatory/optional)
- Advance booking limits
- Cancellation policy text

## 📱 Features Explained

### 🗓️ Booking & Calendar System

- **Smart time slot generation** based on staff schedules
- **Buffer time** between appointments
- **Maximum attendees** per time slot
- **Automatic conflict prevention** — double-booking is impossible
- **Reminder notifications** via Email + WhatsApp
- **Rescheduling** by customers via magic link
- **Cancellation** by both parties
- **Google Calendar sync** (via integration)
- **Zoom auto-creation** for virtual meetings

**Booking Flow:**
1. Visitor selects service → Staff → Date → Time
2. Available slots are generated dynamically
3. Visitor fills name/email/phone
4. Confirmation page with calendar event (.ics download)
5. Email + WhatsApp confirmation sent
6. Reminder 24h before appointment
7. Magic link emailed for manage/reschedule/cancel

### 💬 Chat Wizard

- Floating chat button (position: left/right)
- Customizable title and welcome message
- Stores messages per page/session
- Real-time feel (no WebSocket needed)
- Admin can view all conversations
- Can trigger automations from chat messages

### 📲 WhatsApp Integration

- Floating WhatsApp button on all pages
- Pre-filled message with service info
- Direct link to WhatsApp app/web
- Admin receives new booking notifications on WhatsApp
- Template messages for confirmations
- Uses standard WhatsApp API URL format:
  `https://wa.me/1234567890?text=Hello!`

### 📊 Email Marketing & Drip Campaigns

- **Broadcast** — Send to all contacts
- **Drip sequence** — Time-delayed emails (Day 0, 3, 7, 14, 30)
- **Triggered** — Event-based (booking, form submit)
- **A/B testing** — Test subject lines
- **Templates** — Welcome, confirm, follow-up
- **Analytics** — Open rate, click rate, unsubscribe

### 🤖 Automation Workflows

Create rules like:
- "When booking created → Send confirmation email + WhatsApp"
- "When form submitted → Add to CRM + Send welcome series"
- "When payment received → Create invoice + Notify admin"

### 💼 CRM & Sales Pipeline

- Contact management with lead scoring
- Pipeline: Qualification → Proposal → Negotiation → Won/Lost
- Activity history per contact
- Revenue tracking
- Deal value forecasting

### 💰 Invoicing & E-commerce

- Professional invoices with auto-calculated tax
- Product catalog
- Order management
- Payment integration (Stripe, PayPal)
- Invoice status tracking

### 🔌 18+ Integrations

WhatsApp, Google Calendar, Zoom, Stripe, PayPal, Google Sheets, Mailchimp, SendGrid, Zapier, Slack, Twilio, Notion, Airtable, HubSpot, Trello, Calendly, Shopify, WooCommerce

## 🔐 Security Features

- JWT authentication
- CSRF protection
- SQL injection prevention (PDO prepared statements)
- XSS protection
- File upload validation
- Password hashing (bcrypt)
- Rate limiting API
- Security headers in .htaccess
- Admin IP restriction (optional)

## 🔄 Backup & Updates

Admin → Backups:
- One-click database export (SQL)
- Full site backup (files + database)
- Scheduled automatic backups
- Restore from backup

Admin → Maintenance:
- Enable/disable maintenance mode
- Version checking
- Cache clearing

## 🌐 Deployment Guides

### cPanel / Shared Hosting
1. Upload files to `public_html/`
2. Create MySQL database via cPanel
3. Visit `yourdomain.com/install`
4. Done!

### VPS (Ubuntu/Debian)
```bash
# Install LAMP
sudo apt install apache2 php php-mysql php-mbstring php-curl php-gd php-zip mariadb-server

# Create DB
sudo mysql -e "CREATE DATABASE bookme_db; CREATE USER 'bookme'@'localhost' IDENTIFIED BY 'password'; GRANT ALL ON bookme_db.* TO 'bookme'@'localhost'; FLUSH PRIVILEGES;"

# Upload files to /var/www/html/bookme/
# Visit: https://yourdomain.com/install
```

### Docker
```bash
# docker-compose.yml (create this)
version: '3.8'
services:
  db:
    image: mysql:8
    environment:
      MYSQL_DATABASE: bookme_db
      MYSQL_USER: bookme
      MYSQL_PASSWORD: password
      MYSQL_ROOT_PASSWORD: rootpass
    volumes:
      - db_data:/var/lib/mysql
  app:
    image: php:8.2-apache
    ports:
      - "80:80"
    volumes:
      - ./bookme-php:/var/www/html
    depends_on:
      - db

volumes:
  db_data:
```

### Nginx Configuration
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/html/bookme-php;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## 📞 WhatsApp API Setup

**Option 1: Direct WhatsApp Link (No API needed)**
Just add your phone number in settings. Widget generates a direct WhatsApp link.

**Option 2: Twilio WhatsApp API**
1. Sign up at twilio.com
2. Get WhatsApp sandbox credentials
3. Add to config:
```php
define('TWILIO_SID', 'your_sid');
define('TWILIO_TOKEN', 'your_token');
define('TWILIO_WHATSAPP', 'whatsapp:+14155238886');
```

**Option 3: Custom WhatsApp Business API**
Add your API endpoint and token in settings.

## 🗓️ Calendar Integration

**Google Calendar:**
1. Go to Google Cloud Console
2. Create project → Enable Calendar API
3. Create OAuth credentials
4. Add Client ID & Secret to settings
5. One-click "Connect Calendar" in admin

**Auto-Zoom Links:**
1. Add Zoom API key & secret in settings
2. Staff availability = Zoom meeting creation
3. Meeting link sent in confirmation email

## 🔑 API Access

All admin functionality is available via REST API:

```
Authentication: Bearer JWT token in header
Base URL: https://yourdomain.com/api/

Endpoints:
GET    /api/pages              - List pages
POST   /api/pages              - Create page
PUT    /api/pages/:id          - Update page
DELETE /api/pages/:id          - Delete page

GET    /api/services           - List services
POST   /api/services           - Create service
PUT    /api/services/:id       - Update service
DELETE /api/services/:id       - Delete service

GET    /api/bookings           - List bookings
POST   /api/bookings           - Create booking
PUT    /api/bookings/:id       - Update booking
DELETE /api/bookings/:id       - Delete booking

GET    /api/contacts           - List contacts
POST   /api/contacts           - Add contact
PUT    /api/contacts/:id       - Update contact
DELETE /api/contacts/:id       - Remove contact

GET    /api/contacts/stats     - CRM stats
GET    /api/contacts/pipeline  - Deal pipeline

POST   /api/campaigns          - Create campaign
GET    /api/campaigns          - List campaigns

POST   /api/workflows          - Create workflow
GET    /api/workflows          - List workflows

POST   /api/invoices           - Create invoice
GET    /api/invoices           - List invoices

POST   /api/webhooks           - Create webhook
GET    /api/webhooks           - List webhooks

GET    /api/media              - List media
POST   /api/media              - Upload file

GET    /api/settings           - Get settings
PUT    /api/settings           - Save settings
```

## 🆘 Troubleshooting

**500 Error on /install:**
- Check PHP version (need 8.0+)
- Check file permissions (755 for folders, 644 for files)

**Database connection failed:**
- Verify DB_HOST is 'localhost' (most shared hosting)
- Check DB credentials
- Ensure database exists

**Email not sending:**
- Configure SMTP settings in config.php
- For Gmail: use App Password (not regular password)
- Check spam folder

**WhatsApp not working:**
- Phone number must include country code, no + or spaces
- Format: 1234567890 (not +1 234-567-8900)

**Page not found (404):**
- Ensure mod_rewrite is enabled (Apache)
- Check .htaccess file exists
- On Nginx, configure try_files

**Images not uploading:**
- Check upload_max_filesize in php.ini (min 10M)
- Ensure uploads/ directory is writable (chmod 755)
- Check disk quota on hosting

## 📞 Support

For issues, check the comprehensive documentation built into each admin page tooltips, or reach out for support.

---

**BookMe** — The complete landing page & booking platform. Built with ❤️ for everyone from solo creators to enterprise teams.
