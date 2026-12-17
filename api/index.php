<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';

header('Content-Type: application/json');
$endpoints = [
    'auth' => 'Authentication (login, register, logout)',
    'pages' => 'Page CRUD (create, read, update, delete)',
    'services' => 'Service management',
    'staff' => 'Staff management',
    'bookings' => 'Booking CRUD + status updates',
    'availability' => 'Get available time slots',
    'contacts' => 'Contact form submissions',
    'chat' => 'Live chat wizard',
    'notifications' => 'User notifications',
    'media' => 'Media uploads',
    'automations' => 'Automation rules',
    'webhooks' => 'Outgoing webhooks',
    'public' => 'Public endpoint',
];
json_response(['app' => APP_NAME, 'version' => APP_VERSION, 'endpoints' => $endpoints]);
