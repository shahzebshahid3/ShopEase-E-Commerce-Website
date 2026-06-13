<?php
// ============================================================
// ShopEase AI — Customer Behavior Tracking API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Read JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No tracking data received.']);
    exit;
}

$event     = sanitize($data['event'] ?? '');
$productId = isset($data['product_id']) ? (int)$data['product_id'] : null;
$query     = isset($data['query']) ? sanitize($data['query']) : null;
$userId    = $_SESSION['user_id'] ?? null;

if (empty($event)) {
    echo json_encode(['success' => false, 'message' => 'Event type is required.']);
    exit;
}

// Log behavior event
trackBehavior($event, $userId, $productId, $query);

echo json_encode(['success' => true]);
exit;
