<?php
// ============================================================
// ShopEase — User Wishlist Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin('/login.php');

$userId = $_SESSION['user_id'];

// Fetch wishlisted products
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name 
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE w.user_id = ? AND p.is_active = 1
");
$stmt->execute([$userId]);
$wishlistProducts = $stmt->fetchAll();

$pageTitle = 'My Wishlist – ShopEase';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px; min-height: 70vh;">
    <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 2rem; margin-bottom: 30px;">
        <i class="fas fa-heart" style="color: #ff1744; margin-right: 8px;"></i> My Wishlist
    </h2>

    <?php if (empty($wishlistProducts)): ?>
        <div class="glass-card" style="padding: 60px; text-align: center; border: 1px solid var(--border);">
            <div style="font-size: 4rem; margin-bottom: 20px;">❤️</div>
            <h3 style="font-family: var(--font-heading); font-weight: 700; font-size: 1.5rem; margin-bottom: 10px;">Your Wishlist is Empty</h3>
            <p style="color: var(--text-secondary); max-width: 400px; margin: 0 auto 20px;">Save items you like here to purchase them later. Start exploring the store to add favorites!</p>
            <a href="shop.php" class="btn btn-primary"><i class="fas fa-store"></i> Shop Products</a>
        </div>
    <?php else: ?>
        <div class="product-grid" style="grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 24px;">
            <?php foreach ($wishlistProducts as $p): ?>
                <?php include 'includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
