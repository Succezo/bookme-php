<?php
// BookMe Environment Configuration
// Copy to config/env.php and fill in your values
// This file is gitignored — never commit secrets

return [
    'APP_NAME' => 'BookMe',
    'APP_ENV' => 'production', // production, staging, development
    'APP_DEBUG' => false,
    'APP_URL' => 'https://yourdomain.com',

    // Database
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'bookme',
    'DB_USER' => 'bookme_user',
    'DB_PASS' => 'CHANGE_ME',
    'DB_PORT' => 3306,

    // Redis (optional)
    'REDIS_HOST' => '127.0.0.1',
    'REDIS_PORT' => 6379,

    // Email (SMTP)
    'SMTP_HOST' => 'smtp.gmail.com',
    'SMTP_PORT' => 587,
    'SMTP_USER' => 'your@gmail.com',
    'SMTP_PASS' => 'CHANGE_ME',
    'SMTP_FROM' => 'noreply@yourdomain.com',
    'SMTP_FROM_NAME' => 'BookMe',

    // WhatsApp Business API
    'WA_TOKEN' => '',
    'WA_PHONE_ID' => '',
    'WA_WEBHOOK_TOKEN' => '', // Your secret token for webhook verification

    // Google Meet API
    'GOOGLE_CLIENT_ID' => '',
    'GOOGLE_CLIENT_SECRET' => '',
    'GOOGLE_REDIRECT_URI' => '',

    // Zoom
    'ZOOM_CLIENT_ID' => '',
    'ZOOM_CLIENT_SECRET' => '',
    'ZOOM_ACCOUNT_ID' => '',
];
