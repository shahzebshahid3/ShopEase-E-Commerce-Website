<?php
// ============================================================
// ShopEase  — Order Tracking & Timeline
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Guest tracking is allowed if they have the exact order number, 
// but we check permission if they are logged in.
$orderNumber = sanitize($_GET['order'] ?? '');
$order = null;
$trackingHistory = [];
$error = '';

if (!empty($orderNumber)) {
    $stmt = $pdo->prepare("SELECT id, user_id, order_number, status, subtotal, discount, delivery_fee, total, payment_method, shipping_name, shipping_phone, shipping_city, shipping_address, estimated_delivery FROM orders WHERE order_number = ? OR tracking_id = ?");
    $stmt->execute([$orderNumber, $orderNumber]);
    $order = $stmt->fetch();

    if ($order) {
        // Security: If logged in, must belong to them (unless Admin)
        if (isLoggedIn()) {
            if ($order['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
                $order = null;
                $error = 'Access denied. You do not have permission to view this order.';
            }
        }
        
        if ($order) {
            // Fetch tracking checkpoints
            $stmtTrack = $pdo->prepare("SELECT status, description, location, created_at FROM tracking WHERE order_id = ? ORDER BY created_at DESC");
            $stmtTrack->execute([$order['id']]);
            $trackingHistory = $stmtTrack->fetchAll();
            
            if (empty($trackingHistory)) {
                // Fallback to legacy order_tracking
                $stmtTrackLegacy = $pdo->prepare("SELECT status, description, location, created_at FROM order_tracking WHERE order_id = ? ORDER BY created_at DESC");
                $stmtTrackLegacy->execute([$order['id']]);
                $trackingHistory = $stmtTrackLegacy->fetchAll();
            }
        }
    } else {
        $error = 'No order found with number or tracking ID: ' . htmlspecialchars($orderNumber);
    }
}

$pageTitle = 'Track Order – ShopEase';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 2rem; margin-bottom: 30px; text-align: center;">
        <i class="fas fa-route" style="color: var(--primary); margin-right: 8px;"></i> Order Tracking
    </h2>

    <!-- SEARCH ORDER BOX -->
    <div class="glass-card" style="max-width: 500px; margin: 0 auto 40px; padding: 24px; border: 1px solid var(--border); text-align: center;">
        <h4 style="font-family: var(--font-heading); font-weight: 700; font-size: 0.95rem; margin-bottom: 12px; color: var(--text-primary);">Enter Order Number to Track</h4>
        <form action="order-tracking.php" method="GET" style="display: flex; gap: 10px;">
            <input type="text" name="order" required value="<?= htmlspecialchars($orderNumber) ?>" placeholder="e.g. ORD-2024-5F2A8E"
                   style="flex-grow: 1; padding: 10px 14px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; text-transform: uppercase;">
            <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 700;">Track Now</button>
        </form>
    </div>

    <?php if (!empty($error)): ?>
        <div class="badge badge-danger" style="display: block; max-width: 600px; margin: 0 auto 30px; padding: 12px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5;">
            <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($order): ?>
        <div style="display: grid; grid-template-columns: 1fr 340px; gap: 40px; align-items: start; max-width: 1000px; margin: 0 auto;">
            
            <!-- LEFT: TIMELINE & STATUS -->
            <div class="glass-card" style="padding: 30px; border: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); padding-bottom: 16px; margin-bottom: 24px;">
                    <div>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Tracking Order ID</span>
                        <div style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; color: var(--text-primary);"><?= $order['order_number'] ?></div>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block; text-align: right;">Current Status</span>
                        <?= orderStatusBadge($order['status']) ?>
                    </div>
                </div>

                <div class="timeline" style="position: relative; padding-left: 30px; display: grid; gap: 30px; border-left: 2px solid var(--border);">
                    <?php if (empty($trackingHistory)): ?>
                        <p style="color: var(--text-secondary); font-size: 0.85rem;">No tracking updates available yet.</p>
                    <?php else: ?>
                        <?php foreach ($trackingHistory as $index => $track): ?>
                            <div style="position: relative;">
                                <!-- Timeline bullet -->
                                <div style="position: absolute; left: -39px; top: 0; width: 16px; height: 16px; border-radius: 50%; background: <?= ($index === 0) ? 'var(--primary)' : 'var(--bg-secondary)' ?>; border: 3px solid <?= ($index === 0) ? 'rgba(108,99,255,0.3)' : 'var(--border)' ?>; z-index: 1;"></div>
                                
                                <div style="display: flex; justify-content: space-between; align-items: start;">
                                    <div>
                                        <h4 style="font-size: 0.95rem; font-weight: 700; margin: 0; color: <?= ($index === 0) ? 'var(--text-primary)' : 'var(--text-secondary)' ?>;">
                                            <?= htmlspecialchars($track['status']) ?>
                                        </h4>
                                        <p style="font-size: 0.8rem; color: var(--text-muted); margin: 4px 0 0 0;"><?= htmlspecialchars($track['description']) ?></p>
                                        <?php if (!empty($track['location'])): ?>
                                            <div style="font-size: 0.7rem; color: var(--primary); font-weight: 600; margin-top: 6px;">
                                                <i class="fas fa-map-marker-alt" style="margin-right: 4px;"></i> <?= htmlspecialchars($track['location']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); text-align: right; flex-shrink: 0;">
                                        <?= date('M j, Y', strtotime($track['created_at'])) ?><br>
                                        <?= date('h:i A', strtotime($track['created_at'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RIGHT: QR INVOICE & GENERAL DETAILS -->
            <div style="display: grid; gap: 24px;">
                <!-- QR CODE BOX -->
                <div class="glass-card" style="padding: 24px; border: 1px solid var(--border); text-align: center; display: grid; gap: 14px;">
                    <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0;">QR Code Invoice</h4>
                    <p style="font-size: 0.75rem; color: var(--text-secondary); margin: 0;">Scan this QR code to view your digital receipt and verify invoice details instantly.</p>
                    
                    <div style="margin: 10px auto; width: 160px; height: 160px; padding: 10px; background: #fff; border-radius: var(--radius); display: grid; place-items: center;">
                        <img src="<?= generateQRUrl(SITE_URL . '/order-tracking.php?order=' . $order['order_number']) ?>" alt="QR Invoice" style="width: 100%; height: 100%;">
                    </div>
                    
                    <span style="font-size: 0.75rem; font-family: monospace; color: var(--text-muted);">Invoice Hash: <?= md5($order['order_number']) ?></span>
                </div>

                <!-- ORDER SUMMARY DETAILS -->
                <div class="glass-card" style="padding: 24px; border: 1px solid var(--border); display: grid; gap: 14px; font-size: 0.85rem;">
                    <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">Order Details</h4>
                    
                    <div style="display: grid; gap: 8px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-secondary);">Subtotal</span>
                            <span style="font-weight: 700; color: var(--text-primary);"><?= price($order['subtotal']) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-secondary);">Discount</span>
                            <span style="font-weight: 700; color: var(--success);">-<?= price($order['discount']) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-secondary);">Shipping</span>
                            <span style="font-weight: 700; color: var(--text-primary);"><?= price($order['delivery_fee']) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--border); padding-top: 8px; margin-top: 4px;">
                            <span style="font-weight: 800; color: var(--text-primary);">Total Bill</span>
                            <span style="font-weight: 900; color: var(--primary); font-size: 1.1rem;"><?= price($order['total']) ?></span>
                        </div>
                    </div>

                    <div style="border-top: 1px solid var(--border); padding-top: 14px; display: grid; gap: 8px; font-size: 0.8rem; color: var(--text-secondary);">
                        <div><strong>Payment Method:</strong> <?= strtoupper($order['payment_method']) ?></div>
                        <div><strong>Shipping Name:</strong> <?= htmlspecialchars($order['shipping_name']) ?></div>
                        <div><strong>Shipping Phone:</strong> <?= htmlspecialchars($order['shipping_phone']) ?></div>
                        <div><strong>Shipping City:</strong> <?= htmlspecialchars($order['shipping_city']) ?></div>
                        <div><strong>Shipping Address:</strong> <?= htmlspecialchars($order['shipping_address']) ?></div>
                        <div><strong>Est. Delivery:</strong> <?= date('M j, Y', strtotime($order['estimated_delivery'])) ?></div>
                    </div>
                </div>
            </div>

        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
