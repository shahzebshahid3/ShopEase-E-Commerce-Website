<?php
// ============================================================
// ShopEase AI — AI Recommendations API
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? null;
$limit  = isset($_GET['limit']) ? (int)$_GET['limit'] : 6;
if ($limit < 1) $limit = 6;

$products = getAIRecommendations($userId, $limit);

echo json_encode([
    'success' => true,
    'products' => $products
]);
exit;
