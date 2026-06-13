<?php
// ============================================================
// ShopEase AI — Global Header
// ============================================================
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$cartCount    = getCartCount($_SESSION['user_id'] ?? null);
$wishlistCount= getWishlistCount($_SESSION['user_id'] ?? null);
$currentUser  = getCurrentUser();
$csrfToken    = csrfToken();
$currentPage  = basename($_SERVER['PHP_SELF'], '.php');
$categories   = in_array($currentPage, ['index', 'shop']) ? ($categories ?? getCategories()) : [];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ShopEase AI – Pakistan's smartest e-commerce platform with AI recommendations, instant delivery tracking, and exclusive deals.">
    <meta name="keywords" content="online shopping, Pakistan, ecommerce, electronics, fashion, AI shopping">
    <meta name="theme-color" content="#6C63FF">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?>ShopEase AI</title>
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛒</text></svg>">
    <!-- CSS -->
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/animations.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?= isset($extraHead) ? $extraHead : '' ?>
</head>
<body>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Voice Search Modal -->
<div class="voice-modal-overlay" id="voiceModal">
    <div class="voice-modal">
        <div class="voice-animation" id="voiceAnimation"><i class="fas fa-microphone"></i></div>
        <h3 style="font-family:var(--font-heading);margin-bottom:8px">Voice Search</h3>
        <p id="voiceStatus" style="color:var(--text-secondary);font-size:.9rem">Tap to start listening...</p>
        <p id="voiceTranscript" style="color:var(--primary);font-weight:600;margin-top:8px;min-height:24px"></p>
        <button class="btn btn-ghost mt-6" onclick="closeVoiceModal()">Cancel</button>
    </div>
</div>

<!-- Navbar -->
<nav class="navbar" id="mainNav">
    <div class="navbar-inner">
        <!-- Logo -->
        <a href="<?= SITE_URL ?>/index.php" class="navbar-logo">
            <i class="fas fa-shopping-cart"></i>
            ShopEase AI
        </a>

        <!-- Search -->
        <div class="navbar-search" id="searchContainer">
            <input type="text" id="navSearch" placeholder="Search products, brands, categories..." 
                   autocomplete="off" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            <button class="search-btn" id="searchBtn" type="button"><i class="fas fa-search"></i></button>
            <!-- Live search dropdown -->
            <div class="search-dropdown" id="searchDropdown"></div>
        </div>

        <!-- Voice Search -->
        <button class="voice-btn" id="voiceBtn" title="Voice Search">
            <i class="fas fa-microphone"></i>
        </button>

        <!-- Nav links (desktop) -->
        <div class="navbar-nav" id="navbarNav">
            <a href="<?= SITE_URL ?>/shop.php" class="nav-link <?= $currentPage === 'shop' ? 'active' : '' ?>">
                <i class="fas fa-store"></i> Shop
            </a>

            <!-- Theme toggle -->
            <div class="theme-toggle" id="themeToggle" title="Toggle dark/light mode">
                <span class="theme-option active" id="darkOpt"><i class="fas fa-moon"></i></span>
                <span class="theme-option" id="lightOpt"><i class="fas fa-sun"></i></span>
            </div>

            <!-- Wishlist -->
            <a href="<?= SITE_URL ?>/wishlist.php" class="nav-icon-btn" title="Wishlist">
                <i class="fas fa-heart"></i>
                <?php if ($wishlistCount > 0): ?>
                    <span class="nav-badge" id="wishlistBadge"><?= $wishlistCount ?></span>
                <?php endif; ?>
            </a>

            <!-- Cart -->
            <a href="<?= SITE_URL ?>/cart.php" class="nav-icon-btn" title="Cart">
                <i class="fas fa-shopping-cart"></i>
                <span class="nav-badge" id="cartBadge" <?= $cartCount === 0 ? 'style="display:none"' : '' ?>><?= $cartCount ?></span>
            </a>

            <!-- User -->
            <?php if (isLoggedIn()): ?>
                <div class="user-dropdown" id="userDropdown">
                    <div class="user-avatar-btn" id="userAvatarBtn">
                        <?php if ($currentUser['avatar']): ?>
                            <img src="<?= htmlspecialchars($currentUser['avatar']) ?>" alt="Avatar">
                        <?php else: ?>
                            <div class="avatar-placeholder"><?= strtoupper(substr($currentUser['name'], 0, 1)) ?></div>
                        <?php endif; ?>
                        <span><?= htmlspecialchars(explode(' ', $currentUser['name'])[0]) ?></span>
                        <i class="fas fa-chevron-down" style="font-size:.7rem;color:var(--text-muted)"></i>
                    </div>
                    <div class="dropdown-menu" id="userMenu">
                        <div style="padding:10px 12px;border-bottom:1px solid var(--border);margin-bottom:4px">
                            <div style="font-weight:700;font-size:.875rem"><?= htmlspecialchars($currentUser['name']) ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($currentUser['email']) ?></div>
                            <div style="font-size:.72rem;color:var(--primary);margin-top:2px"><i class="fas fa-star"></i> <?= number_format($currentUser['loyalty_points'] ?? 0) ?> pts</div>
                        </div>
                        <a href="<?= SITE_URL ?>/profile.php" class="dropdown-item"><i class="fas fa-user"></i> My Profile</a>
                        <a href="<?= SITE_URL ?>/order-history.php" class="dropdown-item"><i class="fas fa-box"></i> My Orders</a>
                        <a href="<?= SITE_URL ?>/wishlist.php" class="dropdown-item"><i class="fas fa-heart"></i> Wishlist</a>
                        <?php if (isAdmin()): ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= SITE_URL ?>/admin/index.php" class="dropdown-item"><i class="fas fa-tachometer-alt"></i> Admin Panel</a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a href="<?= SITE_URL ?>/logout.php" class="dropdown-item" style="color:var(--danger)">
                            <i class="fas fa-sign-out-alt" style="color:var(--danger)"></i> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/login.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            <?php endif; ?>
        </div>

        <!-- Hamburger -->
        <button class="hamburger" id="hamburger" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
    </div>

    <!-- Category strip below nav (only on home/shop) -->
    <?php if (in_array($currentPage, ['index', 'shop'])): ?>
    <div style="border-top:1px solid var(--border);background:var(--bg-secondary)">
        <div class="container">
            <?php
    // Updated category navigation using 'category' parameter for consistency with shop.php
?>
<div class="category-scroll" style="padding:10px 0">
    <a href="<?php echo SITE_URL; ?>/shop.php" class="category-chip <?php echo !isset($_GET['category']) ? 'active' : '' ?>" style="padding:8px 14px;min-width:auto">
        <i class="fas fa-th-large"></i><span>All</span>
    </a>
    <?php foreach ($categories as $cat): ?>
        <a href="<?php echo SITE_URL; ?>/shop.php?category=<?php echo $cat['slug']; ?>" class="category-chip <?php echo (isset($_GET['category']) && $_GET['category'] === $cat['slug']) ? 'active' : '' ?>" style="padding:8px 14px;min-width:auto">
            <i class="<?php echo $cat['icon']; ?>"></i>
            <span><?php echo htmlspecialchars($cat['name']); ?></span>
        </a>
    <?php endforeach; ?>
</div>        </div>
        </div>
    </div>
    <?php endif; ?>
</nav>

<div class="page-wrapper">
<input type="hidden" id="siteUrl" value="<?= SITE_URL ?>">
<input type="hidden" id="csrfToken" value="<?= $csrfToken ?>">
<input type="hidden" id="userId" value="<?= $_SESSION['user_id'] ?? '' ?>">
