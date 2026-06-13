<?php
// ============================================================
// ShopEase — Admin Login Page
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isAdmin()) {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

$error = '';
$redirect = sanitize($_GET['redirect'] ?? '/admin/index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = sanitize($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $token      = $_POST['csrf_token'] ?? '';
    $rememberMe = isset($_POST['remember_me']);

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed. Please try again.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // Query from admins table
        $stmt = $pdo->prepare("SELECT id, username, name, email, role, avatar, password, is_active FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && verifyPassword($password, $admin['password'])) {
            loginAdmin($admin);
            
            header('Location: ' . (str_starts_with($redirect, 'http') ? SITE_URL . '/admin/index.php' : $redirect));
            exit;
        } else {
            $error = 'Invalid admin email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login – ShopEase</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            background: var(--bg-primary);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: grid;
            place-items: center;
            margin: 0;
            padding: 20px;
        }
    </style>
</head>
<body>

<input type="hidden" id="siteUrl" value="<?= SITE_URL ?>">
<input type="hidden" id="csrfToken" value="<?= csrfToken() ?>">

<div class="glass-card" style="width: 100%; max-width: 450px; padding: 40px; border: 1px solid rgba(108, 99, 255, 0.2); box-shadow: var(--shadow-lg);">
    <div style="text-align: center; margin-bottom: 30px;">
        <div style="font-size: 3rem; margin-bottom: 10px;">🛡️</div>
        <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.8rem; margin-bottom: 5px; background: var(--grad-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Admin Portal</h2>
        <p style="color: var(--text-secondary); font-size: 0.9rem;">Sign in to access control panel</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5; background: rgba(231, 76, 60, 0.15); border: 1px solid rgba(231, 76, 60, 0.3); color: #e74c3c;">
            <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <form action="login.php?redirect=<?= urlencode($redirect) ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        
        <div style="margin-bottom: 20px;">
            <label for="email" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Admin Email</label>
            <div style="position: relative;">
                <i class="fas fa-envelope" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem;"></i>
                <input type="email" name="email" id="email" required placeholder="shopeasesep@gmail.com" 
                       style="width: 100%; padding: 12px 16px 12px 46px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                       onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                       onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <label for="password" style="font-size: 0.85rem; font-weight: 600; color: var(--text-primary);">Password</label>
                <a href="forgot-password.php" style="font-size: 0.8rem; color: var(--primary); text-decoration: none;">Forgot Password?</a>
            </div>
            <div style="position: relative;">
                <i class="fas fa-lock" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem;"></i>
                <input type="password" name="password" id="password" required placeholder="Enter password" 
                       style="width: 100%; padding: 12px 16px 12px 46px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                       onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                       onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
            </div>
        </div>

        <div style="margin-bottom: 24px; display: flex; align-items: center; gap: 8px;">
            <input type="checkbox" name="remember_me" id="remember_me" style="width: 16px; height: 16px; accent-color: var(--primary); cursor: pointer;">
            <label for="remember_me" style="font-size: 0.85rem; color: var(--text-secondary); cursor: pointer; user-select: none;">Remember Me</label>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-weight: 700; font-size: 0.95rem;">
            <i class="fas fa-shield-halved" style="margin-right: 6px;"></i> Authorized Sign In
        </button>
    </form>

    <div style="text-align: center; margin-top: 25px; border-top: 1px solid var(--border); padding-top: 20px;">
        <a href="../index.php" style="color: var(--text-secondary); font-size: 0.85rem; text-decoration: none;">
            <i class="fas fa-arrow-left"></i> Back to Store
        </a>
    </div>
</div>

</body>
</html>
