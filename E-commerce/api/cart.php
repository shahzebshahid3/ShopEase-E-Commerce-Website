<?php
// ============================================================
// ShopEase AI — Cart AJAX API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to manage your cart.']);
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

$action    = sanitize($data['action'] ?? '');
$productId = (int)($data['product_id'] ?? 0);
$quantity  = (int)($data['quantity'] ?? 1);
$csrfToken = $data['csrf'] ?? '';

if (!verifyCsrf($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'CSRF validation failed.']);
    exit;
}

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

// Verify product stock & status
$product = getProductById($productId);
if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found or inactive.']);
    exit;
}

switch ($action) {
    case 'add':
        // Check current qty in cart
        $stmt = $pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        $existingQty = (int)$stmt->fetchColumn();
        $newQty = $existingQty + $quantity;

        if ($newQty > $product['stock']) {
            echo json_encode([
                'success' => false,
                'message' => "Only {$product['stock']} units available in stock."
            ]);
            exit;
        }

        // Insert or Update
        $stmt = $pdo->prepare("
            INSERT INTO cart (user_id, product_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = ?
        ");
        $stmt->execute([$userId, $productId, $newQty, $newQty]);
        
        // Track event
        trackBehavior('add_cart', $userId, $productId);
        
        $msg = 'Product added to cart!';
        break;

    case 'update':
        if ($quantity <= 0) {
            // Remove instead
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
            $msg = 'Product removed from cart.';
        } else {
            if ($quantity > $product['stock']) {
                echo json_encode([
                    'success' => false, 
                    'message' => "Only {$product['stock']} units available in stock.",
                    'cart_count' => getCartCount($userId),
                    'subtotal' => getCartTotal($userId),
                    'total' => getCartTotal($userId)
                ]);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$quantity, $userId, $productId]);
            $msg = 'Cart updated.';
        }
        break;

    case 'remove':
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        $msg = 'Product removed from cart.';
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
}

$cartCount = getCartCount($userId);
$subtotal  = getCartTotal($userId);

echo json_encode([
    'success' => true,
    'message' => $msg,
    'cart_count' => $cartCount,
    'subtotal' => $subtotal,
    'total' => $subtotal
]);
exit;
