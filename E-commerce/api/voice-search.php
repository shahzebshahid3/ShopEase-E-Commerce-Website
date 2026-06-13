<?php
// ============================================================
// ShopEase AI — Voice Search NLP Parser API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$q = sanitize($_GET['q'] ?? '');

if (empty($q)) {
    echo json_encode(['success' => false, 'message' => 'No voice query provided.']);
    exit;
}

// Track behavior
trackBehavior('search', $_SESSION['user_id'] ?? null, null, "[Voice] " . $q);

// Simple NLP parsing (synonyms map)
$nlpQuery = strtolower($q);
$synonyms = [
    'phone' => 'smartphone',
    'cellphone' => 'smartphone',
    'macbook' => 'apple',
    'laptop' => 'dell',
    'sneaker' => 'shoes',
    'runner' => 'running',
    'skincare' => 'la mer',
    'drone' => 'dji',
    'camera' => 'gopro'
];

foreach ($synonyms as $key => $val) {
    if (str_contains($nlpQuery, $key)) {
        $nlpQuery .= " " . $val;
    }
}

// Query products matching NLP expanded search terms
$searchWildcard = "%" . $nlpQuery . "%";
$stmt = $pdo->prepare("
    SELECT id, name, price, sale_price, thumbnail 
    FROM products 
    WHERE (name LIKE ? OR tags LIKE ? OR brand LIKE ?) AND is_active = 1 
    ORDER BY rating_avg DESC 
    LIMIT 5
");
$stmt->execute([$searchWildcard, $searchWildcard, $searchWildcard]);
$products = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'query' => $q,
    'parsed_query' => $nlpQuery,
    'products' => $products
]);
exit;
