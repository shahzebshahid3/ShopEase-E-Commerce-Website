<?php
// ============================================================
// ShopEase AI — Chatbot AJAX API (Claude-powered)
// ============================================================
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/config.php';

header('Content-Type: application/json');

// Read JSON input
$input = file_get_contents('php://input');
$data  = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'response' => "I didn't receive any message. Please try typing something!"]);
    exit;
}

$message   = trim($data['message'] ?? '');
$csrfToken = $data['csrf'] ?? '';

if (!verifyCsrf($csrfToken)) {
    echo json_encode(['success' => false, 'response' => 'Session expired. Please refresh the page.']);
    exit;
}

if (empty($message)) {
    echo json_encode(['success' => false, 'response' => 'Please type a message.']);
    exit;
}

$userId    = $_SESSION['user_id'] ?? null;
$sessionId = session_id();

// ── Build context for the AI ──────────────────────────────────

// 1. User info
$userContext = "The user is a guest (not logged in).";
if ($userId) {
    $stmtU = $pdo->prepare("SELECT name, email, loyalty_points, city FROM users WHERE id = ?");
    $stmtU->execute([$userId]);
    $userRow = $stmtU->fetch();
    if ($userRow) {
        $userContext = "The logged-in user is: Name={$userRow['name']}, Email={$userRow['email']}, City={$userRow['city']}, Loyalty Points={$userRow['loyalty_points']}.";
    }
}

// 2. Latest order for this user
$orderContext = "";
if ($userId) {
    $stmtO = $pdo->prepare("SELECT order_number, status, total, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmtO->execute([$userId]);
    $lastOrder = $stmtO->fetch();
    if ($lastOrder) {
        $orderContext = "Their most recent order: #{$lastOrder['order_number']}, Status={$lastOrder['status']}, Total=Rs.{$lastOrder['total']}, Placed on=" . date('M j Y', strtotime($lastOrder['created_at'])) . ".";
    }
}

// Check if user mentioned an order number in message
$specificOrderContext = "";
if (preg_match('/ord-[\w\d-]+/i', $message, $ordMatch)) {
    $orderNum = strtoupper($ordMatch[0]);
    $stmtSO = $pdo->prepare("SELECT order_number, status, total, estimated_delivery FROM orders WHERE order_number = ? OR tracking_id = ?");
    $stmtSO->execute([$orderNum, $orderNum]);
    $specificOrder = $stmtSO->fetch();
    if ($specificOrder) {
        $specificOrderContext = "Order {$orderNum} found: Status={$specificOrder['status']}, Total=Rs.{$specificOrder['total']}, Estimated Delivery=" . ($specificOrder['estimated_delivery'] ? date('M j Y', strtotime($specificOrder['estimated_delivery'])) : 'TBD') . ".";
    } else {
        $specificOrderContext = "Order number {$orderNum} was not found in the system.";
    }
}

// 3. Featured products (top 5)
$stmtP = $pdo->query("SELECT name, price, sale_price, brand, category_id FROM products WHERE is_active=1 ORDER BY is_featured DESC, rating_avg DESC LIMIT 5");
$topProducts = $stmtP->fetchAll();
$productsContext = "Top products available: ";
foreach ($topProducts as $p) {
    $displayPrice = $p['sale_price'] ? "Rs.{$p['sale_price']} (sale, was Rs.{$p['price']})" : "Rs.{$p['price']}";
    $productsContext .= "{$p['name']} by {$p['brand']} at {$displayPrice}; ";
}

// 4. Categories
$stmtC = $pdo->query("SELECT name FROM categories LIMIT 10");
$cats = $stmtC->fetchAll(PDO::FETCH_COLUMN);
$categoriesContext = "Product categories: " . implode(', ', $cats) . ".";

// 5. Shipping policy
$shippingContext = "Shipping policy: Karachi: 1-2 days Rs.100, Lahore/Islamabad: 2-3 days Rs.250, Other cities: 3-5 days Rs.300. Free shipping on orders over Rs.2000. Return policy: 30-day hassle-free returns, refunds in 3-5 working days.";

// ── System prompt ─────────────────────────────────────────────
$systemPrompt = <<<PROMPT
You are ShopEase AI Assistant, the friendly and helpful chatbot for ShopEase — a Pakistani e-commerce platform.

Your personality: warm, helpful, concise, and knowledgeable. You reply in the same language the user writes in (Urdu or English). Keep responses short and focused — no long essays. Use emojis naturally but sparingly.

STORE CONTEXT:
- Store name: ShopEase
- Currency: Pakistani Rupees (Rs.)
- Support email: shopeasesep@gmail.com
- Support phone: 021-111-746-732
- Address: ShopEase HQ, Clifton, Karachi, Pakistan
- Project developed by: Shahzeb Khan (Lead Developer), Moosa Ali (DB Admin & Backend), Shaheer (UI/UX Designer), Muzzammil (QA & Presentation). Built with PHP, MySQL, HTML/CSS/JS on XAMPP.

CUSTOMER INFO:
$userContext
$orderContext
$specificOrderContext

PRODUCT INFO:
$productsContext
$categoriesContext

POLICIES:
$shippingContext
- Loyalty Club: 50 bonus points on registration. Earn 1 point per Rs.100 spent. Points redeemable as Rs.1 per point discount at checkout (max 50% of order).
- Payment methods accepted: Cash on Delivery (COD), EasyPaisa, JazzCash, Bank Transfer.

RULES:
- If asked about a specific order, use the order info provided above.
- If you don't know something specific (like exact stock), say you'll check and suggest they visit the product page.
- Never make up prices or products not listed.
- If user seems frustrated, be extra empathetic.
- Keep responses under 150 words unless a detailed breakdown is genuinely needed.
- Format using <br> for line breaks (this renders in HTML). Use <strong> for emphasis.
PROMPT;

// ── Call Anthropic API ────────────────────────────────────────
$anthropicApiKey = defined('ANTHROPIC_API_KEY') ? ANTHROPIC_API_KEY : '';

$requestBody = json_encode([
    'model'      => 'claude-sonnet-4-20250514',
    'max_tokens' => 400,
    'system'     => $systemPrompt,
    'messages'   => [
        ['role' => 'user', 'content' => $message]
    ]
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $requestBody,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: ' . $anthropicApiKey,
        'anthropic-version: 2023-06-01'
    ],
    CURLOPT_TIMEOUT        => 20,
]);

