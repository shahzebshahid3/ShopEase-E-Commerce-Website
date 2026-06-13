<?php
// ============================================================
// ShopEase — Product Comparison Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$idsString = sanitize($_GET['ids'] ?? '');
$productIds = array_filter(array_map('intval', explode(',', $idsString)));

$products = [];
$allSpecKeys = [];
$specsByProduct = [];

if (count($productIds) >= 2) {
    // Fetch products
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id IN ($placeholders) AND p.is_active = 1
    ");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    if (!empty($products)) {
        // Fetch specs
        $stmtSpecs = $pdo->prepare("
            SELECT product_id, spec_key, spec_value 
            FROM product_specs 
            WHERE product_id IN ($placeholders)
        ");
        // We reuse the same product IDs
        $stmtSpecs->execute($productIds);
        $rawSpecs = $stmtSpecs->fetchAll();

        foreach ($rawSpecs as $s) {
            $key = $s['spec_key'];
            $allSpecKeys[] = $key;
            $specsByProduct[$s['product_id']][$key] = $s['spec_value'];
        }
        $allSpecKeys = array_unique($allSpecKeys);
    }
}

$pageTitle = 'Compare Products – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 2rem; margin-bottom: 30px;">
        <i class="fas fa-balance-scale" style="color: var(--primary); margin-right: 8px;"></i> Product Comparison
    </h2>

    <?php if (count($products) < 2): ?>
        <div class="glass-card" style="padding: 60px; text-align: center; border: 1px solid var(--border); max-width: 600px; margin: 0 auto;">
            <div style="font-size: 4rem; margin-bottom: 20px;">⚖️</div>
            <h3 style="font-family: var(--font-heading); font-weight: 700; font-size: 1.5rem; margin-bottom: 10px;">Select Products to Compare</h3>
            <p style="color: var(--text-secondary); margin-bottom: 20px;">You need to select at least 2 products to perform a side-by-side comparison. Add products to the compare list from shop pages!</p>
            <a href="shop.php" class="btn btn-primary"><i class="fas fa-store"></i> Shop Products</a>
        </div>
    <?php else: ?>
        <div class="glass-card" style="padding: 30px; border: 1px solid var(--border); overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem; min-width: 800px;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--border);">
                        <th style="padding: 16px 12px; font-weight: 800; font-size: 1.1rem; width: 200px; color: var(--text-secondary);">Features</th>
                        <?php foreach ($products as $p): ?>
                            <th style="padding: 16px 12px; vertical-align: top; width: calc(80% / <?= count($products) ?>);">
                                <div style="text-align: center; display: grid; gap: 10px; position: relative;">
                                    <!-- Remove compare button -->
                                    <button onclick="removeCompareProduct(<?= $p['id'] ?>);" 
                                            style="position: absolute; right: 0; top: 0; background: transparent; border: none; color: var(--danger); cursor: pointer;"
                                            title="Remove from comparison">
                                        <i class="fas fa-times-circle" style="font-size: 1.1rem;"></i>
                                    </button>
                                    
                                    <img src="<?= htmlspecialchars($p['thumbnail']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" 
                                         style="width: 100px; height: 100px; object-fit: contain; margin: 0 auto; background: var(--bg-secondary); padding: 6px; border-radius: var(--radius); border: 1px solid var(--border);">
                                    
                                    <div>
                                        <a href="product.php?id=<?= $p['id'] ?>" style="font-weight: 700; color: var(--text-primary); text-decoration: none; font-size: 0.9rem; line-height: 1.3; display: block; height: 38px; overflow: hidden;">
                                            <?= htmlspecialchars($p['name']) ?>
                                        </a>
                                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block; margin-top: 4px;"><?= htmlspecialchars($p['category_name']) ?></span>
                                    </div>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <!-- Price Row -->
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 16px 12px; font-weight: 700; color: var(--text-secondary);">Price</td>
                        <?php foreach ($products as $p): ?>
                            <td style="padding: 16px 12px; font-weight: 800; font-size: 1.1rem; color: var(--primary);">
                                <?php if ($p['sale_price']): ?>
                                    <?= price($p['sale_price']) ?>
                                    <span style="font-size: 0.8rem; font-weight: 500; text-decoration: line-through; color: var(--text-muted); margin-left: 6px;"><?= price($p['price']) ?></span>
                                <?php else: ?>
                                    <?= price($p['price']) ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Brand Row -->
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 16px 12px; font-weight: 700; color: var(--text-secondary);">Brand</td>
                        <?php foreach ($products as $p): ?>
                            <td style="padding: 16px 12px; font-weight: 600; color: var(--text-primary);"><?= htmlspecialchars($p['brand'] ?: 'Generic') ?></td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Rating Row -->
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 16px 12px; font-weight: 700; color: var(--text-secondary);">Rating</td>
                        <?php foreach ($products as $p): ?>
                            <td style="padding: 16px 12px;">
                                <?= starRating($p['rating_avg'], false) ?>
                                <span style="font-size: 0.8rem; color: var(--text-secondary); font-weight: 600; margin-left: 6px;"><?= $p['rating_avg'] ?>/5 (<?= $p['rating_count'] ?>)</span>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Stock Status Row -->
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 16px 12px; font-weight: 700; color: var(--text-secondary);">Availability</td>
                        <?php foreach ($products as $p): ?>
                            <td style="padding: 16px 12px;">
                                <?php if ($p['stock'] > 10): ?>
                                    <span class="badge badge-success" style="font-size: 0.75rem;">In Stock</span>
                                <?php elseif ($p['stock'] > 0): ?>
                                    <span class="badge badge-warning" style="font-size: 0.75rem;">Low Stock (<?= $p['stock'] ?>)</span>
                                <?php else: ?>
                                    <span class="badge badge-danger" style="font-size: 0.75rem;">Out of Stock</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Description Row -->
                    <tr style="border-bottom: 1px solid var(--border);">
                        <td style="padding: 16px 12px; font-weight: 700; color: var(--text-secondary); vertical-align: top;">Key Features</td>
                        <?php foreach ($products as $p): ?>
                            <td style="padding: 16px 12px; color: var(--text-secondary); line-height: 1.5; font-size: 0.8rem; vertical-align: top; max-width: 250px;">
                                <?= htmlspecialchars($p['short_desc']) ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- DYNAMIC SPECIFICATIONS ROWS -->
                    <?php if (!empty($allSpecKeys)): ?>
                        <tr style="background: rgba(108,99,255,0.05);">
                            <td colspan="<?= count($products) + 1 ?>" style="padding: 10px 12px; font-weight: 800; font-family: var(--font-heading); font-size: 0.9rem; letter-spacing: 0.5px; color: var(--primary);">Detailed Specifications</td>
                        </tr>
                        <?php foreach ($allSpecKeys as $key): ?>
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 14px 12px; font-weight: 700; color: var(--text-secondary);"><?= htmlspecialchars($key) ?></td>
                                <?php foreach ($products as $p): ?>
                                    <td style="padding: 14px 12px; color: var(--text-primary);">
                                        <?= htmlspecialchars($specsByProduct[$p['id']][$key] ?? '—') ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Action Row -->
                    <tr>
                        <td style="padding: 20px 12px;"></td>
                        <?php foreach ($products as $p): ?>
                            <td style="padding: 20px 12px; text-align: center;">
                                <?php if ($p['stock'] > 0): ?>
                                    <button onclick="window.addToCart(<?= $p['id'] ?>, this);" class="btn btn-primary btn-sm" style="width: 100%; font-weight: 700;">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-outline btn-sm" disabled style="width: 100%;">
                                        Out of Stock
                                    </button>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
function removeCompareProduct(id) {
    CompareList.remove(id);
    // Reload page with new list
    const items = CompareList.items;
    if (items.length > 0) {
        const ids = items.map(i => i.id).join(',');
        window.location.href = `compare.php?ids=${ids}`;
    } else {
        window.location.href = 'compare.php';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
