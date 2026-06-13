<?php
// ============================================================
// ShopEase AI — Review Submission API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to submit a review.']);
    exit;
}

// Read JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data.']);
    exit;
}

$productId = (int)($data['product_id'] ?? 0);
$rating    = (int)($data['rating'] ?? 0);
$title     = sanitize($data['title'] ?? '');
$body      = sanitize($data['body'] ?? '');
$csrfToken = $data['csrf'] ?? '';
$userId    = $_SESSION['user_id'];

if (!verifyCsrf($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'CSRF validation failed.']);
    exit;
}

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5.']);
    exit;
}

if (empty($body)) {
    echo json_encode(['success' => false, 'message' => 'Review content cannot be empty.']);
    exit;
}

// Check if product exists
$product = getProductById($productId);
if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found.']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, title, body, is_approved) VALUES (?, ?, ?, ?, ?, 1)");
if ($stmt->execute([$productId, $userId, $rating, $title, $body])) {
    // Update product ratings
    updateProductRating($productId);
    
    // Add admin notification
    addAdminNotification('new_review', 'New Review Submitted', "User {$_SESSION['user_name']} left a {$rating}-star review for {$product['name']}.");
    
    echo json_encode(['success' => true, 'message' => 'Thank you! Your review has been submitted.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit review.']);
}
exit;
