<?php
// ============================================================
// ShopEase — Admin Logout Handler
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

logoutAdmin();

header('Location: ' . SITE_URL . '/admin/login.php');
exit;
