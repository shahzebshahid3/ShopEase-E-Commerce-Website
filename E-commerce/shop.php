<?php
// ============================================================
// ShopEase  — Shop Product Directory
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'Shop – ShopEase';

// Pagination parameters
$limit = 9;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Filter inputs
$q        = sanitize($_GET['q'] ?? '');
$catSlug  = sanitize($_GET['category'] ?? '');
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 500000;
$sort     = sanitize($_GET['sort'] ?? 'newest');
$featured = isset($_GET['featured']) ? (int)$_GET['featured'] : 0;

// Track search behavior
if (!empty($q)) {
    trackBehavior('search', $_SESSION['user_id'] ?? null, null, $q);
}

// Build query
$params = [];
$where = ["p.is_active = 1"];

if (!empty($q)) {
    $where[] = "(p.name LIKE ? OR p.tags LIKE ? OR p.brand LIKE ?)";
    $searchWildcard = "%$q%";
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
}

if (!empty($catSlug)) {
    $where[] = "c.slug = ?";
    $params[] = $catSlug;
}

if ($featured) {
    $where[] = "p.is_featured = 1";
}

// Handle price range filters
$where[] = "COALESCE(p.sale_price, p.price) >= ?";
$params[] = $minPrice;
$where[] = "COALESCE(p.sale_price, p.price) <= ?";
$params[] = $maxPrice;

$whereSql = implode(" AND ", $where);

// Sorting order
$orderSql = "p.created_at DESC";
if ($sort === 'price_asc') {
    $orderSql = "COALESCE(p.sale_price, p.price) ASC";
} elseif ($sort === 'price_desc') {
    $orderSql = "COALESCE(p.sale_price, p.price) DESC";
} elseif ($sort === 'rating') {
    $orderSql = "p.rating_avg DESC, p.rating_count DESC";
}

// Fetch products count
$countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE $whereSql
");
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalProducts / $limit);
if ($totalPages < 1) $totalPages = 1;

// Fetch products
$params[] = $limit;
$params[] = $offset;
$productStmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE $whereSql 
    ORDER BY $orderSql 
    LIMIT ? OFFSET ?
");
// PDO binding for limit/offset requires them as integers if emulate prepares is off, but PDO::execute handles strings fine unless strict typing. We can bind variables:
$productStmt->bindValue(count($params)-1, $limit, PDO::PARAM_INT);
$productStmt->bindValue(count($params), $offset, PDO::PARAM_INT);
for ($i = 0; $i < count($params) - 2; $i++) {
    $productStmt->bindValue($i + 1, $params[$i]);
}
$productStmt->execute();
$products = $productStmt->fetchAll();

// Fetch categories for sidebar
$categories = getCategories();

// Fetch unique brands for filtering
$brands = $pdo->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != ''")->fetchAll(PDO::FETCH_COLUMN);

