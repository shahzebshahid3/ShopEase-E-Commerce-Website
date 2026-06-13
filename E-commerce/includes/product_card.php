<?php
// ============================================================
// ShopEase AI — Product Card Partial
// ============================================================
$effectivePrice = $p['sale_price'] ? $p['sale_price'] : $p['price'];
$discount = $p['sale_price'] ? round((1 - $p['sale_price']/$p['price']) * 100) : 0;
$inWishlist = isset($_SESSION['user_id']) ? isInWishlist($_SESSION['user_id'], $p['id']) : false;
?>
<div class="product-card reveal">
    <div class="product-card-img">
        <a href="<?= SITE_URL ?>/product.php?id=<?= $p['id'] ?>">
            <img src="<?= htmlspecialchars($p['thumbnail'] ?? 'https://via.placeholder.com/300') ?>" 
                 alt="<?= htmlspecialchars($p['name']) ?>"
                 loading="lazy"
                 onerror="this.src='https://via.placeholder.com/300?text=Product'">
        </a>
        <!-- Badges -->
        <div class="product-card-badges">
            <?php if ($discount > 0): ?><span class="badge-sale">-<?= $discount ?>%</span><?php endif; ?>
            <?php if ($p['is_featured']): ?><span class="badge-featured">⭐ Featured</span><?php endif; ?>
            <?php if ($p['stock'] === 0): ?><span class="badge-out-of-stock">Out of Stock</span><?php endif; ?>
        </div>
        <!-- Actions -->
        <div class="product-card-actions">
            <button class="product-action-btn <?= $inWishlist ? 'wishlisted' : '' ?>" 
                    onclick="toggleWishlist(<?= $p['id'] ?>, this)" title="Wishlist">
                <i class="fas fa-heart"></i>
            </button>
            <a href="<?= SITE_URL ?>/product.php?id=<?= $p['id'] ?>" class="product-action-btn" title="Quick View">
                <i class="fas fa-eye"></i>
            </a>
            <button class="product-action-btn" onclick="addToCompare(<?= $p['id'] ?>, '<?= addslashes(htmlspecialchars($p['name'])) ?>')" title="Compare">
                <i class="fas fa-balance-scale"></i>
            </button>
        </div>
    </div>
    <div class="product-card-body">
        <div class="product-card-category"><?= htmlspecialchars($p['category_name'] ?? 'Product') ?></div>
        <a href="<?= SITE_URL ?>/product.php?id=<?= $p['id'] ?>" class="product-card-name" style="text-decoration:none;color:inherit">
            <?= htmlspecialchars($p['name']) ?>
        </a>
        <?php if ($p['rating_count'] > 0): ?>
        <div class="product-card-stars">
            <?= starRating($p['rating_avg']) ?>
            <span class="rating-num">(<?= number_format($p['rating_count']) ?>)</span>
        </div>
        <?php endif; ?>
        <div class="product-card-price">
            <span class="price-current"><?= price($effectivePrice) ?></span>
            <?php if ($p['sale_price']): ?>
                <span class="price-old"><?= price($p['price']) ?></span>
                <span class="price-discount">Save <?= $discount ?>%</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="product-card-footer">
        <button class="btn-add-cart" 
                onclick="addToCart(<?= $p['id'] ?>, this)"
                <?= $p['stock'] === 0 ? 'disabled' : '' ?>>
            <i class="fas fa-shopping-cart"></i>
            <?= $p['stock'] === 0 ? 'Out of Stock' : 'Add to Cart' ?>
        </button>
    </div>
</div>
