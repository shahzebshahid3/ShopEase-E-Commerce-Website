<?php
// ============================================================
// ShopEase  — Home Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle    = 'Home – Next-Gen AI Shopping';
$featured     = getFeaturedProducts(8);
$categories   = getCategories();
$recommendations = getAIRecommendations($_SESSION['user_id'] ?? null, 6);

// New arrivals
$newArrivals = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.created_at DESC LIMIT 8")->fetchAll();

// Top rated
$topRated = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.rating_avg DESC LIMIT 6")->fetchAll();

include 'includes/header.php';
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="hero-overlay"></div>
    <div class="container" style="position:relative;z-index:1;width:100%">
        <div class="hero-content">
            <div class="hero-badge"><i class="fas fa-bolt"></i> Next-Gen Shopping Experience</div>
            <h1 class="hero-title">
                <span>Shop Easily with</span>
                <span>ShopEase</span>
            </h1>
            <p class="hero-text">
                Discover personalized product recommendations, real-time deals, and lightning-fast delivery — all powered by cutting-edge AI technology. Your perfect shopping experience starts here.
            </p>
            <div class="hero-actions">
                <a href="shop.php" class="btn btn-primary btn-xl">
                    <i class="fas fa-store"></i> Shop Now
                </a>
                <a href="presentation.php" class="btn btn-outline btn-xl" style="color:#fff;border-color:rgba(255,255,255,.3)">
                    <i class="fas fa-play"></i> See Features
                </a>
            </div>
            <div class="hero-stats">
                <div>
                    <div class="hero-stat-num">50K+</div>
                    <div class="hero-stat-label">Products</div>
                </div>
                <div>
                    <div class="hero-stat-num">200K+</div>
                    <div class="hero-stat-label">Happy Customers</div>
                </div>
                <div>
                    <div class="hero-stat-num">99.9%</div>
                    <div class="hero-stat-label">Satisfaction Rate</div>
                </div>
            </div>
        </div>
        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=700&q=80" alt="Shopping Hero">
        </div>
    </div>
</section>

<!-- FEATURES STRIP -->
<section style="background:var(--bg-secondary);border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
    <div class="container">
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0">
            <?php foreach ([
                ['fa-truck-fast','Free Delivery','On orders over Rs. 2,000'],
                ['fa-rotate-left','Easy Returns','30-day hassle-free returns'],
                ['fa-shield-halved','Secure Payment','100% secure & encrypted'],
                ['fa-headset','24/7 Support','AI + Human support'],
            ] as $f): ?>
            <div style="display:flex;align-items:center;gap:14px;padding:20px 24px;border-right:1px solid var(--border)">
                <div style="width:44px;height:44px;background:rgba(108,99,255,.15);border-radius:var(--radius);display:grid;place-items:center;font-size:1.1rem;color:var(--primary);flex-shrink:0">
                    <i class="fas <?= $f[0] ?>"></i>
                </div>
                <div>
                    <div style="font-weight:700;font-size:.9rem"><?= $f[1] ?></div>
                    <div style="font-size:.75rem;color:var(--text-muted)"><?= $f[2] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="section">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <h2 class="section-title">⭐ Featured Products</h2>
                <p class="section-subtitle" style="margin:0">Hand-picked top picks for you</p>
            </div>
            <a href="shop.php?featured=1" class="btn btn-outline btn-sm">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $i => $p): ?>
            <?php include 'includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- AI RECOMMENDATIONS BANNER -->
<?php if (!empty($recommendations)): ?>
<section style="background:var(--bg-secondary);padding:60px 0;border-top:1px solid var(--border)">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                    <span style="background:var(--grad-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;font-weight:800;font-size:.85rem;text-transform:uppercase;letter-spacing:1px">🤖 AI Powered</span>
                </div>
                <h2 class="section-title">Recommended For You</h2>
                <p class="section-subtitle" style="margin:0">Personalized picks based on your browsing</p>
            </div>
            <a href="shop.php" class="btn btn-outline btn-sm">Explore More <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="product-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
            <?php foreach ($recommendations as $p): ?>
            <?php include 'includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- PROMO BANNER -->
