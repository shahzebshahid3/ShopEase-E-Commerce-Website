<?php
// ============================================================
// ShopEase AI — Delivery Estimation API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$city = sanitize($_GET['city'] ?? '');

if (empty($city)) {
    echo json_encode(['success' => false, 'message' => 'City is required.']);
    exit;
}

// Assuming seller warehouse is in Karachi (standard in Pakistan for e-commerce)
$est = estimateDelivery('Karachi', $city);

echo json_encode([
    'success' => true,
    'fee' => $est['fee'],
    'days' => $est['label']
]);
exit;
