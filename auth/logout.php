<?php
require_once __DIR__ . '/../config/config.php';
session_start();
if (isset($_SESSION['user_id'])) { audit_log($_SESSION['user_id'], 'logout'); }
session_destroy();
header('Location: /admin');
exit;