<section class="section-sm">
    <div class="container">
        <div style="background:var(--grad-hero);border-radius:var(--radius-xl);padding:60px 48px;display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:center;position:relative;overflow:hidden;border:1px solid rgba(108,99,255,.3)" class="reveal">
            <div style="position:absolute;inset:0;background:radial-gradient(ellipse at 20% 50%,rgba(108,99,255,.4) 0%,transparent 60%)"></div>
            <div style="position:relative;z-index:1">
                <div style="background:rgba(255,217,61,.2);border:1px solid rgba(255,217,61,.4);color:var(--accent);padding:4px 12px;border-radius:var(--radius-pill);font-size:.8rem;font-weight:700;display:inline-flex;margin-bottom:16px">🎉 LIMITED OFFER</div>
                <h2 style="font-family:var(--font-heading);font-size:2.2rem;font-weight:800;color:#fff;margin-bottom:12px;line-height:1.2">Get 20% OFF Your First Order!</h2>
                <p style="color:rgba(255,255,255,.75);margin-bottom:24px">Use code <strong style="color:var(--accent);font-family:monospace;font-size:1.1rem">WELCOME20</strong> at checkout. Valid for new customers only.</p>
                <a href="shop.php" class="btn btn-primary btn-lg"><i class="fas fa-shopping-bag"></i> Shop Now & Save</a>
            </div>
            <div style="position:relative;z-index:1;text-align:center">
                <div style="font-size:6rem;line-height:1">🛍️</div>
                <div style="font-family:var(--font-heading);font-size:3rem;font-weight:900;color:var(--accent);margin-top:8px">20% OFF</div>
            </div>
        </div>
    </div>
</section>

<!-- NEW ARRIVALS -->
<section class="section">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <h2 class="section-title">🆕 New Arrivals</h2>
                <p class="section-subtitle" style="margin:0">Fresh products just landed</p>
            </div>
            <a href="shop.php?sort=newest" class="btn btn-outline btn-sm">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="product-grid">
            <?php foreach ($newArrivals as $p): ?>
            <?php include 'includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- TOP RATED -->
<section style="background:var(--bg-secondary);padding:80px 0;border-top:1px solid var(--border)">
    <div class="container">
        <div class="section-header reveal">
            <div>
                <h2 class="section-title">🏆 Top Rated</h2>
                <p class="section-subtitle" style="margin:0">Loved by thousands of customers</p>
            </div>
        </div>
        <div class="product-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
            <?php foreach ($topRated as $p): ?>
            <?php include 'includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- WHY SHOPEASE -->
<section class="section">
    <div class="container">
        <div class="text-center reveal" style="margin-bottom:48px">
            <h2 class="section-title">Why ShopEase AI?</h2>
            <p style="color:var(--text-secondary);max-width:500px;margin:0 auto">Built with cutting-edge AI technology to redefine your shopping experience in Pakistan</p>
        </div>
        <div class="grid-3">
            <?php foreach ([
                ['🤖','AI Recommendations','Our machine learning engine analyzes your preferences to suggest products you\'ll love, increasing discovery by 3x.'],
                ['🔒','Bank-Grade Security','256-bit encryption, fraud detection, and two-factor authentication keep your account and payments safe.'],
                ['📊','Smart Analytics','Real-time inventory tracking, demand forecasting, and sales insights for smarter business decisions.'],
                ['🚚','Smart Delivery','AI-powered routing and real-time tracking with estimated delivery dates accurate to ±1 day.'],
                ['💎','Loyalty Rewards','Earn points on every purchase, redeem for discounts, and unlock exclusive member benefits.'],
                ['🗣️','Voice & AI Search','Search by voice or describe what you want in natural language — our AI understands you.'],
            ] as $i => $f): ?>
            <div class="glass-card reveal reveal-delay-<?= ($i % 3) + 1 ?>" style="padding:28px">
                <div style="font-size:2rem;margin-bottom:14px"><?= $f[0] ?></div>
                <h3 style="font-size:1rem;font-weight:700;margin-bottom:8px"><?= $f[1] ?></h3>
                <p style="font-size:.875rem;color:var(--text-secondary);line-height:1.7"><?= $f[2] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
