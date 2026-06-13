<?php
// ============================================================
// ShopEase — Admin Product CRUD Dashboard
// ============================================================
$pageTitle = 'Products Catalog';
include 'header.php';

$error = '';
$success = '';

// Handle Delete Action
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$delId])) {
        $success = 'Product deleted successfully!';
    } else {
        $error = 'Failed to delete product.';
    }
}

// Handle Status Toggle Action
if (isset($_GET['toggle_status'])) {
    $tId = (int)$_GET['toggle_status'];
    $stmt = $pdo->prepare("UPDATE products SET is_active = NOT is_active WHERE id = ?");
    if ($stmt->execute([$tId])) {
        $success = 'Product status updated!';
    } else {
        $error = 'Failed to toggle status.';
    }
}

// Handle Add Product POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name       = sanitize($_POST['name'] ?? '');
    $catId      = (int)($_POST['category_id'] ?? 0);
    $brand      = sanitize($_POST['brand'] ?? '');
    $sku        = sanitize($_POST['sku'] ?? '');
    $shortDesc  = sanitize($_POST['short_desc'] ?? '');
    $desc       = sanitize($_POST['description'] ?? '');
    $price      = (float)($_POST['price'] ?? 0);
    $salePrice  = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $stock      = (int)($_POST['stock'] ?? 0);
    $thumbnail  = sanitize($_POST['thumbnail'] ?? '');
    $tags       = sanitize($_POST['tags'] ?? '');
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $token      = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($name) || $catId <= 0 || $price <= 0) {
        $error = 'Name, category, and price are required.';
    } else {
        $pSlug = slug($name);
        // Verify unique slug
        $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
        $stmt->execute([$pSlug]);
        if ($stmt->fetch()) {
            $pSlug .= '-' . time();
        }

        $stmt = $pdo->prepare("
            INSERT INTO products (category_id, name, slug, description, short_desc, price, sale_price, stock, sku, brand, thumbnail, tags, is_featured, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        
        if ($stmt->execute([$catId, $name, $pSlug, $desc, $shortDesc, $price, $salePrice, $stock, $sku, $brand, $thumbnail, $tags, $isFeatured])) {
            $success = 'Product added successfully!';
        } else {
            $error = 'Failed to insert product.';
        }
    }
}

// Fetch all categories for form
$categories = getCategories();

// Fetch all products
$products = $pdo->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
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

<div style="display: grid; grid-template-columns: 1fr 340px; gap: 30px; align-items: start;">
    
    <!-- LEFT: PRODUCTS LIST -->
    <div class="table-wrapper">
        <div class="table-wrapper-header">
            <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">📦 Catalog List</h4>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>SKU</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-secondary);">No products in catalog.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <img src="<?= htmlspecialchars($p['thumbnail']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.src='https://via.placeholder.com/40'">
                                        <div>
                                            <div style="font-weight: 700; color: var(--text-primary); max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($p['name']) ?></div>
                                            <span style="font-size: 0.7rem; color: var(--text-muted);"><?= htmlspecialchars($p['brand'] ?: 'Generic') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($p['category_name']) ?></td>
                                <td style="font-weight: 600;">
                                    <?php if ($p['sale_price']): ?>
                                        <span style="color: var(--primary);"><?= price($p['sale_price']) ?></span><br>
                                        <span style="font-size:0.7rem; text-decoration:line-through; color:var(--text-muted);"><?= price($p['price']) ?></span>
                                    <?php else: ?>
                                        <span><?= price($p['price']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($p['stock'] > 10): ?>
                                        <span style="color: var(--success); font-weight: 700;"><?= $p['stock'] ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--danger); font-weight: 700; animation: stockPulse 2s infinite;"><?= $p['stock'] ?> (Low)</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family: monospace; font-size: 0.75rem;"><?= htmlspecialchars($p['sku'] ?: '—') ?></td>
                                <td>
                                    <a href="products.php?toggle_status=<?= $p['id'] ?>" class="btn <?= $p['is_active'] ? 'btn-primary' : 'btn-outline' ?> btn-xs" style="padding: 4px 8px; font-size: 0.7rem;">
                                        <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
                                    </a>
                                </td>
                                <td style="text-align: right;">
                                    <a href="../product.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline btn-xs" style="border-color:transparent; color:var(--text-secondary);" title="View Detail"><i class="fas fa-eye"></i></a>
                                    <a href="products.php?delete=<?= $p['id'] ?>" class="btn btn-outline btn-xs" style="border-color:transparent; color:var(--danger);" onclick="return confirm('Are you sure you want to delete this product?')" title="Delete"><i class="fas fa-trash-alt"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIGHT: ADD PRODUCT FORM -->
    <div class="glass-card" style="padding: 24px; border: 1px solid var(--border);">
        <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid var(--border); padding-bottom: 10px;">
            <i class="fas fa-plus-circle" style="color: var(--primary); margin-right: 6px;"></i> Add New Product
        </h4>
        <form action="products.php" method="POST" style="display: grid; gap: 16px;">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="add_product" value="1">
            
            <div>
                <label for="pName" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Product Name *</label>
                <input type="text" name="name" id="pName" required placeholder="Samsung S24 Ultra..."
                       style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label for="pCat" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Category *</label>
                    <select name="category_id" id="pCat" required style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                        <option value="">Select</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="pBrand" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Brand</label>
                    <input type="text" name="brand" id="pBrand" placeholder="e.g. Samsung"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 10px;">
                <div>
                    <label for="pSku" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">SKU / Part Number</label>
                    <input type="text" name="sku" id="pSku" placeholder="e.g. SKU-12345"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
                <div>
                    <label for="pStock" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Initial Stock</label>
                    <input type="number" name="stock" id="pStock" min="0" value="10"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label for="pPrice" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Regular Price *</label>
                    <input type="number" name="price" id="pPrice" required min="0" placeholder="Rs."
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
                <div>
                    <label for="pSale" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Sale Price (Optional)</label>
                    <input type="number" name="sale_price" id="pSale" min="0" placeholder="Rs."
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
            </div>

            <div>
                <label for="pThumb" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Thumbnail Image URL</label>
                <input type="url" name="thumbnail" id="pThumb" placeholder="https://images.unsplash.com/..."
                       style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
            </div>

            <div>
                <label for="pShort" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Short Description</label>
                <input type="text" name="short_desc" id="pShort" placeholder="e.g. Flagship device with AI integration..."
                       style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
            </div>

            <div>
                <label for="pDesc" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Full Description</label>
                <textarea name="description" id="pDesc" rows="3" placeholder="Full product features..."
                          style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; font-family: inherit; resize: vertical;"></textarea>
            </div>

            <div>
                <label for="pTags" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Tags (Comma-separated)</label>
                <input type="text" name="tags" id="pTags" placeholder="e.g. phone, samsung, android"
                       style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
            </div>

            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                <input type="checkbox" name="is_featured" value="1" style="width: 16px; height: 16px; accent-color: var(--primary);">
                Is Featured Pick?
            </label>

            <button type="submit" class="btn btn-primary" style="padding: 12px; font-weight: 700; font-size: 0.9rem; margin-top: 10px;">
                <i class="fas fa-plus"></i> Save Product
            </button>
        </form>
    </div>

</div>

<?php include 'footer.php'; ?>
