<?php
// ============================================================
// ShopEase — Admin Inventory & Stock Control Monitor
// ============================================================
$pageTitle = 'Inventory Monitoring';
include 'header.php';

$error = '';
$success = '';

// Handle Quick Stock Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $productId = (int)$_POST['product_id'];
    $newStock  = (int)$_POST['stock_qty'];
    $token     = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif ($productId <= 0 || $newStock < 0) {
        $error = 'Invalid product or stock level.';
    } else {
        $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
        if ($stmt->execute([$newStock, $productId])) {
            // Trigger stock alerts if low
            checkLowStock($productId);
            $success = 'Stock quantity updated successfully!';
        } else {
            $error = 'Failed to update stock quantity.';
        }
    }
}

// Fetch products stock info
$products = $pdo->query("
    SELECT p.id, p.name, p.sku, p.thumbnail, p.stock, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.stock ASC, p.name ASC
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

<div class="table-wrapper">
    <div class="table-wrapper-header">
        <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">
            <i class="fas fa-warehouse" style="color: var(--primary); margin-right: 6px;"></i> Real-Time Inventory & Stock Alerts
        </h4>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product Details</th>
                    <th>Category</th>
                    <th>SKU</th>
                    <th>Stock Count</th>
                    <th>Stock Capacity Status</th>
                    <th style="text-align: right; width: 220px;">Quick Stock Update</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <?php 
                    // Calculate visual capacity percent (max representable capacity = 100)
                    $capacityPercent = min(100, ($p['stock'] / 100) * 100);
                    
                    // Determine fill color class
                    $fillClass = 'stock-ok';
                    $statusLabel = 'In Stock';
                    if ($p['stock'] <= 5) {
                        $fillClass = 'stock-low';
                        $statusLabel = 'CRITICAL STOCK';
                    } elseif ($p['stock'] <= 10) {
                        $fillClass = 'stock-warn';
                        $statusLabel = 'LOW STOCK';
                    }
                    ?>
                    <tr style="transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.01)';" onmouseout="this.style.background='transparent';">
                        <td>
                            <div class="product-cell">
                                <img src="<?= htmlspecialchars($p['thumbnail']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.src='https://via.placeholder.com/40'">
                                <div>
                                    <div style="font-weight: 700; color: var(--text-primary); max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($p['name']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($p['category_name']) ?></td>
                        <td style="font-family: monospace; font-size: 0.75rem;"><?= htmlspecialchars($p['sku'] ?: '—') ?></td>
                        <td style="font-weight: 800; font-size: 0.95rem; color: <?= ($p['stock'] <= 10) ? 'var(--danger)' : 'var(--text-primary)' ?>;">
                            <?= $p['stock'] ?>
                        </td>
                        <td>
                            <div class="stock-bar">
                                <div class="stock-track">
                                    <div class="stock-fill <?= $fillClass ?>" style="width: <?= $capacityPercent ?>%;"></div>
                                </div>
                                <span style="font-size: 0.75rem; font-weight: 600; width: 100px; display: inline-block;" class="<?= ($p['stock'] <= 10) ? 'fraud-severity-high' : '' ?>">
                                    <?= $statusLabel ?>
                                </span>
                            </div>
                        </td>
                        <td style="text-align: right;">
                            <form action="inventory.php" method="POST" style="display: flex; gap: 8px; justify-content: flex-end; align-items: center;">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="update_stock" value="1">
                                <input type="number" name="stock_qty" required min="0" value="<?= $p['stock'] ?>" 
                                       style="width: 70px; padding: 6px 10px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.8rem; text-align: center;">
                                <button type="submit" class="btn btn-primary btn-xs" style="padding: 7px 10px;"><i class="fas fa-sync-alt"></i> Set</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>