$apiResult = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

$response = '';

if ($curlError || !$apiResult) {
    // Fallback to rule-based if API is unavailable
    $response = getRuleBasedResponse($message, $userId, $pdo);
} else {
    $decoded = json_decode($apiResult, true);
    if (isset($decoded['content'][0]['text'])) {
        $response = $decoded['content'][0]['text'];
        // Replace newlines with <br> for HTML rendering
        $response = nl2br(htmlspecialchars_decode($response));
    } else {
        // API error fallback
        $response = getRuleBasedResponse($message, $userId, $pdo);
    }
}

// Log to database
try {
    $stmt = $pdo->prepare("INSERT INTO chatbot_logs (user_id, session_id, message, response) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $sessionId, $message, $response]);
} catch (Exception $e) { /* silent fail */ }

echo json_encode(['success' => true, 'response' => $response]);
exit;

// ── Fallback rule-based engine (used if API is down) ──────────
function getRuleBasedResponse(string $message, ?int $userId, PDO $pdo): string {
    $msgLower = strtolower($message);

    if (preg_match('/\b(hi|hello|hey|greetings|yo|salam|assalam)\b/', $msgLower)) {
        $name = $_SESSION['user_name'] ?? 'there';
        return "Hello <strong>" . ucfirst($name) . "</strong>! 👋 Welcome to ShopEase. How can I help you today?<br><br>You can ask me about:<br>• 📦 Order tracking<br>• 🚚 Shipping & delivery<br>• 💎 Loyalty points<br>• 🛍️ Product recommendations";
    }

    if (preg_match('/\b(track|order|status)\b/', $msgLower)) {
        if ($userId) {
            $stmt = $pdo->prepare("SELECT order_number, status, total FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$userId]);
            $o = $stmt->fetch();
            if ($o) return "Your latest order is <strong>{$o['order_number']}</strong> — currently <strong>" . ucfirst($o['status']) . "</strong> (Rs. " . number_format($o['total']) . "). Visit the <a href='order-tracking.php' style='color:#6C63FF;font-weight:700;'>Order Tracking</a> page for full details.";
        }
        return "Please log in to check your orders, or go to the <a href='order-tracking.php' style='color:#6C63FF;font-weight:700;'>Order Tracking</a> page and enter your order number.";
    }

    if (preg_match('/\b(shipping|delivery|time|days|fee|charges)\b/', $msgLower)) {
        return "🚚 <strong>Shipping Policy:</strong><br>• Karachi: 1-2 Days — Rs. 100<br>• Lahore/Islamabad: 2-3 Days — Rs. 250<br>• Other cities: 3-5 Days — Rs. 300<br>• <strong>Free shipping</strong> on orders above Rs. 2,000!";
    }

    if (preg_match('/\b(return|refund|cancel|exchange)\b/', $msgLower)) {
        return "🔄 <strong>30-Day Return Policy:</strong> Not satisfied? Return within 30 days for a full refund. Refunds are processed in 3-5 working days. Contact us at shopeasesep@gmail.com.";
    }

    if (preg_match('/\b(loyalty|points|rewards|club)\b/', $msgLower)) {
        if ($userId) {
            $pts = (int)$pdo->prepare("SELECT loyalty_points FROM users WHERE id = ?")->execute([$userId]);
            return "💎 You have loyalty points in your account! Earn 1 point per Rs.100 spent. Redeem at checkout (1 point = Rs.1, max 50% discount).";
        }
        return "💎 <strong>Loyalty Club:</strong> Get 50 bonus points on sign-up! Earn 1 point per Rs.100 spent. <a href='register.php' style='color:#6C63FF;font-weight:700;'>Register Now</a>";
    }

    if (preg_match('/\b(contact|support|help|phone|email|address)\b/', $msgLower)) {
        return "📞 <strong>Contact ShopEase:</strong><br>Email: shopeasesep@gmail.com<br>Phone: 021-111-746-732<br>Address: Clifton, Karachi, Pakistan";
    }

    return "I'm here to help! 🤖 You can ask me about orders, shipping, returns, loyalty points, or products. What would you like to know?";
}
