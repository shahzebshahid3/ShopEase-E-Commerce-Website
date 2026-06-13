<?php
// ============================================================
// ShopEase AI — Utility Functions
// ============================================================
require_once __DIR__ . '/db.php';

// ---- Formatting ----
function price(float $amount): string {
    return CURRENCY . ' ' . number_format($amount, 0);
}

function slug(string $text): string {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $text), '-'));
}

function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60)      return 'just now';
    if ($diff < 3600)    return floor($diff/60) . ' min ago';
    if ($diff < 86400)   return floor($diff/3600) . ' hr ago';
    if ($diff < 604800)  return floor($diff/86400) . ' days ago';
    return date('M j, Y', $time);
}

function starRating(float $rating, bool $showNumber = true): string {
    $html = '<span class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($rating))      $html .= '<i class="fas fa-star"></i>';
        elseif ($i - 0.5 <= $rating)  $html .= '<i class="fas fa-star-half-alt"></i>';
        else                            $html .= '<i class="far fa-star"></i>';
    }
    $html .= '</span>';
    if ($showNumber) $html .= ' <span class="rating-num">(' . number_format($rating, 1) . ')</span>';
    return $html;
}

function sanitize(string $str): string {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

function orderStatusBadge(string $status): string {
    $map = [
        'pending'    => 'badge-warning',
        'confirmed'  => 'badge-info',
        'processing' => 'badge-primary',
        'shipped'    => 'badge-purple',
        'delivered'  => 'badge-success',
        'cancelled'  => 'badge-danger',
        'refunded'   => 'badge-secondary',
    ];
    $class = $map[$status] ?? 'badge-secondary';
    return '<span class="badge ' . $class . '">' . ucfirst($status) . '</span>';
}

function truncate(string $text, int $len = 100): string {
    return strlen($text) > $len ? substr($text, 0, $len) . '...' : $text;
}

// ---- Product Helpers ----
function getProductById(int $id): ?array {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.id = ? AND p.is_active = 1
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getProductImages(int $productId): array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, product_id, image_path, sort_order FROM product_images WHERE product_id = ? ORDER BY sort_order");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function getProductSpecs(int $productId): array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, product_id, spec_key, spec_value FROM product_specs WHERE product_id = ?");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function getFeaturedProducts(int $limit = 8): array {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.is_featured = 1 AND p.is_active = 1
        ORDER BY p.created_at DESC LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function getRelatedProducts(int $productId, int $categoryId, int $limit = 4): array {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM products
        WHERE category_id = ? AND id != ? AND is_active = 1
        ORDER BY rating_avg DESC LIMIT ?
    ");
    $stmt->execute([$categoryId, $productId, $limit]);
    return $stmt->fetchAll();
}

function getCategories(): array {
    global $pdo;
    $stmt = $pdo->query("SELECT id, name, slug, icon, image, parent_id FROM categories WHERE parent_id IS NULL ORDER BY name");
    return $stmt->fetchAll();
}

function updateProductRating(int $productId): void {
    global $pdo;
    $stmt = $pdo->prepare("
        UPDATE products SET
            rating_avg   = (SELECT COALESCE(AVG(rating),0) FROM reviews WHERE product_id = ? AND is_approved = 1),
            rating_count = (SELECT COUNT(*) FROM reviews WHERE product_id = ? AND is_approved = 1)
        WHERE id = ?
    ");
    $stmt->execute([$productId, $productId, $productId]);
}

// ---- Cart Helpers ----
function getCartCount(?int $userId): int {
    if (!$userId) return 0;
    global $pdo;
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function getCartItems(int $userId): array {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.thumbnail, p.price, p.sale_price, p.stock, p.slug
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getCartTotal(int $userId): float {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(c.quantity * COALESCE(p.sale_price, p.price)), 0)
        FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?
    ");
    $stmt->execute([$userId]);
    return (float)$stmt->fetchColumn();
}

// ---- Wishlist Helpers ----
function getWishlistCount(?int $userId): int {
    if (!$userId) return 0;
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function isInWishlist(int $userId, int $productId): bool {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    return (bool)$stmt->fetch();
}

// ---- Order Helpers ----
function generateOrderNumber(): string {
    return 'ORD-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
}

function generateTrackingId(): string {
    global $pdo;
    $year = date('Y');
    
    // Select the latest tracking_id for the current year
    $stmt = $pdo->prepare("SELECT tracking_id FROM orders WHERE tracking_id LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute(["TRK-{$year}-%"]);
    $lastTracking = $stmt->fetchColumn();
    
    $nextNum = 1;
    if ($lastTracking) {
        $parts = explode('-', $lastTracking);
        if (count($parts) === 3) {
            $nextNum = (int)$parts[2] + 1;
        }
    }
    return "TRK-{$year}-" . str_pad((string)$nextNum, 6, '0', STR_PAD_LEFT);
}

function addOrderTracking(int $orderId, string $status, string $description, string $location = ''): void {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, description, location) VALUES (?,?,?,?)");
    $stmt->execute([$orderId, $status, $description, $location]);
}

function addAdminNotification(string $type, string $title, string $message, ?array $data = null): void {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO admin_notifications (type, title, message, data) VALUES (?,?,?,?)");
    $stmt->execute([$type, $title, $message, $data ? json_encode($data) : null]);
}

// ---- Coupon Helpers ----
function validateCoupon(string $code, float $subtotal, int $userId): array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, code, type, value, min_order, max_discount, usage_limit, used_count, expires_at FROM coupons WHERE code = ? AND is_active = 1");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();
    if (!$coupon) return ['valid' => false, 'message' => 'Invalid coupon code'];
    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time())
        return ['valid' => false, 'message' => 'Coupon has expired'];
    if ($coupon['usage_limit'] && $coupon['used_count'] >= $coupon['usage_limit'])
        return ['valid' => false, 'message' => 'Coupon usage limit reached'];
    if ($subtotal < $coupon['min_order'])
        return ['valid' => false, 'message' => 'Minimum order of ' . price($coupon['min_order']) . ' required'];
    // Check per-user usage
    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM coupon_usage WHERE coupon_id = ? AND user_id = ?");
    $stmt2->execute([$coupon['id'], $userId]);
    if ($stmt2->fetchColumn() > 0) return ['valid' => false, 'message' => 'You have already used this coupon'];

    $discount = $coupon['type'] === 'percentage'
        ? ($subtotal * $coupon['value'] / 100)
        : $coupon['value'];
    if ($coupon['max_discount']) $discount = min($discount, $coupon['max_discount']);

    return ['valid' => true, 'discount' => round($discount, 2), 'coupon' => $coupon, 'message' => 'Coupon applied!'];
}

// ---- Loyalty Points ----
function addLoyaltyPoints(int $userId, int $points, string $type, string $desc, ?int $orderId = null): void {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO loyalty_transactions (user_id, points, type, description, order_id) VALUES (?,?,?,?,?)");
    $stmt->execute([$userId, $points, $type, $desc, $orderId]);
    $op = in_array($type, ['earn','bonus']) ? '+' : '-';
    $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points {$op} ? WHERE id = ?")->execute([$points, $userId]);
}

// ---- Behavior Tracking ----
function trackBehavior(string $event, ?int $userId, ?int $productId = null, ?string $query = null): void {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO behavior_log (user_id, session_id, event_type, product_id, search_query, ip_address, user_agent)
            VALUES (?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $userId,
            session_id(),
            $event,
            $productId,
            $query,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (Exception $e) { /* silent fail */ }
}

// ---- AI Recommendations ----
function getAIRecommendations(?int $userId, int $limit = 6): array {
    global $pdo;
    if ($userId) {
        // Fetch the last 5 category IDs the user interacted with (view/purchase)
        $catStmt = $pdo->prepare("
            SELECT DISTINCT p2.category_id FROM behavior_log bl
            JOIN products p2 ON bl.product_id = p2.id
            WHERE bl.user_id = ? AND bl.event_type IN ('view','purchase')
            ORDER BY bl.created_at DESC LIMIT 5
        ");
        $catStmt->execute([$userId]);
        $categoryIds = $catStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($categoryIds)) {
            // Build dynamically binding IN placeholders to avoid subquery LIMIT issues in MariaDB
            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $stmt = $pdo->prepare("
                SELECT DISTINCT p.*, c.name AS category_name
                FROM products p
                JOIN categories c ON p.category_id = c.id
                WHERE p.category_id IN ($placeholders)
                AND p.id NOT IN (SELECT product_id FROM behavior_log WHERE user_id = ? AND event_type = 'purchase')
                AND p.is_active = 1
                ORDER BY p.rating_avg DESC, p.views DESC
                LIMIT ?
            ");
            
            $params = array_merge($categoryIds, [$userId, $limit]);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
            if (count($results) >= $limit) return $results;
        }
    }
    // Fallback: top-rated featured
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name
        FROM products p JOIN categories c ON p.category_id = c.id
        WHERE p.is_active = 1
        ORDER BY (p.is_featured * 2 + p.rating_avg) DESC LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// ---- Delivery Estimation ----
function estimateDelivery(string $fromCity, string $toCity): array {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT min_days, max_days, fee FROM delivery_estimates
        WHERE LOWER(from_city) = LOWER(?) AND LOWER(to_city) = LOWER(?)
    ");
    $stmt->execute([$fromCity, $toCity]);
    $est = $stmt->fetch();
    if ($est) {
        $minDate = date('M j', strtotime("+{$est['min_days']} days"));
        $maxDate = date('M j', strtotime("+{$est['max_days']} days"));
        return ['min' => $est['min_days'], 'max' => $est['max_days'],
                'label' => "$minDate – $maxDate", 'fee' => $est['fee']];
    }
    return ['min' => 3, 'max' => 7, 'label' => date('M j', strtotime('+3 days')) . ' – ' . date('M j', strtotime('+7 days')), 'fee' => 300];
}

// ---- QR Code (via Google Charts API) ----
function generateQRUrl(string $data, int $size = 200): string {
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($data);
}

// ---- Fraud Detection ----
function checkFraud(int $userId, float $orderTotal, string $ip): void {
    global $pdo;
    // Rule 1: Very high order amount from new user
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
    $stmt->execute([$userId]);
    $orderCount = (int)$stmt->fetchColumn();
    if ($orderCount === 0 && $orderTotal > 200000) {
        $pdo->prepare("INSERT INTO fraud_flags (user_id, flag_type, severity, details) VALUES (?,?,?,?)")
            ->execute([$userId, 'High value first order', 'high',
                "User's first order worth Rs. " . number_format($orderTotal) . " — manual review recommended"]);
        addAdminNotification('fraud_alert', 'High-Value First Order', "New user placed order worth Rs. " . number_format($orderTotal));
    }
    // Rule 2: Multiple orders in short time
    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmt2->execute([$userId]);
    if ((int)$stmt2->fetchColumn() >= 5) {
        $pdo->prepare("INSERT INTO fraud_flags (user_id, flag_type, severity, details) VALUES (?,?,?,?)")
            ->execute([$userId, 'Rapid order placement', 'medium', '5+ orders within 1 hour from IP: ' . $ip]);
    }
}

// ---- Unread Notification Count ----
function getUnreadNotifCount(): int {
    global $pdo;
    return (int)$pdo->query("SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0")->fetchColumn();
}

// ---- JSON Response Helper ----
function jsonResponse(bool $success, string $message, array $data = []): never {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

// ---- Stock Alerts ----
function checkLowStock(int $productId, int $threshold = 10): void {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $p = $stmt->fetch();
    if ($p && $p['stock'] <= $threshold) {
        addAdminNotification('low_stock', 'Low Stock Alert',
            "{$p['name']} has only {$p['stock']} units remaining", ['product_id' => $productId]);
    }
}

// ---- Admin Notification Icon Mapping ----
function getIconForType(string $type): string {
    $map = [
        'new_order'   => 'fa-shopping-bag',
        'low_stock'   => 'fa-warehouse',
        'new_user'    => 'fa-users',
        'new_review'  => 'fa-star',
        'fraud_alert' => 'fa-shield-halved'
    ];
    return $map[$type] ?? 'fa-bell';
}
