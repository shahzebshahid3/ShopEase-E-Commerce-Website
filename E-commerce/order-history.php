<?php
// ============================================================
// ShopEase  — Order History Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin('/login.php');

$userId = $_SESSION['user_id'];

// Pagination logic
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Fetch orders with pagination
$stmt = $pdo->prepare("SELECT order_number, created_at, shipping_name, shipping_city, payment_method, status, total FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(1, $userId, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

$pageTitle = 'Order History – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 2rem; margin-bottom: 30px;">
        <i class="fas fa-history" style="color: var(--primary); margin-right: 8px;"></i> Order History
    </h2>

    <?php if (empty($orders)): ?>
        <div class="glass-card" style="padding: 60px; text-align: center; border: 1px solid var(--border);">
            <div style="font-size: 4rem; margin-bottom: 20px;">📦</div>
            <h3 style="font-family: var(--font-heading); font-weight: 700; font-size: 1.5rem; margin-bottom: 10px;">No Orders Placed</h3>
            <p style="color: var(--text-secondary); max-width: 400px; margin: 0 auto 20px;">You have not placed any orders yet. Once you place an order, you can view its details and track its shipment here.</p>
            <a href="shop.php" class="btn btn-primary"><i class="fas fa-shopping-bag"></i> Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="glass-card" style="padding: 30px; border: 1px solid var(--border);">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); color: var(--text-secondary); height: 40px;">
                            <th style="padding: 12px 8px; font-weight: 600;">Order #</th>
                            <th style="padding: 12px 8px; font-weight: 600;">Date</th>
                            <th style="padding: 12px 8px; font-weight: 600;">Recipient</th>
                            <th style="padding: 12px 8px; font-weight: 600;">Payment Method</th>
                            <th style="padding: 12px 8px; font-weight: 600;">Status</th>
                            <th style="padding: 12px 8px; font-weight: 600;">Total Amount</th>
                            <th style="padding: 12px 8px; font-weight: 600; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr style="border-bottom: 1px solid var(--border); transition: background 0.2s;" 
                                onmouseover="this.style.background='rgba(255,255,255,0.01)';" 
                                onmouseout="this.style.background='transparent';">
                                <td style="padding: 16px 8px; font-weight: 700; color: var(--text-primary);"><?= $order['order_number'] ?></td>
                                <td style="padding: 16px 8px; color: var(--text-secondary);"><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                                <td style="padding: 16px 8px; color: var(--text-secondary);">
                                    <?= htmlspecialchars($order['shipping_name']) ?><br>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($order['shipping_city']) ?></span>
                                </td>
                                <td style="padding: 16px 8px; text-transform: uppercase; font-size: 0.8rem; font-weight: 600; color: var(--text-secondary);">
                                    <?= $order['payment_method'] ?>
                                </td>
                                <td style="padding: 16px 8px;"><?= orderStatusBadge($order['status']) ?></td>
                                <td style="padding: 16px 8px; font-weight: 700; color: var(--primary);"><?= price($order['total']) ?></td>
                                <td style="padding: 16px 8px; text-align: right;">
                                    <a href="order-tracking.php?order=<?= $order['order_number'] ?>" class="btn btn-outline btn-xs" style="padding: 6px 12px; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 6px;">
                                        <i class="fas fa-map-marker-alt"></i> Track Order
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div style="display: flex; justify-content: space-between; margin-top: 20px;">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="btn btn-outline btn-sm">&laquo; Previous</a>
            <?php else: ?>
                <div></div>
            <?php endif; ?>
            
            <?php if (count($orders) === $perPage): ?>
                <a href="?page=<?= $page + 1 ?>" class="btn btn-outline btn-sm">Next &raquo;</a>
            <?php else: ?>
                <div></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
