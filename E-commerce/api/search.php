<?php
// ============================================================
// ShopEase AI — Live Search API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$q = sanitize($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode(['success' => true, 'products' => []]);
    exit;
}

// Track behavior
trackBehavior('search', $_SESSION['user_id'] ?? null, null, $q);

// Search query
$query = "%" . $q . "%";
$stmt = $pdo->prepare("
    SELECT id, name, thumbnail, price, sale_price 
    FROM products 
    WHERE (name LIKE ? OR tags LIKE ? OR brand LIKE ?) AND is_active = 1 
    ORDER BY rating_avg DESC, views DESC
    LIMIT 6
");
$stmt->execute([$query, $query, $query]);
$products = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'products' => $products
]);
exit;
