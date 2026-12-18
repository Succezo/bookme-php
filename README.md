# BookMe PHP

**A self-hosted booking and landing-page platform for PHP and MySQL.**

[Visit Succezo](https://succezo.com/) · [Installation](README_SETUP.md) · [Deployment](DEPLOY.md)

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-compatible-4479A1?logo=mysql&logoColor=white)

## Overview

BookMe brings booking, page building and everyday business tools into one PHP application.

- Booking calendars, staff and meeting scheduling
- Landing pages, forms and chat
- CRM, inventory and commerce
- Optional messaging and payment integrations

## Getting started

Requirements include PHP 8.3 or later, MySQL or MariaDB, and a PHP-enabled web server. Enable the extensions required by your integrations.

1. Deploy the files to a protected web-server directory.
2. Create an empty database and a dedicated database user.
3. Restrict access to your own IP, then open `installer.php` over HTTPS and follow the wizard.
4. Create the administrator account and configure business settings.

Restrict access to installer endpoints after setup. Keep `config/env.php`, `config/db.php` and environment files private.

## Documentation

- [Setup guide](SETUP_GUIDE.md)
- [Shared hosting and server setup](README_SETUP.md)
- [Shop configuration](SHOP_README.md)

## License

The original project states that it is provided as-is for commercial and personal use.

## Verification and current limits

PHP syntax has been checked. A live MySQL installation and end-to-end booking flow still require verification. The Google and Microsoft views currently display connection status, and the roles view lists permissions and members. Public booking requests require a published service ID.
