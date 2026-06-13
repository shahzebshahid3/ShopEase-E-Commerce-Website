<?php
// ============================================================
// ShopEase AI — Product Detail Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$product = getProductById($id);

if (!$product) {
    header('Location: ' . SITE_URL . '/shop.php');
    exit;
}

$productId = $product['id'];

// Increment views and track behavior
$pdo->prepare("UPDATE products SET views = views + 1 WHERE id = ?")->execute([$productId]);
trackBehavior('view', $_SESSION['user_id'] ?? null, $productId);

// Fetch specs, images, reviews, and related items
$specs      = getProductSpecs($productId);
$images     = getProductImages($productId);
$related    = getRelatedProducts($productId, $product['category_id'], 4);

// Fetch approved reviews
$stmt = $pdo->prepare("
    SELECT r.*, u.name AS user_name, u.avatar AS user_avatar 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? AND r.is_approved = 1 
    ORDER BY r.created_at DESC
");
$stmt->execute([$productId]);
$reviews = $stmt->fetchAll();

// Handle direct review submission (fallback)
$reviewError = '';
$reviewSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) {
        $reviewError = 'Please log in to submit a review.';
    } else {
        $rating = (int)($_POST['rating'] ?? 0);
        $title  = sanitize($_POST['title'] ?? '');
        $body   = sanitize($_POST['body'] ?? '');
        $token  = $_POST['csrf_token'] ?? '';
        $userId = $_SESSION['user_id'];

        if (!verifyCsrf($token)) {
            $reviewError = 'CSRF validation failed.';
        } elseif ($rating < 1 || $rating > 5) {
            $reviewError = 'Please select a rating between 1 and 5 stars.';
        } elseif (empty($body)) {
            $reviewError = 'Review body cannot be empty.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, title, body, is_approved) VALUES (?, ?, ?, ?, ?, 1)");
            if ($stmt->execute([$productId, $userId, $rating, $title, $body])) {
                // Update average rating
                updateProductRating($productId);
                
                // Add admin notification
                addAdminNotification('new_review', 'New Review Submitted', "A new review was submitted for {$product['name']}.");
                
                $reviewSuccess = 'Thank you! Your review has been submitted.';
                
                // Refresh reviews list and product rating info
                $stmt = $pdo->prepare("
                    SELECT r.*, u.name AS user_name, u.avatar AS user_avatar 
                    FROM reviews r 
                    JOIN users u ON r.user_id = u.id 
                    WHERE r.product_id = ? AND r.is_approved = 1 
                    ORDER BY r.created_at DESC
                ");
                $stmt->execute([$productId]);
                $reviews = $stmt->fetchAll();
                
                $product = getProductById($productId); // reload product stats
            } else {
                $reviewError = 'Failed to submit review.';
            }
        }
    }
}

