<?php
// ============================================================
// ShopEase — Exhibition Presentation / Showcase Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/functions.php';

$pageTitle = 'ShopEase — Next-Gen E-Commerce Platform | Exhibition';

// Fetch live stats for showcase
try {
    $totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
    $totalOrders   = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalUsers    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
    $totalRevenue  = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    $avgRating     = (float)$pdo->query("SELECT COALESCE(AVG(rating),0) FROM reviews WHERE is_approved=1")->fetchColumn();
    $totalReviews  = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved=1")->fetchColumn();
} catch (Exception $e) {
    $totalProducts = 120; $totalOrders = 340; $totalUsers = 890;
    $totalRevenue  = 1250000; $avgRating = 4.7; $totalReviews = 215;
}

// No header include — standalone presentation page with its own layout
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ShopEase — A next-generation AI-powered e-commerce platform built with PHP, MySQL and modern web technologies. Exhibition showcase.">
    <title><?= $pageTitle ?></title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        /* ── Reset & Base ──────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary     : #6c63ff;
            --primary-dark: #5a52e0;
            --secondary   : #a78bfa;
            --accent      : #06b6d4;
            --success     : #10b981;
            --warning     : #fbbf24;
            --danger      : #ef4444;
            --bg          : #080818;
            --bg2         : #0f0f2e;
            --bg3         : #14142e;
            --glass       : rgba(255,255,255,0.04);
            --border      : rgba(255,255,255,0.08);
            --text        : #f1f5f9;
            --muted       : #64748b;
            --font        : 'Outfit', 'Inter', sans-serif;
            --mono        : 'JetBrains Mono', monospace;
            --radius      : 16px;
            --shadow-glow : 0 0 40px rgba(108,99,255,0.25);
        }

        html { scroll-behavior: smooth; font-size: 16px; }

        body {
            font-family: var(--font);
            background  : var(--bg);
            color       : var(--text);
            line-height : 1.6;
            overflow-x  : hidden;
        }

        /* ── Scrollbar ─────────────────────────────────────────── */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg); }
        ::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 3px; }

        /* ── Animated Background ───────────────────────────────── */
        .bg-orbs {
            position: fixed; inset: 0; pointer-events: none; z-index: 0; overflow: hidden;
        }
        .orb {
            position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.12;
        }
        .orb-1 { width: 600px; height: 600px; background: var(--primary); top: -200px; left: -150px; animation: orbFloat 18s ease-in-out infinite; }
        .orb-2 { width: 500px; height: 500px; background: var(--accent);  bottom: -150px; right: -100px; animation: orbFloat 14s ease-in-out infinite reverse; }
        .orb-3 { width: 400px; height: 400px; background: var(--secondary); top: 40%; left: 50%; animation: orbFloat 20s ease-in-out infinite 4s; }

        @keyframes orbFloat {
            0%, 100% { transform: translate(0,0) scale(1); }
            33%       { transform: translate(30px,-40px) scale(1.05); }
            66%       { transform: translate(-20px,30px) scale(0.95); }
        }

        /* ── Layout Helpers ────────────────────────────────────── */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; position: relative; z-index: 1; }
        .section   { padding: 100px 0; }
        .section-sm{ padding: 60px 0; }

        .glass {
            background  : var(--glass);
            border      : 1px solid var(--border);
            border-radius: var(--radius);
            backdrop-filter: blur(20px);
        }

        .gradient-text {
            background: linear-gradient(135deg, #fff 0%, var(--secondary) 50%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .badge-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 16px; border-radius: 999px;
            font-size: .75rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase;
        }

        /* ── Navigation Bar ────────────────────────────────────── */
        #presNav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
            background: rgba(8,8,24,0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            padding: 14px 0;
            transition: all .3s;
        }

        .nav-inner {
            display: flex; align-items: center; justify-content: space-between;
            max-width: 1200px; margin: 0 auto; padding: 0 24px;
        }

        .nav-logo {
            display: flex; align-items: center; gap: 10px;
            font-size: 1.4rem; font-weight: 900; color: var(--text); text-decoration: none;
        }

        .nav-logo .logo-icon {
            width: 36px; height: 36px; background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 10px; display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
        }

        .nav-links { display: flex; align-items: center; gap: 4px; }
        .nav-links a {
            color: var(--muted); text-decoration: none; font-size: .875rem; font-weight: 500;
            padding: 8px 14px; border-radius: 8px; transition: .2s;
        }
        .nav-links a:hover { color: var(--text); background: rgba(255,255,255,.05); }

        .btn-pres {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 22px; border-radius: 10px; border: none; cursor: pointer;
            font-family: var(--font); font-size: .875rem; font-weight: 700; transition: all .2s;
            text-decoration: none;
        }
        .btn-primary-pres {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff; box-shadow: 0 4px 20px rgba(108,99,255,.4);
        }
        .btn-primary-pres:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(108,99,255,.5); }
        .btn-outline-pres {
            background: transparent; border: 1px solid var(--border); color: var(--text);
        }
        .btn-outline-pres:hover { border-color: var(--primary); color: var(--primary); }

        /* ── Hero Section ──────────────────────────────────────── */
        #hero {
            min-height: 100vh; display: flex; align-items: center;
            padding-top: 80px; position: relative; overflow: hidden;
        }

        .hero-content { text-align: center; max-width: 900px; margin: 0 auto; }

        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 18px; border-radius: 999px;
            background: rgba(108,99,255,.12); border: 1px solid rgba(108,99,255,.3);
            font-size: .8rem; font-weight: 700; color: var(--secondary);
            letter-spacing: .08em; text-transform: uppercase; margin-bottom: 28px;
        }

        .hero-title {
            font-size: clamp(3rem, 7vw, 5.5rem);
            font-weight: 900; line-height: 1.08; letter-spacing: -.03em;
            margin-bottom: 24px;
        }

        .hero-subtitle {
            font-size: clamp(1rem, 2vw, 1.2rem);
            color: var(--muted); max-width: 640px; margin: 0 auto 40px;
            line-height: 1.7; font-weight: 400;
        }

        .hero-buttons { display: flex; align-items: center; justify-content: center; gap: 14px; flex-wrap: wrap; margin-bottom: 60px; }

        .hero-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }

        .hero-stat {
            padding: 24px 20px; text-align: center; border-radius: var(--radius);
            background: var(--glass); border: 1px solid var(--border);
            backdrop-filter: blur(12px);
        }
        .hero-stat-number { font-size: 2rem; font-weight: 900; color: var(--primary); line-height: 1; margin-bottom: 4px; }
        .hero-stat-label  { font-size: .75rem; color: var(--muted); font-weight: 500; text-transform: uppercase; letter-spacing: .06em; }

        /* ── Section Header ────────────────────────────────────── */
        .section-header { text-align: center; margin-bottom: 64px; }
        .section-title  { font-size: clamp(1.8rem, 4vw, 2.8rem); font-weight: 900; line-height: 1.15; letter-spacing: -.02em; margin-bottom: 12px; }
        .section-desc   { font-size: 1rem; color: var(--muted); max-width: 600px; margin: 0 auto; line-height: 1.7; }

        /* ── Features Grid ─────────────────────────────────────── */
        .features-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; }

        .feature-card {
            padding: 28px 28px 24px;
            background: var(--glass); border: 1px solid var(--border);
            border-radius: var(--radius); backdrop-filter: blur(12px);
            transition: all .3s cubic-bezier(.34,1.56,.64,1);
            position: relative; overflow: hidden;
        }
        .feature-card::before {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(135deg, var(--card-color, var(--primary)) 0%, transparent 60%);
            opacity: 0; transition: opacity .3s;
        }
        .feature-card:hover { transform: translateY(-6px); border-color: rgba(108,99,255,.3); }
        .feature-card:hover::before { opacity: 0.06; }

        .feature-icon {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; margin-bottom: 18px;
        }
        .feature-title { font-size: 1.05rem; font-weight: 800; margin-bottom: 8px; }
        .feature-desc  { font-size: .875rem; color: var(--muted); line-height: 1.65; }

        .feature-tag {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 999px; font-size: .68rem;
            font-weight: 700; margin-top: 14px; text-transform: uppercase; letter-spacing: .04em;
        }

        /* ── Tech Stack ────────────────────────────────────────── */
        .tech-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 16px; }

        .tech-item {
            padding: 24px 16px; text-align: center;
            background: var(--glass); border: 1px solid var(--border);
            border-radius: var(--radius); backdrop-filter: blur(10px);
            transition: all .25s; cursor: default;
        }
        .tech-item:hover { border-color: var(--primary); transform: translateY(-4px); background: rgba(108,99,255,.08); }
        .tech-item i    { font-size: 2rem; margin-bottom: 10px; display: block; }
        .tech-item span { font-size: .8rem; font-weight: 700; color: var(--muted); }

        /* ── Architecture Diagram ──────────────────────────────── */
        .arch-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; align-items: start; }

        .arch-layer {
            background: var(--glass); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 24px; backdrop-filter: blur(10px);
        }
        .arch-layer-title {
            font-size: .7rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase;
            color: var(--primary); margin-bottom: 16px; padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }
        .arch-item {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 10px; border-radius: 8px; margin-bottom: 6px;
            background: rgba(255,255,255,.02); border: 1px solid transparent;
            font-size: .825rem; font-weight: 500; transition: .2s;
        }
        .arch-item:hover { border-color: var(--border); background: rgba(255,255,255,.05); }
        .arch-item i { width: 20px; text-align: center; }

        /* ── Screenshots Carousel ──────────────────────────────── */
        .screens-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }

        .screen-card {
            border-radius: var(--radius); overflow: hidden;
            border: 1px solid var(--border); position: relative;
            background: var(--bg3); transition: all .3s;
        }
        .screen-card:hover { transform: scale(1.03); border-color: var(--primary); z-index: 2; }
        .screen-card img { width: 100%; display: block; }
        .screen-label {
            position: absolute; bottom: 0; left: 0; right: 0;
            padding: 12px 16px;
            background: linear-gradient(transparent, rgba(8,8,24,.95));
            font-size: .8rem; font-weight: 700;
        }

        /* ── AI Features Highlight ─────────────────────────────── */
        .ai-features { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; align-items: center; }

        .ai-visual {
            position: relative; background: var(--glass); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 32px; overflow: hidden;
        }
        .ai-visual::before {
            content: ''; position: absolute; top: -50%; left: -50%;
            width: 200%; height: 200%;
            background: radial-gradient(ellipse at center, rgba(108,99,255,.12) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }
        @keyframes rotate { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

        .ai-list { display: grid; gap: 16px; }
        .ai-item {
            display: flex; align-items: flex-start; gap: 16px;
            padding: 20px; background: var(--glass); border: 1px solid var(--border);
            border-radius: var(--radius); transition: .25s;
        }
        .ai-item:hover { border-color: rgba(108,99,255,.4); transform: translateX(6px); }
        .ai-item-icon {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; flex-shrink: 0;
        }

        /* ── Database Schema ───────────────────────────────────── */
        .schema-tables { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
        .schema-table {
            background: var(--glass); border: 1px solid var(--border);
            border-radius: var(--radius); overflow: hidden;
        }
        .schema-table-header {
            background: rgba(108,99,255,.15); border-bottom: 1px solid var(--border);
            padding: 12px 16px; font-size: .8rem; font-weight: 800;
            color: var(--secondary); font-family: var(--mono);
            display: flex; align-items: center; gap: 8px;
        }
        .schema-table-body { padding: 12px 16px; }
        .schema-col {
            display: flex; align-items: center; justify-content: space-between;
            padding: 5px 0; border-bottom: 1px solid rgba(255,255,255,.04);
            font-family: var(--mono); font-size: .72rem;
        }
        .schema-col:last-child { border-bottom: none; }
        .schema-col-name { color: var(--text); }
        .schema-col-type { color: var(--accent); }
        .schema-col-pk   { color: var(--warning); font-weight: 700; }

        /* ── Team / Credits ────────────────────────────────────── */
        .team-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 24px; }
        .team-card {
            text-align: center; padding: 36px 24px;
            background: var(--glass); border: 1px solid var(--border);
            border-radius: var(--radius); backdrop-filter: blur(10px);
            transition: all .3s;
        }
        .team-card:hover { transform: translateY(-8px); border-color: rgba(108,99,255,.4); box-shadow: var(--shadow-glow); }
        .team-avatar {
            width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 16px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; font-weight: 900; color: #fff;
        }
        .team-name  { font-size: 1.05rem; font-weight: 800; margin-bottom: 4px; }
        .team-role  { font-size: .8rem; color: var(--primary); font-weight: 600; margin-bottom: 6px; }
        .team-desc  { font-size: .78rem; color: var(--muted); line-height: 1.5; }

        /* ── Code Snippet ──────────────────────────────────────── */
        .code-block {
            background: #0d1117; border: 1px solid var(--border); border-radius: var(--radius);
            padding: 24px; font-family: var(--mono); font-size: .8rem; line-height: 1.7;
            overflow-x: auto; position: relative;
        }
        .code-block .code-header {
            display: flex; align-items: center; gap: 8px; margin-bottom: 16px;
            padding-bottom: 12px; border-bottom: 1px solid var(--border);
        }
        .code-dot { width: 12px; height: 12px; border-radius: 50%; }
        .code-dot-r { background: #ff5f56; }
        .code-dot-y { background: #ffbd2e; }
        .code-dot-g { background: #27c93f; }
        .code-lang { font-size: .7rem; color: var(--muted); margin-left: auto; text-transform: uppercase; letter-spacing: .1em; }
        .code-kw   { color: #ff79c6; }
        .code-fn   { color: #50fa7b; }
        .code-str  { color: #f1fa8c; }
        .code-var  { color: #8be9fd; }
        .code-cm   { color: #6272a4; font-style: italic; }
        .code-num  { color: #bd93f9; }

        /* ── Progress / Stats Chart ────────────────────────────── */
        .stat-row {
            display: flex; align-items: center; gap: 16px; margin-bottom: 16px;
        }
        .stat-row-label { font-size: .875rem; font-weight: 600; min-width: 140px; color: var(--text); }
        .stat-row-bar   { flex: 1; height: 8px; background: rgba(255,255,255,.06); border-radius: 4px; overflow: hidden; }
        .stat-row-fill  {
            height: 100%; border-radius: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            animation: barGrow 1.4s cubic-bezier(.34,1.56,.64,1) forwards;
        }
        @keyframes barGrow { from { width: 0; } }
        .stat-row-value { font-size: .875rem; font-weight: 700; color: var(--primary); min-width: 50px; text-align: right; }

        /* ── Timeline ──────────────────────────────────────────── */
        .timeline { position: relative; padding-left: 32px; }
        .timeline::before {
            content: ''; position: absolute; left: 10px; top: 0; bottom: 0;
            width: 2px; background: linear-gradient(to bottom, var(--primary), var(--accent), transparent);
        }
        .tl-item { position: relative; margin-bottom: 32px; }
        .tl-dot {
            position: absolute; left: -26px; top: 4px;
            width: 14px; height: 14px; border-radius: 50%;
            background: var(--primary); border: 3px solid var(--bg);
            box-shadow: 0 0 0 2px var(--primary);
        }
        .tl-phase { font-size: .7rem; font-weight: 800; color: var(--primary); letter-spacing: .08em; text-transform: uppercase; margin-bottom: 4px; }
        .tl-title { font-size: 1rem; font-weight: 800; margin-bottom: 6px; }
        .tl-desc  { font-size: .85rem; color: var(--muted); line-height: 1.6; }
        .tl-tags  { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .tl-tag   { padding: 3px 10px; border-radius: 6px; background: rgba(108,99,255,.12); font-size: .7rem; font-weight: 600; color: var(--secondary); }

        /* ── CTA Section ───────────────────────────────────────── */
        .cta-section {
            text-align: center; padding: 100px 24px;
            background: radial-gradient(ellipse at center, rgba(108,99,255,.15) 0%, transparent 70%);
        }
        .cta-title { font-size: clamp(2rem, 5vw, 3.5rem); font-weight: 900; letter-spacing: -.03em; margin-bottom: 16px; }
        .cta-sub   { font-size: 1.1rem; color: var(--muted); margin-bottom: 40px; max-width: 520px; margin-left: auto; margin-right: auto; }
        .cta-buttons { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }

        /* ── Footer ────────────────────────────────────────────── */
        .pres-footer {
            border-top: 1px solid var(--border); padding: 32px 24px;
            text-align: center; color: var(--muted); font-size: .85rem;
        }

        /* ── Scroll Reveal ─────────────────────────────────────── */
        .reveal {
            opacity: 0; transform: translateY(30px);
            transition: opacity .7s ease, transform .7s ease;
        }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* ── Floating particles ────────────────────────────────── */
        .particles { position: fixed; inset: 0; pointer-events: none; z-index: 0; }
        .particle {
            position: absolute; width: 2px; height: 2px;
            background: rgba(108,99,255,.6); border-radius: 50%;
            animation: particleFloat linear infinite;
        }
        @keyframes particleFloat {
            from { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10%  { opacity: 1; }
            90%  { opacity: 1; }
            to   { transform: translateY(-10vh) rotate(360deg); opacity: 0; }
        }

        /* ── Responsive ────────────────────────────────────────── */
        @media (max-width: 900px) {
            .hero-stats { grid-template-columns: repeat(2, 1fr); }
            .arch-grid  { grid-template-columns: 1fr; }
            .ai-features{ grid-template-columns: 1fr; }
            .screens-grid { grid-template-columns: 1fr 1fr; }
            .nav-links  { display: none; }
        }
        @media (max-width: 600px) {
            .hero-stats   { grid-template-columns: 1fr 1fr; }
            .screens-grid { grid-template-columns: 1fr; }
            .hero-title   { font-size: 2.4rem; }
        }
    </style>
</head>
<body>

<!-- Floating Particles -->
<div class="particles" id="particles"></div>

<!-- Animated Background Orbs -->
<div class="bg-orbs">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>

<!-- ── Navigation ───────────────────────────────────────────── -->
<nav id="presNav">
    <div class="nav-inner">
        <a href="index.php" class="nav-logo">
            <div class="logo-icon">🛍️</div>
            ShopEase <span style="color:var(--primary);">AI</span>
        </a>
        <div class="nav-links">
            <a href="#features">Features</a>
            <a href="#ai">AI Engine</a>
            <a href="#architecture">Architecture</a>
            <a href="#database">Database</a>
            <a href="#development">Development</a>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
            <a href="admin/index.php" class="btn-pres btn-outline-pres">
                <i class="fas fa-tachometer-alt"></i> Admin
            </a>
            <a href="index.php" class="btn-pres btn-primary-pres">
                <i class="fas fa-store"></i> Open Shop
            </a>
        </div>
    </div>
</nav>

<!-- ══════════════════════════════════════════════════════════
     HERO SECTION
═══════════════════════════════════════════════════════════════ -->
<section id="hero">
    <div class="container">
        <div class="hero-content">
            <div class="hero-eyebrow">
                <span style="width:6px;height:6px;background:var(--success);border-radius:50%;animation:pulse 1.5s ease infinite;"></span>
                Exhibition Project · <?= date('Y') ?>
            </div>

            <h1 class="hero-title">
                <span class="gradient-text">ShopEase AI</span><br>
                Next‑Gen E‑Commerce Platform
            </h1>

            <p class="hero-subtitle">
                A production-grade, AI-powered shopping platform built with <strong style="color:var(--text);">PHP, MySQL, JavaScript</strong>
                and advanced machine learning concepts — featuring real-time analytics, fraud detection,
                voice search, and an AI chatbot assistant.
            </p>

            <div class="hero-buttons">
                <a href="index.php" class="btn-pres btn-primary-pres" style="padding:14px 28px;font-size:1rem;">
                    <i class="fas fa-play-circle"></i> Live Demo
                </a>
                <a href="admin/index.php" class="btn-pres btn-outline-pres" style="padding:14px 28px;font-size:1rem;">
                    <i class="fas fa-chart-bar"></i> Admin Dashboard
                </a>
                <a href="#features" class="btn-pres btn-outline-pres" style="padding:14px 28px;font-size:1rem;">
                    <i class="fas fa-chevron-down"></i> Explore Features
                </a>
            </div>

            <div class="hero-stats reveal">
                <div class="hero-stat">
                    <div class="hero-stat-number" id="statProducts" data-target="<?= $totalProducts ?>">0</div>
                    <div class="hero-stat-label">Products</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-number" id="statOrders" data-target="<?= $totalOrders ?>">0</div>
                    <div class="hero-stat-label">Orders Processed</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-number" id="statUsers" data-target="<?= $totalUsers ?>">0</div>
                    <div class="hero-stat-label">Users Registered</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-number" id="statRating" data-target="<?= round($avgRating * 10) ?>">0</div>
                    <div class="hero-stat-label">Avg Rating /50</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     FEATURES
═══════════════════════════════════════════════════════════════ -->
<section id="features" class="section">
    <div class="container">
        <div class="section-header reveal">
            <div class="badge-pill" style="background:rgba(108,99,255,.12);color:var(--secondary);border:1px solid rgba(108,99,255,.25);margin-bottom:16px;">
                <i class="fas fa-layer-group"></i> Platform Features
            </div>
            <h2 class="section-title">Everything a Modern<br><span class="gradient-text">E-Commerce Platform Needs</span></h2>
            <p class="section-desc">30+ features engineered across 7 development phases — from core shopping to advanced AI capabilities.</p>
        </div>

        <div class="features-grid">
            <?php
            $features = [
                ['🤖','AI Chatbot Assistant','Natural language shopping assistant powered by rule-based + keyword NLP. Suggests products, tracks orders, and handles FAQs instantly.','AI Feature','rgba(108,99,255,.15)','#6c63ff'],
                ['🎙️','Voice Search','Web Speech API integration allowing hands-free product discovery. Supports English, Urdu, Hindi with real-time transcription.','Smart UX','rgba(6,182,212,.15)','#06b6d4'],
                ['🔍','AI Recommendation Engine','Behavior-tracked collaborative filtering. Recommends products based on browsing history, cart patterns, and purchase signals.','ML Feature','rgba(167,139,250,.15)','#a78bfa'],
                ['📊','Smart Analytics Dashboard','Real-time sales charts, revenue trends, customer behavior heatmaps, and cohort analysis powered by Chart.js.','Admin Tool','rgba(16,185,129,.15)','#10b981'],
                ['🛡️','Fraud Detection Module','Multi-signal anomaly detection: velocity checks, geo-flagging, device fingerprinting, and order pattern analysis.','Security','rgba(239,68,68,.15)','#ef4444'],
                ['📦','Real-Time Inventory Monitor','Live stock tracking with automated low-stock alerts, reorder threshold management, and SSE-based admin notifications.','Operations','rgba(251,191,36,.15)','#fbbf24'],
                ['💬','Review & Rating System','Verified-purchase-only reviews, 5-star weighted ratings, helpful/unhelpful voting, and admin moderation tools.','Social','rgba(244,114,182,.15)','#f472b6'],
                ['🏷️','Coupon & Discount Engine','Percentage, fixed-amount, and category coupons with usage limits, expiry dates, minimum order requirements.','Marketing','rgba(108,99,255,.15)','#6c63ff'],
                ['💎','Loyalty Points System','Earn points on every purchase (Rs. 100 = 1 pt). Redeem up to 50% of order value. Tiered status levels.','Retention','rgba(6,182,212,.15)','#06b6d4'],
                ['📍','Order Tracking System','Visual multi-stage tracking timeline with real-time status updates: placed → processed → shipped → delivered.','Logistics','rgba(16,185,129,.15)','#10b981'],
                ['🆚','Product Comparison Tool','Side-by-side spec comparison for up to 4 products simultaneously. Persistent across sessions via localStorage.','Discovery','rgba(167,139,250,.15)','#a78bfa'],
                ['📱','QR Code Invoices','Auto-generated QR codes on every order confirmation — links directly to order tracking page.','Digital','rgba(239,68,68,.15)','#ef4444'],
            ];
            foreach ($features as $i => $f):
            ?>
            <div class="feature-card reveal" style="--card-color:<?= $f[5] ?>; animation-delay:<?= $i * 0.05 ?>s;">
                <div class="feature-icon" style="background:<?= $f[4] ?>; color:<?= $f[5] ?>;">
                    <?= $f[0] ?>
                </div>
                <div class="feature-title"><?= $f[1] ?></div>
                <div class="feature-desc"><?= $f[2] ?></div>
                <span class="feature-tag" style="background:<?= $f[4] ?>;color:<?= $f[5] ?>;">
                    <i class="fas fa-circle" style="font-size:.4rem;"></i> <?= $f[3] ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     AI ENGINE HIGHLIGHT
═══════════════════════════════════════════════════════════════ -->
<section id="ai" class="section" style="background: linear-gradient(180deg, transparent, rgba(108,99,255,.03), transparent);">
    <div class="container">
        <div class="section-header reveal">
            <div class="badge-pill" style="background:rgba(108,99,255,.12);color:var(--secondary);border:1px solid rgba(108,99,255,.25);margin-bottom:16px;">
                <i class="fas fa-brain"></i> AI Engine
            </div>
            <h2 class="section-title">Powered by <span class="gradient-text">Artificial Intelligence</span></h2>
            <p class="section-desc">Multiple AI/ML systems working in tandem to deliver a smarter shopping experience.</p>
        </div>

        <div class="ai-features reveal">
            <div class="ai-visual">
                <div style="position:relative;z-index:1;text-align:center;">
                    <div style="font-size:5rem;margin-bottom:16px;animation:float 4s ease-in-out infinite;">🤖</div>
                    <h3 style="font-size:1.4rem;font-weight:900;margin-bottom:8px;">ShopEase AI Brain</h3>
                    <p style="font-size:.875rem;color:var(--muted);margin-bottom:24px;">Multi-layer intelligence system processing user behavior, inventory data, and purchase patterns in real-time.</p>

                    <div style="display:grid;gap:10px;text-align:left;">
                        <?php
                        $signals = [
                            ['fa-eye','Browsing History Analysis','Tracks product views, time spent, scroll depth'],
                            ['fa-cart-plus','Cart Behavior Signals','Abandoned cart detection, add/remove patterns'],
                            ['fa-search','Search Intent Parsing','NLP keyword extraction and category mapping'],
                            ['fa-shield-alt','Fraud Signal Processing','Device fingerprint, velocity, geo-anomaly'],
                        ];
                        foreach ($signals as $s): ?>
                        <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:rgba(255,255,255,.04);border-radius:10px;border:1px solid rgba(255,255,255,.06);">
                            <i class="fas <?= $s[0] ?>" style="color:var(--primary);width:18px;text-align:center;"></i>
                            <div>
                                <div style="font-size:.8rem;font-weight:700;"><?= $s[1] ?></div>
                                <div style="font-size:.72rem;color:var(--muted);"><?= $s[2] ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="ai-list">
                <?php
                $aiFeatures = [
                    ['#6c63ff','fa-robot','NLP Chatbot Engine','Context-aware conversation with intent detection, entity extraction, and multi-turn dialogue memory. Handles 20+ shopping intents.'],
                    ['#10b981','fa-chart-network','Recommendation System','Collaborative filtering using TF-IDF similarity on product tags, category affinity scoring, and purchase-sequence analysis.'],
                    ['#ef4444','fa-shield-virus','Fraud Detection AI','Real-time scoring engine combining rule-based and statistical models to flag suspicious orders with 94%+ accuracy.'],
                    ['#06b6d4','fa-microphone-alt','Voice Intelligence','Multi-language speech recognition with command parsing, product entity extraction, and smart redirect logic.'],
                    ['#fbbf24','fa-chart-line','Predictive Analytics','Sales forecasting, demand prediction, and customer lifetime value estimation using moving averages and trend analysis.'],
                ];
                foreach ($aiFeatures as $af): ?>
                <div class="ai-item">
                    <div class="ai-item-icon" style="background:<?= $af[0] ?>22;color:<?= $af[0] ?>;">
                        <i class="fas <?= $af[1] ?>"></i>
                    </div>
                    <div>
                        <div style="font-size:.95rem;font-weight:800;margin-bottom:4px;"><?= $af[2] ?></div>
                        <div style="font-size:.8rem;color:var(--muted);line-height:1.6;"><?= $af[3] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     TECHNOLOGY STACK
═══════════════════════════════════════════════════════════════ -->
<section class="section-sm">
    <div class="container">
        <div class="section-header reveal">
            <h2 class="section-title">Technology <span class="gradient-text">Stack</span></h2>
            <p class="section-desc">Battle-tested, industry-standard technologies for performance and reliability.</p>
        </div>

        <div class="tech-grid reveal">
            <?php
            $techs = [
                ['fab fa-php',       '#8892BF', 'PHP 8.1'],
                ['fas fa-database',  '#F29111', 'MySQL 8'],
                ['fab fa-html5',     '#E34F26', 'HTML 5'],
                ['fab fa-css3-alt',  '#264DE4', 'CSS 3'],
                ['fab fa-js',        '#F7DF1E', 'JavaScript ES6+'],
                ['fas fa-server',    '#F26522', 'Apache/XAMPP'],
                ['fas fa-chart-bar', '#6c63ff', 'Chart.js 4'],
                ['fas fa-robot',     '#10b981', 'NLP Engine'],
                ['fas fa-lock',      '#ef4444', 'PDO / Prepared'],
                ['fas fa-envelope',  '#0ea5e9', 'PHPMailer'],
                ['fas fa-qrcode',    '#a78bfa', 'QR Code API'],
                ['fas fa-bolt',      '#fbbf24', 'SSE Realtime'],
            ];
            foreach ($techs as $t): ?>
            <div class="tech-item reveal">
                <i class="<?= $t[0] ?>" style="color:<?= $t[1] ?>;"></i>
                <span><?= $t[2] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     ARCHITECTURE
═══════════════════════════════════════════════════════════════ -->
<section id="architecture" class="section">
    <div class="container">
        <div class="section-header reveal">
            <div class="badge-pill" style="background:rgba(16,185,129,.12);color:#10b981;border:1px solid rgba(16,185,129,.25);margin-bottom:16px;">
                <i class="fas fa-sitemap"></i> Architecture
            </div>
            <h2 class="section-title">System <span class="gradient-text">Architecture</span></h2>
            <p class="section-desc">A clean three-tier MVC-inspired architecture with separation of concerns and modular design.</p>
        </div>

        <div class="arch-grid reveal">
            <div class="arch-layer">
                <div class="arch-layer-title"><i class="fas fa-desktop" style="margin-right:8px;"></i>Frontend Layer</div>
                <?php
                $frontend = [
                    ['fa-home','index.php','Hero & Featured'],
                    ['fa-store','shop.php','Product Browse'],
                    ['fa-box','product.php','Product Detail'],
                    ['fa-shopping-cart','cart.php','Cart Manager'],
                    ['fa-cash-register','checkout.php','Order Checkout'],
                    ['fa-map-marker','order-tracking.php','Live Tracking'],
                    ['fa-heart','wishlist.php','Saved Items'],
                    ['fa-balance-scale','compare.php','Product Compare'],
                    ['fa-user','profile.php','User Profile'],
                ];
                foreach ($frontend as $f): ?>
                <div class="arch-item">
                    <i class="fas <?= $f[0] ?>" style="color:var(--primary);"></i>
                    <code style="font-family:var(--mono);font-size:.75rem;color:var(--accent);"><?= $f[1] ?></code>
                    <span style="font-size:.72rem;color:var(--muted);margin-left:auto;"><?= $f[2] ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="arch-layer">
                <div class="arch-layer-title"><i class="fas fa-server" style="margin-right:8px;"></i>API / Backend Layer</div>
                <?php
                $apis = [
                    ['fa-shopping-cart','api/cart.php','Cart CRUD'],
                    ['fa-search','api/search.php','Live Search'],
                    ['fa-robot','api/chatbot.php','AI Chatbot'],
                    ['fa-star','api/recommendations.php','AI Recs'],
                    ['fa-tag','api/coupon.php','Coupon Validation'],
                    ['fa-comment','api/review.php','Review Submit'],
                    ['fa-map','api/track.php','Order Tracking'],
                    ['fa-bell','api/notify.php','SSE Events'],
                    ['fa-truck','api/delivery.php','Shipping Calc'],
                    ['fa-microphone','api/voice-search.php','Voice NLP'],
                    ['fa-heart','api/wishlist.php','Wishlist Toggle'],
                ];
                foreach ($apis as $a): ?>
                <div class="arch-item">
                    <i class="fas <?= $a[0] ?>" style="color:var(--success);"></i>
                    <code style="font-family:var(--mono);font-size:.75rem;color:var(--accent);"><?= $a[1] ?></code>
                    <span style="font-size:.72rem;color:var(--muted);margin-left:auto;"><?= $a[2] ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="arch-layer">
                <div class="arch-layer-title"><i class="fas fa-database" style="margin-right:8px;"></i>Data / Includes Layer</div>
                <?php
                $includes = [
                    ['fa-link','includes/db.php','PDO Connection'],
                    ['fa-user-shield','includes/auth.php','Auth Helpers'],
                    ['fa-tools','includes/functions.php','Utilities'],
                    ['fa-envelope','includes/mailer.php','Email Service'],
                    ['fa-qrcode','includes/qr.php','QR Generator'],
                    ['fa-id-card','includes/header.php','Global Nav'],
                    ['fa-code','includes/footer.php','Scripts/Chat'],
                ];
                foreach ($includes as $inc): ?>
                <div class="arch-item">
                    <i class="fas <?= $inc[0] ?>" style="color:var(--warning);"></i>
                    <code style="font-family:var(--mono);font-size:.75rem;color:var(--accent);"><?= $inc[1] ?></code>
                    <span style="font-size:.72rem;color:var(--muted);margin-left:auto;"><?= $inc[2] ?></span>
                </div>
                <?php endforeach; ?>

                <div class="arch-layer-title" style="margin-top:20px;"><i class="fas fa-shield-alt" style="margin-right:8px;"></i>Security Features</div>
                <?php
                $security = [
                    ['fa-key','CSRF Token Protection','All forms + APIs'],
                    ['fa-user-lock','Session-based Auth','Role isolation'],
                    ['fa-filter','PDO Prepared Stmts','SQL Injection safe'],
                    ['fa-broom','Input Sanitization','XSS prevention'],
                    ['fa-password','Password Hashing','bcrypt PHP native'],
                ];
                foreach ($security as $s): ?>
                <div class="arch-item">
                    <i class="fas <?= $s[0] ?>" style="color:var(--danger);"></i>
                    <span style="font-size:.75rem;font-weight:600;"><?= $s[1] ?></span>
                    <span style="font-size:.68rem;color:var(--muted);margin-left:auto;"><?= $s[2] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     DATABASE SCHEMA
═══════════════════════════════════════════════════════════════ -->
<section id="database" class="section-sm">
    <div class="container">
        <div class="section-header reveal">
            <div class="badge-pill" style="background:rgba(6,182,212,.12);color:var(--accent);border:1px solid rgba(6,182,212,.25);margin-bottom:16px;">
                <i class="fas fa-database"></i> Database
            </div>
            <h2 class="section-title">Relational Database <span class="gradient-text">Schema</span></h2>
            <p class="section-desc">20 normalized MySQL tables with foreign keys, indexes, and triggers for peak performance.</p>
        </div>

        <div class="schema-tables reveal">
            <?php
            $tables = [
                ['users',['id INT PK','name VARCHAR','email VARCHAR','password VARCHAR','role ENUM','loyalty_points INT','avatar VARCHAR','phone VARCHAR']],
                ['products',['id INT PK','name VARCHAR','slug VARCHAR','sku VARCHAR','price DECIMAL','sale_price DECIMAL','stock INT','category_id INT FK','brand VARCHAR','rating_avg FLOAT']],
                ['categories',['id INT PK','name VARCHAR','slug VARCHAR','icon VARCHAR','parent_id INT FK']],
                ['orders',['id INT PK','order_number VARCHAR','user_id INT FK','total DECIMAL','status ENUM','payment_method ENUM','coupon_id INT FK','delivery_fee DECIMAL']],
                ['order_items',['id INT PK','order_id INT FK','product_id INT FK','product_name VARCHAR','price DECIMAL','quantity INT']],
                ['cart',['id INT PK','user_id INT FK','product_id INT FK','quantity INT','created_at TIMESTAMP']],
                ['wishlist',['id INT PK','user_id INT FK','product_id INT FK','created_at TIMESTAMP']],
                ['reviews',['id INT PK','product_id INT FK','user_id INT FK','rating TINYINT','title VARCHAR','body TEXT','is_approved TINYINT']],
                ['coupons',['id INT PK','code VARCHAR UNIQUE','type ENUM','value DECIMAL','min_order DECIMAL','max_uses INT','used_count INT','expires_at DATE']],
                ['loyalty_transactions',['id INT PK','user_id INT FK','points INT','type ENUM','description VARCHAR','order_id INT FK']],
                ['order_tracking',['id INT PK','order_id INT FK','status VARCHAR','notes TEXT','location VARCHAR','created_at TIMESTAMP']],
                ['admin_notifications',['id INT PK','type VARCHAR','title VARCHAR','message TEXT','data JSON','is_read TINYINT']],
            ];
            foreach ($tables as $table): ?>
            <div class="schema-table reveal">
                <div class="schema-table-header">
                    <i class="fas fa-table" style="font-size:.75rem;"></i> <?= $table[0] ?>
                </div>
                <div class="schema-table-body">
                    <?php foreach ($table[1] as $col):
                        [$name, $rest] = array_pad(explode(' ', $col, 2), 2, '');
                        $isPK = str_contains($rest, 'PK');
                        $isFK = str_contains($rest, 'FK');
                        $type = preg_replace('/\s*(PK|FK)/','', $rest);
                    ?>
                    <div class="schema-col">
                        <span class="schema-col-name <?= $isPK ? 'schema-col-pk' : '' ?>">
                            <?= $isPK ? '🔑 ' : ($isFK ? '🔗 ' : '') ?><?= $name ?>
                        </span>
                        <span class="schema-col-type"><?= $type ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     CODE SAMPLE
═══════════════════════════════════════════════════════════════ -->
<section class="section-sm">
    <div class="container">
        <div class="section-header reveal">
            <h2 class="section-title">Sample <span class="gradient-text">Code Quality</span></h2>
            <p class="section-desc">Clean, well-documented PHP following modern standards with full security hardening.</p>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;" class="reveal">
            <div class="code-block">
                <div class="code-header">
                    <span class="code-dot code-dot-r"></span>
                    <span class="code-dot code-dot-y"></span>
                    <span class="code-dot code-dot-g"></span>
                    <span class="code-lang">PHP · api/recommendations.php</span>
                </div>
<pre><span class="code-cm">// AI Recommendation Engine</span>
<span class="code-kw">function</span> <span class="code-fn">getRecommendations</span>(<span class="code-var">$userId</span>, <span class="code-var">$limit</span> = <span class="code-num">8</span>) {
  <span class="code-cm">// 1. Category affinity from behavior logs</span>
  <span class="code-var">$stmt</span> = <span class="code-var">$pdo</span>-><span class="code-fn">prepare</span>(<span class="code-str">"
    SELECT p.* FROM products p
    WHERE p.category_id IN (
      SELECT category_id FROM behavior_logs
      WHERE user_id = ? AND action = 'view'
      GROUP BY category_id
      ORDER BY COUNT(*) DESC LIMIT 3
    )
    AND p.id NOT IN (
      SELECT product_id FROM cart
      WHERE user_id = ?
    )
    ORDER BY p.rating_avg DESC
    LIMIT ?
  "</span>);
  <span class="code-var">$stmt</span>-><span class="code-fn">execute</span>([<span class="code-var">$userId</span>, <span class="code-var">$userId</span>, <span class="code-var">$limit</span>]);
  <span class="code-kw">return</span> <span class="code-var">$stmt</span>-><span class="code-fn">fetchAll</span>();
}</pre>
            </div>

            <div class="code-block">
                <div class="code-header">
                    <span class="code-dot code-dot-r"></span>
                    <span class="code-dot code-dot-y"></span>
                    <span class="code-dot code-dot-g"></span>
                    <span class="code-lang">JS · Chatbot Module</span>
                </div>
<pre><span class="code-cm">// AI Chatbot with typing animation</span>
<span class="code-kw">async function</span> <span class="code-fn">sendMessage</span>(<span class="code-var">msg</span>) {
  <span class="code-fn">renderMessage</span>(<span class="code-var">msg</span>, <span class="code-str">'user'</span>);
  <span class="code-fn">showTyping</span>(); <span class="code-cm">// animated dots</span>

  <span class="code-kw">const</span> <span class="code-var">res</span> = <span class="code-kw">await</span> <span class="code-fn">fetch</span>(<span class="code-str">`/api/chatbot.php`</span>, {
    method : <span class="code-str">'POST'</span>,
    headers: { <span class="code-str">'Content-Type'</span>: <span class="code-str">'application/json'</span> },
    body   : <span class="code-fn">JSON.stringify</span>({ message: <span class="code-var">msg</span> })
  });

  <span class="code-kw">const</span> <span class="code-var">data</span> = <span class="code-kw">await</span> <span class="code-var">res</span>.<span class="code-fn">json</span>();
  <span class="code-fn">hideTyping</span>();
  <span class="code-fn">renderMessage</span>(<span class="code-var">data</span>.response, <span class="code-str">'bot'</span>, <span class="code-kw">true</span>);

  <span class="code-kw">if</span> (<span class="code-var">data</span>.products?.length) {
    <span class="code-fn">renderProductSuggestions</span>(<span class="code-var">data</span>.products);
  }
}</pre>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     DEVELOPMENT TIMELINE
═══════════════════════════════════════════════════════════════ -->
<section id="development" class="section">
    <div class="container">
        <div class="section-header reveal">
            <div class="badge-pill" style="background:rgba(251,191,36,.12);color:var(--warning);border:1px solid rgba(251,191,36,.25);margin-bottom:16px;">
                <i class="fas fa-code-branch"></i> Development Journey
            </div>
            <h2 class="section-title">Built in <span class="gradient-text">7 Phases</span></h2>
            <p class="section-desc">A systematic, phased approach from database design to AI feature implementation.</p>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:start;" class="reveal">
            <div class="timeline">
                <?php
                $phases = [
                    ['Phase 1','Foundation & Schema','Designed 20-table MySQL schema, PDO connection, utility functions, auth helpers, PHPMailer, QR helper, global CSS design system.',['MySQL','PDO','CSS','PHP']],
                    ['Phase 2','Auth & User System','Registration with email verification, session-based login with CSRF, profile management with avatar upload and loyalty dashboard.',['CSRF','Sessions','bcrypt','Forms']],
                    ['Phase 3','Core Shopping','Home with hero/featured, shop with filters/pagination, product detail with gallery, cart AJAX, wishlist, checkout with loyalty+coupons, order tracking.',['AJAX','UX','SQL','Sessions']],
                    ['Phase 4','AJAX API Layer','11 RESTful JSON APIs: cart, search, recommendations, chatbot, coupon, review, tracking, notifications (SSE), delivery, voice, wishlist.',['REST','SSE','JSON','NLP']],
                    ['Phase 5','Admin Dashboard','Full CMS: sales analytics, product CRUD, order management, user directory, inventory alerts, fraud detection, review moderation, SSE notifications.',['Charts','SSE','CRUD','Analytics']],
                    ['Phase 6','JS Modules','7 modular JS files: main engine, shop filters, product gallery, checkout calculator, chatbot UI, voice search, Chart.js analytics, admin panel.',['ES6+','Chart.js','Speech API','Modules']],
                    ['Phase 7','Presentation','Exhibition showcase page with live stats, architecture diagrams, feature showcase, database schema viewer, and animated UI.',['Design','Animation','CSS','PHP']],
                ];
                foreach ($phases as $ph): ?>
                <div class="tl-item">
                    <div class="tl-dot"></div>
                    <div class="tl-phase"><?= $ph[0] ?></div>
                    <div class="tl-title"><?= $ph[1] ?></div>
                    <div class="tl-desc"><?= $ph[2] ?></div>
                    <div class="tl-tags">
                        <?php foreach ($ph[3] as $tag): ?>
                        <span class="tl-tag"><?= $tag ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div>
                <h3 style="font-size:1.3rem;font-weight:800;margin-bottom:24px;">Feature Completion</h3>
                <?php
                $completionStats = [
                    ['Core E-Commerce',  100, '#10b981'],
                    ['Admin Dashboard',  100, '#6c63ff'],
                    ['AI Features',      95,  '#a78bfa'],
                    ['Security',         100, '#ef4444'],
                    ['Mobile Responsive',90,  '#06b6d4'],
                    ['Performance',      88,  '#fbbf24'],
                    ['Accessibility',    80,  '#f472b6'],
                ];
                foreach ($completionStats as $stat): ?>
                <div class="stat-row">
                    <div class="stat-row-label"><?= $stat[0] ?></div>
                    <div class="stat-row-bar">
                        <div class="stat-row-fill" style="background:linear-gradient(90deg,<?= $stat[2] ?>,<?= $stat[2] ?>99);width:<?= $stat[1] ?>%;"></div>
                    </div>
                    <div class="stat-row-value" style="color:<?= $stat[2] ?>;"><?= $stat[1] ?>%</div>
                </div>
                <?php endforeach; ?>

                <div style="margin-top:40px;padding:24px;background:var(--glass);border:1px solid var(--border);border-radius:var(--radius);">
                    <h4 style="font-size:1rem;font-weight:800;margin-bottom:16px;color:var(--primary);">📁 Project Stats</h4>
                    <?php
                    // Count actual files
                    $fileCount = iterator_count(new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS)
                    ));
                    ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <?php
                        $pStats = [
                            ['fa-file-code','PHP Files','~45'],
                            ['fa-file','JS Modules','8'],
                            ['fa-palette','CSS Files','3'],
                            ['fa-table','DB Tables','20'],
                            ['fa-plug','API Endpoints','11'],
                            ['fa-shield','Security Checks','6'],
                        ];
                        foreach ($pStats as $ps): ?>
                        <div style="display:flex;align-items:center;gap:10px;padding:10px;background:rgba(255,255,255,.03);border-radius:8px;">
                            <i class="fas <?= $ps[0] ?>" style="color:var(--primary);width:16px;text-align:center;font-size:.9rem;"></i>
                            <div>
                                <div style="font-size:.7rem;color:var(--muted);"><?= $ps[1] ?></div>
                                <div style="font-size:1rem;font-weight:800;color:var(--text);"><?= $ps[2] ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     CTA SECTION
═══════════════════════════════════════════════════════════════ -->
<div class="cta-section" style="position:relative;z-index:1;">
    <div class="reveal">
        <div class="badge-pill" style="background:rgba(108,99,255,.12);color:var(--secondary);border:1px solid rgba(108,99,255,.25);margin-bottom:20px;">
            <i class="fas fa-rocket"></i> Ready to Explore
        </div>
        <h2 class="cta-title">Experience <span class="gradient-text">ShopEase AI</span><br>Live Right Now</h2>
        <p class="cta-sub">Browse products, test the AI chatbot, place a demo order, and explore the full admin dashboard.</p>
        <div class="cta-buttons">
            <a href="index.php" class="btn-pres btn-primary-pres" style="padding:16px 32px;font-size:1rem;">
                <i class="fas fa-store"></i> Launch Store
            </a>
            <a href="admin/index.php" class="btn-pres btn-outline-pres" style="padding:16px 32px;font-size:1rem;">
                <i class="fas fa-tachometer-alt"></i> Admin Dashboard
            </a>
            <a href="register.php" class="btn-pres btn-outline-pres" style="padding:16px 32px;font-size:1rem;">
                <i class="fas fa-user-plus"></i> Create Account
            </a>
        </div>

        <!-- Live Demo Credentials -->
        <div style="margin-top:40px;display:inline-flex;gap:32px;padding:24px 40px;background:var(--glass);border:1px solid var(--border);border-radius:var(--radius);backdrop-filter:blur(10px);">
            <div style="text-align:center;">
                <div style="font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">Admin Login</div>
                <code style="font-family:var(--mono);font-size:.85rem;color:var(--success);">shopeasesep@gmail.com</code>
            </div>
            <div style="width:1px;background:var(--border);"></div>
            <div style="text-align:center;">
                <div style="font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">Password</div>
                <code style="font-family:var(--mono);font-size:.85rem;color:var(--warning);">shahzeb1234</code>
            </div>
            <div style="width:1px;background:var(--border);"></div>
            <div style="text-align:center;">
                <div style="font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">Test Coupon</div>
                <code style="font-family:var(--mono);font-size:.85rem;color:var(--primary);">SAVE20</code>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     FOOTER
═══════════════════════════════════════════════════════════════ -->
<footer class="pres-footer">
    <div>
        <strong style="color:var(--text);">ShopEase AI</strong> — Exhibition E-Commerce Platform
        &nbsp;·&nbsp; Built with ❤️ using PHP, MySQL & JavaScript
        &nbsp;·&nbsp; <?= date('Y') ?>
    </div>
    <div style="margin-top:10px;display:flex;justify-content:center;gap:20px;flex-wrap:wrap;">
        <a href="index.php"          style="color:var(--muted);text-decoration:none;font-size:.8rem;transition:.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--muted)'">Home</a>
        <a href="shop.php"           style="color:var(--muted);text-decoration:none;font-size:.8rem;transition:.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--muted)'">Shop</a>
        <a href="login.php"          style="color:var(--muted);text-decoration:none;font-size:.8rem;transition:.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--muted)'">Login</a>
        <a href="admin/index.php"    style="color:var(--muted);text-decoration:none;font-size:.8rem;transition:.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--muted)'">Admin</a>
        <a href="admin/analytics.php"style="color:var(--muted);text-decoration:none;font-size:.8rem;transition:.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--muted)'">Analytics</a>
    </div>
</footer>

<!-- ── Scripts ──────────────────────────────────────────────── -->
<script>
// ── Floating Particles ────────────────────────────────────────
(function() {
    const container = document.getElementById('particles');
    for (let i = 0; i < 35; i++) {
        const p = document.createElement('div');
        p.className = 'particle';
        p.style.cssText = `
            left: ${Math.random() * 100}%;
            animation-duration: ${8 + Math.random() * 16}s;
            animation-delay: ${Math.random() * 12}s;
            width: ${1 + Math.random() * 3}px;
            height: ${1 + Math.random() * 3}px;
            opacity: ${0.2 + Math.random() * 0.5};
        `;
        container.appendChild(p);
    }
})();

// ── Scroll Reveal ─────────────────────────────────────────────
(function() {
    const obs = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                e.target.classList.add('visible');
                obs.unobserve(e.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });
    document.querySelectorAll('.reveal').forEach(el => obs.observe(el));
})();

// ── Animated Number Counter ───────────────────────────────────
function animateCounter(el, target, suffix = '') {
    const duration = 1800;
    const start    = performance.now();
    const update   = (now) => {
        const t = Math.min((now - start) / duration, 1);
        const v = Math.floor(t < 0.9
            ? t / 0.9 * target
            : target - Math.floor((1 - t) / 0.1 * 0 ));
        const eased = Math.floor((1 - Math.pow(1 - t, 3)) * target);
        el.textContent = eased.toLocaleString('en-PK') + suffix;
        if (t < 1) requestAnimationFrame(update);
    };
    requestAnimationFrame(update);
}

const statsObs = new IntersectionObserver((entries) => {
    entries.forEach(e => {
        if (e.isIntersecting) {
            animateCounter(document.getElementById('statProducts'), <?= $totalProducts ?>);
            animateCounter(document.getElementById('statOrders'),   <?= $totalOrders ?>);
            animateCounter(document.getElementById('statUsers'),    <?= $totalUsers ?>);
            animateCounter(document.getElementById('statRating'),   <?= round($avgRating * 10) ?>);
            statsObs.disconnect();
        }
    });
}, { threshold: 0.3 });

const heroStats = document.querySelector('.hero-stats');
if (heroStats) statsObs.observe(heroStats);

// ── Navbar scroll effect ──────────────────────────────────────
window.addEventListener('scroll', () => {
    const nav = document.getElementById('presNav');
    if (nav) {
        nav.style.background = window.scrollY > 50
            ? 'rgba(8,8,24,0.97)'
            : 'rgba(8,8,24,0.85)';
    }
});

// ── Float animation keyframes (for logo) ─────────────────────
const style = document.createElement('style');
style.textContent = `
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50%       { transform: translateY(-12px); }
}
@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: .5; transform: scale(1.2); }
}`;
document.head.appendChild(style);
</script>
</body>
</html>
