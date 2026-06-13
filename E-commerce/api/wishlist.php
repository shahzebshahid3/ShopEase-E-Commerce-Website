<?php
// ============================================================
// ShopEase AI — Wishlist AJAX API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to manage your wishlist.']);
    exit;
}

$userId = $_SESSION['user_id'];

// Read JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data.']);
    exit;
}

$productId = (int)($data['product_id'] ?? 0);
$csrfToken = $data['csrf'] ?? '';

if (!verifyCsrf($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'CSRF validation failed.']);
    exit;
}

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

// Check if item is already in wishlist
$stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
$stmt->execute([$userId, $productId]);
$exists = $stmt->fetch();

if ($exists) {
    // Remove
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $action = 'removed';
} else {
    // Add
    $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $stmt->execute([$userId, $productId]);
    $action = 'added';
    
    // Track behavior
    trackBehavior('wishlist', $userId, $productId);
}

$wishlistCount = getWishlistCount($userId);

echo json_encode([
    'success' => true,
    'action' => $action,
    'wishlist_count' => $wishlistCount
]);
exit;