$pageTitle = $product['name'] . ' – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px;">
    <!-- BREADCRUMB -->
    <div style="margin-bottom: 30px; font-size: 0.8rem; color: var(--text-muted);">
        <a href="index.php" style="color: var(--text-muted); text-decoration: none;">Home</a> &nbsp;/&nbsp;
        <a href="shop.php?category=<?= $product['category_slug'] ?>" style="color: var(--text-muted); text-decoration: none;"><?= htmlspecialchars($product['category_name']) ?></a> &nbsp;/&nbsp;
        <?= htmlspecialchars($product['name']) ?>
    </div>

    <!-- MAIN PRODUCT LAYOUT -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: start; margin-bottom: 60px;">
        
        <!-- LEFT: IMAGES GALLERY -->
        <div>
            <div class="glass-card" style="border: 1px solid var(--border); border-radius: var(--radius-xl); overflow: hidden; margin-bottom: 20px; text-align: center; background: var(--bg-secondary); aspect-ratio: 4/3; display: grid; place-items: center;">
                <img id="mainProductImage" src="<?= count($images) > 0 ? $images[0]['image_path'] : $product['thumbnail'] ?>" 
                     alt="<?= htmlspecialchars($product['name']) ?>" 
                     style="max-width: 100%; max-height: 100%; object-fit: contain; padding: 20px; transition: transform 0.3s;"
                     onmouseover="this.style.transform='scale(1.05)'"
                     onmouseout="this.style.transform='scale(1)'">
            </div>

            <?php if (count($images) > 1): ?>
                <div style="display: flex; gap: 12px; overflow-x: auto; padding-bottom: 8px;">
                    <?php foreach ($images as $img): ?>
                        <div class="glass-card" 
                             style="width: 80px; height: 80px; padding: 6px; border: 1px solid var(--border); border-radius: var(--radius); cursor: pointer; display: grid; place-items: center;"
                             onclick="document.getElementById('mainProductImage').src='<?= $img['image_path'] ?>';">
                            <img src="<?= $img['image_path'] ?>" alt="Gallery item" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: PRODUCT INFORMATION -->
        <div style="display: grid; gap: 20px;">
            <div>
                <span class="badge badge-purple" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; display: inline-block;">
                    <?= htmlspecialchars($product['category_name']) ?>
                </span>
                
                <h1 style="font-family: var(--font-heading); font-weight: 800; font-size: 2.2rem; line-height: 1.2; margin-bottom: 10px; color: var(--text-primary);">
                    <?= htmlspecialchars($product['name']) ?>
                </h1>

                <div style="display: flex; align-items: center; gap: 12px; font-size: 0.9rem;">
                    <?= starRating($product['rating_avg'], false) ?>
                    <span style="color: var(--text-secondary);"><?= $product['rating_avg'] ?> / 5.0</span>
                    <span style="color: var(--border);">|</span>
                    <a href="#reviewsSection" style="color: var(--primary); text-decoration: none; font-weight: 600;"><?= $product['rating_count'] ?> Reviews</a>
                    <span style="color: var(--border);">|</span>
                    <span style="color: var(--text-muted);">Views: <?= $product['views'] ?></span>
                </div>
            </div>

            <div style="border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); padding: 20px 0; display: flex; align-items: baseline; gap: 16px;">
                <?php if ($product['sale_price']): ?>
                    <span style="font-size: 2.2rem; font-weight: 900; color: var(--primary);"><?= price($product['sale_price']) ?></span>
                    <span style="font-size: 1.4rem; font-weight: 700; color: var(--text-muted); text-decoration: line-through;"><?= price($product['price']) ?></span>
                    <span class="badge badge-success" style="font-size: 0.8rem; font-weight: 700; padding: 4px 10px;">
                        Save <?= price($product['price'] - $product['sale_price']) ?>
                    </span>
                <?php else: ?>
                    <span style="font-size: 2.2rem; font-weight: 900; color: var(--text-primary);"><?= price($product['price']) ?></span>
                <?php endif; ?>
            </div>

            <div>
                <p style="color: var(--text-secondary); line-height: 1.7; font-size: 0.95rem; margin: 0;">
                    <?= htmlspecialchars($product['short_desc']) ?>
                </p>
            </div>

            <!-- STOCK STATUS -->
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 0.85rem; font-weight: 600;">Availability:</span>
                <?php if ($product['stock'] > 10): ?>
                    <span class="badge badge-success" style="font-size: 0.75rem;"><i class="fas fa-check"></i> In Stock (<?= $product['stock'] ?> units)</span>
                <?php elseif ($product['stock'] > 0): ?>
                    <span class="badge badge-warning" style="font-size: 0.75rem;"><i class="fas fa-exclamation-triangle"></i> Low Stock (Only <?= $product['stock'] ?> units left)</span>
                <?php else: ?>
                    <span class="badge badge-danger" style="font-size: 0.75rem;"><i class="fas fa-times"></i> Out of Stock</span>
                <?php endif; ?>
            </div>

            <!-- ACTION CONTROLS -->
            <?php if ($product['stock'] > 0): ?>
                <div style="display: flex; gap: 16px; margin-top: 10px; align-items: center;">
                    <!-- Qty input wrapper -->
                    <div style="display: flex; align-items: center; border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; background: rgba(255,255,255,0.03);">
                        <button type="button" onclick="let inp = document.getElementById('productQty'); if(inp.value > 1) inp.value = parseInt(inp.value)-1;"
                                style="border: none; background: transparent; color: var(--text-primary); width: 40px; height: 44px; font-weight: 700; cursor: pointer; font-size: 1.1rem; display: grid; place-items: center;"
                                onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">-</button>
                        <input type="number" id="productQty" value="1" min="1" max="<?= $product['stock'] ?>" readonly
                               style="width: 44px; height: 44px; border: none; background: transparent; text-align: center; color: var(--text-primary); font-weight: 700; font-size: 0.95rem;">
                        <button type="button" onclick="let inp = document.getElementById('productQty'); if(inp.value < <?= $product['stock'] ?>) inp.value = parseInt(inp.value)+1;"
                                style="border: none; background: transparent; color: var(--text-primary); width: 40px; height: 44px; font-weight: 700; cursor: pointer; font-size: 1.1rem; display: grid; place-items: center;"
                                onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">+</button>
                    </div>

                    <button type="button" onclick="window.addToCartDirect(<?= $productId ?>, parseInt(document.getElementById('productQty').value), this);"
                            class="btn btn-primary" style="flex-grow: 1; padding: 14px; font-weight: 700;">
                        <i class="fas fa-shopping-cart" style="margin-right: 6px;"></i> Add to Cart
                    </button>
                </div>
            <?php endif; ?>

            <div style="display: flex; gap: 16px; margin-top: 10px;">
                <button type="button" onclick="window.toggleWishlist(<?= $productId ?>, this);" 
                        class="btn btn-outline <?= isInWishlist($_SESSION['user_id'] ?? 0, $productId) ? 'wishlisted' : '' ?>" 
                        style="flex-grow: 1; padding: 10px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fas fa-heart"></i> Wishlist
                </button>
                
                <button type="button" onclick="window.addToCompare(<?= $productId ?>, '<?= addslashes($product['name']) ?>');"
                        class="btn btn-outline" style="flex-grow: 1; padding: 10px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fas fa-balance-scale"></i> Compare
                </button>
            </div>

            <!-- FEATURES LIST -->
            <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border); border-radius: var(--radius); padding: 16px; margin-top: 15px; font-size: 0.8rem; color: var(--text-secondary); display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div><i class="fas fa-shipping-fast" style="color: var(--primary); margin-right: 6px; width: 16px;"></i> Fast shipping options</div>
                <div><i class="fas fa-shield-alt" style="color: var(--primary); margin-right: 6px; width: 16px;"></i> 1 Year Warranty</div>
                <div><i class="fas fa-undo" style="color: var(--primary); margin-right: 6px; width: 16px;"></i> 30-Day returns</div>
                <div><i class="fas fa-check-double" style="color: var(--primary); margin-right: 6px; width: 16px;"></i> 100% Authentic product</div>
            </div>

        </div>
    </div>

    <!-- TABS SECTION: DESCRIPTION & SPECS -->
    <div class="glass-card" style="border: 1px solid var(--border); border-radius: var(--radius-xl); padding: 40px; margin-bottom: 60px;">
        <div style="display: flex; gap: 30px; border-bottom: 1px solid var(--border); margin-bottom: 24px; padding-bottom: 12px;">
            <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; color: var(--primary); border-bottom: 2px solid var(--primary); padding-bottom: 12px; margin-bottom: -13px;">Description</h3>
            <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; color: var(--text-secondary); padding-bottom: 12px; margin: 0;">Specifications</h3>
        </div>

        <div style="display: grid; gap: 30px;">
            <div>
                <p style="color: var(--text-secondary); line-height: 1.8; font-size: 0.95rem;">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </p>
            </div>

            <?php if (!empty($specs)): ?>
                <div style="border-top: 1px solid var(--border); padding-top: 30px;">
                    <h4 style="font-family: var(--font-heading); font-weight: 700; font-size: 1.1rem; margin-bottom: 16px;">Product Specifications</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; max-width: 800px;">
                        <?php foreach ($specs as $spec): ?>
                            <div style="display: flex; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                                <span style="font-weight: 700; font-size: 0.85rem; width: 150px; color: var(--text-secondary); flex-shrink: 0;"><?= htmlspecialchars($spec['spec_key']) ?></span>
                                <span style="font-size: 0.85rem; color: var(--text-primary);"><?= htmlspecialchars($spec['spec_value']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- REVIEWS SECTION -->
    <div id="reviewsSection" class="glass-card" style="border: 1px solid var(--border); border-radius: var(--radius-xl); padding: 40px; margin-bottom: 60px;">
        <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.4rem; margin-bottom: 24px;">Customer Reviews</h3>

        <div style="display: grid; grid-template-columns: 300px 1fr; gap: 50px; align-items: start;">
            <!-- LEFT: RATING OVERVIEW -->
            <div style="text-align: center; background: rgba(255,255,255,0.01); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 30px; display: grid; gap: 12px;">
                <div style="font-size: 3.5rem; font-weight: 900; line-height: 1; color: var(--text-primary);"><?= $product['rating_avg'] ?></div>
                <div><?= starRating($product['rating_avg'], false) ?></div>
                <div style="font-size: 0.8rem; color: var(--text-secondary);">Based on <?= $product['rating_count'] ?> reviews</div>
            </div>

            <!-- RIGHT: REVIEWS LIST & SUBMISSION FORM -->
            <div style="display: grid; gap: 30px;">
                <!-- Review Form -->
                <div style="border-bottom: 1px solid var(--border); padding-bottom: 30px;">
                    <h4 style="font-family: var(--font-heading); font-weight: 700; font-size: 1.1rem; margin-bottom: 16px;">Write a Review</h4>
                    
                    <?php if (!isLoggedIn()): ?>
                        <p style="font-size: 0.85rem; color: var(--text-secondary);">Please <a href="login.php?redirect=product.php?id=<?= $productId ?>" style="color: var(--primary); font-weight: 700;">login</a> to submit your feedback.</p>
                    <?php else: ?>
                        <?php if (!empty($reviewError)): ?>
                            <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 16px; text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5; border-radius: var(--radius);">
                                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $reviewError ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($reviewSuccess)): ?>
                            <div class="badge badge-success" style="display: block; width: 100%; padding: 12px; margin-bottom: 16px; text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5; border-radius: var(--radius);">
                                <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= $reviewSuccess ?>
                            </div>
                        <?php endif; ?>

                        <form action="product.php?id=<?= $productId ?>#reviewsSection" method="POST" style="display: grid; gap: 16px;">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="submit_review" value="1">
                            
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <label style="font-size: 0.85rem; font-weight: 600;">Your Rating:</label>
                                <div style="display: flex; gap: 6px; font-size: 1.2rem; color: var(--text-muted);">
                                    <!-- Simple star radio input UI -->
                                    <?php for ($r = 1; $r <= 5; $r++): ?>
                                        <label style="cursor: pointer; position: relative;">
                                            <input type="radio" name="rating" value="<?= $r ?>" style="position: absolute; opacity: 0; width: 0; height: 0;" onclick="highlightStars(<?= $r ?>)">
                                            <i class="far fa-star review-star" id="review-star-<?= $r ?>"></i>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div>
                                <label for="reviewTitle" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">Review Title</label>
                                <input type="text" name="title" id="reviewTitle" placeholder="e.g. Excellent Product! / Highly recommended"
                                       style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                            </div>

                            <div>
                                <label for="reviewBody" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">Review Body <span style="color:var(--danger)">*</span></label>
                                <textarea name="body" id="reviewBody" required rows="3" placeholder="Share your experience with this product..."
                                          style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; font-family: inherit; resize: vertical;"></textarea>
                            </div>

                            <div>
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane" style="margin-right: 6px;"></i> Submit Review</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Reviews list -->
                <div style="display: grid; gap: 20px;">
                    <?php if (empty($reviews)): ?>
                        <p style="color: var(--text-secondary); font-size: 0.9rem; text-align: center; padding: 20px 0;">No reviews yet. Be the first to review this product!</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div style="border-bottom: 1px solid var(--border); padding-bottom: 20px; display: grid; gap: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--border); overflow: hidden; display: grid; place-items: center;">
                                            <?php if ($rev['user_avatar']): ?>
                                                <img src="<?= SITE_URL . '/' . $rev['user_avatar'] ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                            <?php else: ?>
                                                <i class="fas fa-user" style="color: var(--text-secondary); font-size: 0.9rem;"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 700; font-size: 0.85rem; color: var(--text-primary);"><?= htmlspecialchars($rev['user_name']) ?></div>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);"><?= timeAgo($rev['created_at']) ?></div>
                                        </div>
                                    </div>
                                    <div><?= starRating($rev['rating'], false) ?></div>
                                </div>
                                <?php if (!empty($rev['title'])): ?>
                                    <div style="font-weight: 700; font-size: 0.9rem; color: var(--text-primary);"><?= htmlspecialchars($rev['title']) ?></div>
                                <?php endif; ?>
                                <p style="color: var(--text-secondary); font-size: 0.85rem; line-height: 1.6; margin: 0; white-space: pre-wrap;"><?= htmlspecialchars($rev['body']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- RELATED PRODUCTS -->
    <?php if (!empty($related)): ?>
        <section class="section" style="border-top: 1px solid var(--border); padding-top: 50px;">
            <div class="section-header">
                <div>
                    <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.4rem;">Related Products</h3>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">More items from the same category</p>
                </div>
            </div>
            <div class="product-grid" style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 24px;">
                <?php foreach ($related as $p): ?>
                    <?php include 'includes/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
// Simple Star Highlight Helper
function highlightStars(rating) {
    for (let i = 1; i <= 5; i++) {
        const star = document.getElementById('review-star-' + i);
        if (star) {
            if (i <= rating) {
                star.className = 'fas fa-star review-star';
                star.style.color = '#ffd93d';
            } else {
                star.className = 'far fa-star review-star';
                star.style.color = '';
            }
        }
    }
}

// Custom JS for direct cart actions with quantity selector
window.addToCartDirect = (productId, qty, btn) => {
    if (!document.getElementById('userId')?.value) {
        Toast.show('Please login to add to cart', 'warning');
        setTimeout(() => window.location.href = `login.php?redirect=product.php?id=${productId}`, 1500);
        return;
    }
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    
    fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', product_id: productId, quantity: qty, csrf: '<?= csrfToken() ?>' })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Toast.show('Added to cart successfully! 🛒', 'success');
            const badge = document.getElementById('cartBadge');
            if (badge) {
                badge.textContent = data.cart_count;
                badge.style.display = data.cart_count > 0 ? 'flex' : 'none';
            }
        } else {
            Toast.show(data.message || 'Error occurred', 'error');
        }
    })
    .catch(() => Toast.show('Connection error', 'error'))
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
    });
};
</script>

<?php include 'includes/footer.php'; ?>