include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px;">
    <!-- BREADCRUMB & HEADER -->
    <div style="margin-bottom: 30px;">
        <span style="font-size: 0.8rem; color: var(--text-muted);">
            <a href="index.php" style="color: var(--text-muted); text-decoration: none;">Home</a> &nbsp;/&nbsp; Shop
        </span>
        <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 2rem; margin-top: 10px;">
            <?= !empty($q) ? 'Search Results for "' . htmlspecialchars($q) . '"' : 'Explore Products' ?>
            <span style="font-size: 1rem; color: var(--text-secondary); font-weight: normal;">(<?= $totalProducts ?> items found)</span>
        </h2>
    </div>

    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 40px; align-items: start;">
        
        <!-- SIDEBAR FILTERS FORM -->
        <form action="shop.php" method="GET" class="glass-card" style="padding: 30px; border: 1px solid var(--border); display: grid; gap: 24px; position: sticky; top: 100px; z-index: 10;">
            <!-- Keep search parameter -->
            <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
            
            <!-- Category Filter -->
            <div>
                <h4 style="font-family: var(--font-heading); font-weight: 700; font-size: 1rem; margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 8px;">Categories</h4>
                <div style="display: grid; gap: 10px; max-height: 200px; overflow-y: auto; padding-right: 5px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer; color: var(--text-primary);">
                        <input type="radio" name="category" value="" <?= empty($catSlug) ? 'checked' : '' ?> style="accent-color: var(--primary);">
                        All Categories
                    </label>
                    <?php foreach ($categories as $cat): ?>
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer; color: var(--text-primary);">
                            <input type="radio" name="category" value="<?= $cat['slug'] ?>" <?= $catSlug === $cat['slug'] ? 'checked' : '' ?> style="accent-color: var(--primary);">
                            <?= htmlspecialchars($cat['name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Price Filter -->
            <div>
                <h4 style="font-family: var(--font-heading); font-weight: 700; font-size: 1rem; margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 8px;">Price Range</h4>
                <div style="display: grid; gap: 10px;">
                    <div>
                        <label style="font-size: 0.75rem; color: var(--text-muted); display: block; margin-bottom: 4px;">Min Price (Rs.)</label>
                        <input type="number" name="min_price" value="<?= $minPrice ?>" style="width: 100%; padding: 8px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                    </div>
                    <div>
                        <label style="font-size: 0.75rem; color: var(--text-muted); display: block; margin-bottom: 4px;">Max Price (Rs.)</label>
                        <input type="number" name="max_price" value="<?= $maxPrice ?>" style="width: 100%; padding: 8px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                    </div>
                </div>
            </div>

            <!-- Sorting Filter -->
            <div>
                <h4 style="font-family: var(--font-heading); font-weight: 700; font-size: 1rem; margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 8px;">Sort By</h4>
                <select name="sort" style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; appearance: none; -webkit-appearance: none;">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?> style="background: var(--bg-secondary);">Newest Arrivals</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?> style="background: var(--bg-secondary);">Price: Low to High</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?> style="background: var(--bg-secondary);">Price: High to Low</option>
                    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?> style="background: var(--bg-secondary);">Top Rated</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; padding: 12px; font-weight: 700; font-size: 0.85rem;">
                <i class="fas fa-filter" style="margin-right: 6px;"></i> Apply Filters
            </button>
            
            <a href="shop.php" class="btn btn-outline btn-xs" style="text-align: center; border-color: transparent; color: var(--text-secondary);">
                Reset Filters
            </a>
        </form>

        <!-- PRODUCT LISTINGS GRID -->
        <div>
            <?php if (empty($products)): ?>
                <div class="glass-card" style="padding: 60px; text-align: center; border: 1px solid var(--border);">
                    <div style="font-size: 4rem; margin-bottom: 20px;">🔍</div>
                    <h3 style="font-family: var(--font-heading); font-weight: 700; font-size: 1.5rem; margin-bottom: 10px;">No Products Found</h3>
                    <p style="color: var(--text-secondary); max-width: 400px; margin: 0 auto 20px;">We couldn't find any products matching your active filters. Try resetting the filters or searching for something else.</p>
                    <a href="shop.php" class="btn btn-primary"><i class="fas fa-undo"></i> Reset Filters</a>
                </div>
            <?php else: ?>
                <div class="product-grid" style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 24px;">
                    <?php foreach ($products as $p): ?>
                        <?php include 'includes/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <!-- PAGINATION CONTROLS -->
                <?php if ($totalPages > 1): ?>
                    <div style="display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 40px;">
                        <?php if ($page > 1): ?>
                            <a href="shop.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="btn btn-outline btn-xs" style="padding: 10px 14px;"><i class="fas fa-chevron-left"></i> Prev</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="shop.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                               class="btn <?= $i === $page ? 'btn-primary' : 'btn-outline' ?> btn-xs" 
                               style="padding: 10px 14px; min-width: 38px; text-align: center;">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="shop.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="btn btn-outline btn-xs" style="padding: 10px 14px;">Next <i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
