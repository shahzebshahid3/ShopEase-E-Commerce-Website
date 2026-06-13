<?php
// ============================================================
// ShopEase — Admin Order Management Dashboard
// ============================================================
$pageTitle = 'Orders Management';
include 'header.php';

$error = '';
$success = '';

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = sanitize($_POST['status'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($newStatus)) {
        $error = 'Status is required.';
    } else {
        try {
            $pdo->beginTransaction();

            // Fetch current order status
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new Exception("Order not found.");
            }

            $oldStatus = $order['status'];

            if ($oldStatus !== $newStatus) {
                // Update Order Status
                $deliveredSql = ($newStatus === 'delivered') ? ", delivered_at = NOW(), payment_status = 'paid'" : "";
                
                // If order was cancelled or refunded, restore product stocks
                if (in_array($newStatus, ['cancelled', 'refunded']) && !in_array($oldStatus, ['cancelled', 'refunded'])) {
                    // Fetch items
                    $stmtItems = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                    $stmtItems->execute([$orderId]);
                    $items = $stmtItems->fetchAll();
                    
                    foreach ($items as $item) {
                        $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")
                            ->execute([$item['quantity'], $item['product_id']]);
                    }
                }
                
                // If order goes from cancelled/refunded BACK to active status (rare, but handle for integrity)
                if (!in_array($newStatus, ['cancelled', 'refunded']) && in_array($oldStatus, ['cancelled', 'refunded'])) {
                    // Fetch items and verify stock
                    $stmtItems = $pdo->prepare("SELECT product_id, quantity, product_name FROM order_items WHERE order_id = ?");
                    $stmtItems->execute([$orderId]);
                    $items = $stmtItems->fetchAll();
                    
                    foreach ($items as $item) {
                        // Check stock
                        $stock = (int)$pdo->query("SELECT stock FROM products WHERE id = {$item['product_id']}")->fetchColumn();
                        if ($stock < $item['quantity']) {
                            throw new Exception("Cannot reactivate order: Product '{$item['product_name']}' is out of stock.");
                        }
                        $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")
                            ->execute([$item['quantity'], $item['product_id']]);
                    }
                }

                $stmtUpdate = $pdo->prepare("UPDATE orders SET status = ? $deliveredSql WHERE id = ?");
                $stmtUpdate->execute([$newStatus, $orderId]);

                // Create Order Tracking Entry
                if (empty($description)) {
                    $descMap = [
                        'confirmed'  => 'Order has been confirmed by the warehouse.',
                        'processing' => 'Your package is being packed and prepared.',
                        'shipped'    => 'Package has been dispatched via TCS courier service.',
                        'delivered'  => 'Package delivered successfully. Thank you for shopping with ShopEase!',
                        'cancelled'  => 'Order was cancelled.',
                        'refunded'   => 'Order has been refunded.'
                    ];
                    $description = $descMap[$newStatus] ?? "Order status updated to " . ucfirst($newStatus);
                }

                addOrderTracking($orderId, ucfirst($newStatus), $description, $location);

                $pdo->commit();
                $success = 'Order status updated successfully!';
            } else {
                $pdo->rollBack();
                $error = 'Order is already in ' . ucfirst($newStatus) . ' status.';
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Check if we are managing a specific order
$manageId = (int)($_GET['manage'] ?? 0);
$managedOrder = null;
$managedOrderItems = [];
if ($manageId > 0) {
    $stmt = $pdo->prepare("
        SELECT o.*, u.name AS customer_name, u.email AS customer_email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$manageId]);
    $managedOrder = $stmt->fetch();

    if ($managedOrder) {
        $stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmtItems->execute([$manageId]);
        $managedOrderItems = $stmtItems->fetchAll();
    }
}

// Fetch all orders list
$orders = $pdo->query("
    SELECT o.*, u.name AS customer_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
")->fetchAll();
?>

<?php if (!empty($error)): ?>
    <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal;">
        <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="badge badge-success" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal;">
        <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= $success ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: <?= $managedOrder ? '1fr 380px' : '1fr' ?>; gap: 30px; align-items: start;">
    
    <!-- LEFT: ORDERS LIST TABLE -->
    <div class="table-wrapper">
        <div class="table-wrapper-header">
            <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">📝 Order Invoices</h4>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Total Bill</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-secondary);">No orders placed yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr style="background: <?= ($manageId === $o['id']) ? 'rgba(108,99,255,0.05)' : '' ?>;">
                                <td style="font-weight: 700; color: var(--text-primary);"><?= $o['order_number'] ?></td>
                                <td><?= date('M j, Y H:i', strtotime($o['created_at'])) ?></td>
                                <td><?= htmlspecialchars($o['customer_name']) ?></td>
                                <td style="font-weight: 700; color: var(--primary);"><?= price($o['total']) ?></td>
                                <td><?= orderStatusBadge($o['status']) ?></td>
                                <td>
                                    <span class="badge <?= $o['payment_status'] === 'paid' ? 'badge-success' : 'badge-warning' ?>" style="font-size:0.7rem;">
                                        <?= ucfirst($o['payment_status']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="orders.php?manage=<?= $o['id'] ?>" class="btn btn-primary btn-xs">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIGHT: MANAGE STATUS & DETAILS PANEL -->
    <?php if ($managedOrder): ?>
        <div class="glass-card" style="padding: 24px; border: 1px solid var(--border); display: grid; gap: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); padding-bottom: 12px;">
                <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; color: var(--text-primary);">
                    Manage Order
                </h4>
                <a href="orders.php" style="color:var(--text-muted); font-size:0.8rem; text-decoration:none;"><i class="fas fa-times"></i> Close</a>
            </div>

            <!-- Recipient details -->
            <div style="font-size: 0.8rem; color: var(--text-secondary); display: grid; gap: 6px;">
                <div><strong>Order #:</strong> <?= $managedOrder['order_number'] ?></div>
                <div><strong>Name:</strong> <?= htmlspecialchars($managedOrder['shipping_name']) ?></div>
                <div><strong>Phone:</strong> <?= htmlspecialchars($managedOrder['shipping_phone']) ?></div>
                <div><strong>City:</strong> <?= htmlspecialchars($managedOrder['shipping_city']) ?></div>
                <div><strong>Address:</strong> <?= htmlspecialchars($managedOrder['shipping_address']) ?></div>
                <?php if (!empty($managedOrder['notes'])): ?>
                    <div style="background:rgba(255,255,255,0.02); padding:8px; border-radius:var(--radius); border:1px solid var(--border); margin-top:6px;">
                        <strong>Notes:</strong> <?= htmlspecialchars($managedOrder['notes']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Items -->
            <div style="border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); padding: 14px 0;">
                <h5 style="margin: 0 0 10px 0; font-size: 0.8rem; font-weight: 700;">Items List</h5>
                <div style="display: grid; gap: 8px; max-height: 120px; overflow-y: auto; padding-right: 4px;">
                    <?php foreach ($managedOrderItems as $item): ?>
                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: var(--text-secondary);">
                            <span style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($item['product_name']) ?> <strong>x<?= $item['quantity'] ?></strong></span>
                            <span style="font-weight:700; color:var(--text-primary);"><?= price($item['total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Status Form -->
            <form action="orders.php?manage=<?= $manageId ?>" method="POST" style="display: grid; gap: 14px;">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="order_id" value="<?= $manageId ?>">
                <input type="hidden" name="update_order_status" value="1">

                <div>
                    <label for="oStatus" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Update Order Status</label>
                    <select name="status" id="oStatus" required style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                        <?php foreach (['pending','confirmed','processing','shipped','delivered','cancelled','refunded'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($managedOrder['status'] === $st) ? 'selected' : '' ?> style="background: var(--bg-secondary);"><?= ucfirst($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="oLocation" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Checkpoint Location</label>
                    <input type="text" name="location" id="oLocation" placeholder="e.g. TCS Hub, Lahore"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>

                <div>
                    <label for="oDesc" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Timeline Description (Optional)</label>
                    <textarea name="description" id="oDesc" rows="2" placeholder="Custom description to show customer..."
                              style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; font-family: inherit; resize: vertical;"></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="padding: 10px 14px; font-weight: 700; font-size: 0.85rem; width: 100%;">
                    <i class="fas fa-save"></i> Save Status Checkpoint
                </button>
            </form>
        </div>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>
