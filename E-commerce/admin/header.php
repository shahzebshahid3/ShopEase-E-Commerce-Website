<?php
// ============================================================
// ShopEase— Admin Panel Sidebar Header
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$currentAdmin = getCurrentUser();
$unreadNotifCount = getUnreadNotifCount();
$activePage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Dashboard' ?> – ShopEase</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Icon Font -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body style="background: var(--bg-primary); color: var(--text-primary); min-height: 100vh;">

<input type="hidden" id="siteUrl" value="<?= SITE_URL ?>">
<input type="hidden" id="csrfToken" value="<?= csrfToken() ?>">

<div class="admin-layout">
    <!-- SIDEBAR -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-logo">
            <span style="font-size: 1.4rem;">🤖</span>
            <div class="sidebar-logo-text">ShopEase</div>
        </div>

        <nav class="sidebar-nav">
            <div class="sidebar-section-label">General</div>
            
            <a href="index.php" class="sidebar-link <?= $activePage === 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
            
            <a href="products.php" class="sidebar-link <?= $activePage === 'products.php' ? 'active' : '' ?>">
                <i class="fas fa-box"></i>
                <span>Products CRUD</span>
            </a>
            
            <a href="orders.php" class="sidebar-link <?= $activePage === 'orders.php' ? 'active' : '' ?>">
                <i class="fas fa-shopping-bag"></i>
                <span>Orders</span>
            </a>
            
            <a href="users.php" class="sidebar-link <?= $activePage === 'users.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>

            <div class="sidebar-section-label">AI & Operations</div>

            <a href="inventory.php" class="sidebar-link <?= $activePage === 'inventory.php' ? 'active' : '' ?>">
                <i class="fas fa-warehouse"></i>
                <span>Inventory Monitor</span>
            </a>
            
            <a href="analytics.php" class="sidebar-link <?= $activePage === 'analytics.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span>Sales Analytics</span>
            </a>
            
            <a href="coupons.php" class="sidebar-link <?= $activePage === 'coupons.php' ? 'active' : '' ?>">
                <i class="fas fa-tags"></i>
                <span>Coupons</span>
            </a>
            
            <a href="fraud.php" class="sidebar-link <?= $activePage === 'fraud.php' ? 'active' : '' ?>">
                <i class="fas fa-shield-halved"></i>
                <span>Fraud Detection</span>
            </a>
            
            <a href="reviews.php" class="sidebar-link <?= $activePage === 'reviews.php' ? 'active' : '' ?>">
                <i class="fas fa-star"></i>
                <span>Review Mod</span>
            </a>
            
            <a href="notifications.php" class="sidebar-link <?= $activePage === 'notifications.php' ? 'active' : '' ?>">
                <i class="fas fa-bell"></i>
                <span>Alerts Log</span>
                <?php if ($unreadNotifCount > 0): ?>
                    <span class="sidebar-badge" id="adminNotifBadge"><?= $unreadNotifCount ?></span>
                <?php endif; ?>
            </a>

            <div class="sidebar-section-label">System</div>
            
            <a href="../index.php" class="sidebar-link">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Store</span>
            </a>
            
            <a href="logout.php" class="sidebar-link" style="color: var(--danger);">
                <i class="fas fa-sign-out-alt"></i>
                <span>Sign Out</span>
            </a>
        </nav>
    </aside>

    <!-- MAIN MAIN WRAPPER -->
    <div class="admin-main">
        <!-- TOPBAR -->
        <header class="admin-topbar">
            <button id="sidebarToggle" class="btn btn-outline btn-xs" style="padding: 8px 12px; border-color: var(--border);">
                <i class="fas fa-bars"></i>
            </button>
            <div class="admin-topbar-title" style="flex-grow: 1;">
                <?= $pageTitle ?? 'Admin Panel' ?>
            </div>
            
            <!-- Real-time SSE alert status dot -->
            <div style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: var(--text-secondary);">
                <span class="live-dot"></span> Live Stream
            </div>

            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="font-size: 0.85rem; font-weight: 700; text-align: right; line-height: 1.2;">
                    <div><?= htmlspecialchars($currentAdmin['name']) ?></div>
                    <span style="font-size: 0.7rem; color: var(--text-muted); font-weight: normal;">Administrator</span>
                </div>
                <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; background: var(--bg-hover); border: 2px solid var(--primary);">
                    <?php if ($currentAdmin['avatar']): ?>
                        <img src="../<?= $currentAdmin['avatar'] ?>" alt="Admin Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <div style="width: 100%; height: 100%; display: grid; place-items: center; font-weight: 800; color: var(--primary); font-size: 0.95rem;">A</div>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- CONTENT MAIN -->
        <main class="admin-content">
