<?php
// ============================================================
// ShopEase AI — Coupon Validation API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['valid' => false, 'message' => 'Please log in to apply coupons.']);
    exit;
}

$userId = $_SESSION['user_id'];

// Read JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['valid' => false, 'message' => 'Invalid request data.']);
    exit;
}

$code      = sanitize($data['code'] ?? '');
$subtotal  = (float)($data['subtotal'] ?? 0);
$csrfToken = $data['csrf'] ?? '';

if (!verifyCsrf($csrfToken)) {
    echo json_encode(['valid' => false, 'message' => 'CSRF validation failed.']);
    exit;
}

if (empty($code)) {
    echo json_encode(['valid' => false, 'message' => 'Coupon code cannot be empty.']);
    exit;
}

$result = validateCoupon($code, $subtotal, $userId);

echo json_encode($result);
exit;
