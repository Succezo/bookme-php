<?php
require_once __DIR__ . "/_init.php";
$pdo = Database::getConnection();
$currentView = 'pos'; $pageTitle = 'POS';
$csrfToken = csrf_token();
include __DIR__ . '/../templates/layout.php';
?>
<div class="bg-white rounded-xl border p-5">
  <h3 class="font-semibold mb-3"><i class="fas fa-cash-register mr-2 text-brand-600"></i>Point of Sale</h3>
  <p class="text-gray-500 text-sm mb-4">Access the full POS system for checkout and order processing.</p>
  <a href="/pos/index.php" class="inline-flex items-center gap-2 bg-brand-600 text-white px-5 py-2.5 rounded-lg font-medium hover:bg-brand-700">
    <i class="fas fa-external-link-alt"></i> Open POS Terminal →
  </a>
</div>
