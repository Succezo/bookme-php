# Changelog

## v1.0.0 — Security Hardening & Deploy Ready

### Added
- Centralized `security_guard.php` with `guard_api()` and `guard_public_booking()`
- All 21 API endpoints now protected with CSRF tokens and rate limiting
- HMAC signature verification for public booking endpoints
- Input sanitization via `clean()` helper (string, int, email, url, phone, slug, hex, date, datetime, time, json)
- Audit logging for all auth failures and CSRF violations
- Apache `.htaccess` with security headers
- Nginx `bookme-nginx.conf` with CORS and security configs
- Docker Compose setup for 1-click deployment
- `.env.example` for environment configuration
- Complete `SETUP.md` with 4 deployment methods
- Public landing page `index.php` with hero, services, booking form, contact form
- Login page `login.php` with rate-limited authentication
- Account lockout after 5 failed attempts
- Installation wizard documentation

### Security
- State-changing API endpoints require valid session + CSRF token OR API key
- Public booking forms rate-limited to 30/min per IP, 200/hour hard limit
- Session cookies: HttpOnly, SameSite=Lax, strict mode enabled
- No API keys or credentials hardcoded in source

### Deployment
- Shared hosting: Upload + run install.php
- VPS/Cloud: Nginx/Apache + MySQL + PHP 8.2
- Docker: `docker compose up -d`
- Local: XAMPP/WAMP/MAMP supported

### Required
- PHP 8.0+
- MySQL 8.0+ / MariaDB 10.5+
- PDO MySQL, cURL, mbstring, GD extensions
