<?php
// ============================================================
// ShopEase  — Login Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';
$info = '';
$redirect = sanitize($_GET['redirect'] ?? '/index.php');

if (isset($_GET['verify_required'])) {
    $info = 'Registration successful! A verification email has been sent. Please check your inbox and verify your email to log in.';
} elseif (isset($_GET['registered'])) {
    $info = 'Registration successful! Please login below.';
}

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
        // Check users table (only active customer/user accounts should log in on the storefront)
        $stmt = $pdo->prepare("SELECT id, name, email, password, avatar FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            loginUser($user);
            
            // Track behavior
            trackBehavior('login', $user['id']);
            
            // Redirect user
            header('Location: ' . (str_starts_with($redirect, 'http') ? SITE_URL : $redirect));
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login – ShopEase';
include 'includes/header.php';
?>

<div class="container" style="min-height: 80vh; display: grid; place-items: center; padding: 40px 20px;">
    <div class="glass-card" style="width: 100%; max-width: 450px; padding: 40px; border: 1px solid rgba(108, 99, 255, 0.2); box-shadow: var(--shadow-lg);">
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="font-size: 3rem; margin-bottom: 10px;">🛒</div>
            <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.8rem; margin-bottom: 5px; background: var(--grad-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Welcome Back</h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Sign in to your ShopEase account</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5;">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($info)): ?>
            <div class="badge badge-info" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5; background: rgba(108,99,255,0.15); border: 1px solid rgba(108,99,255,0.3); color: var(--primary);">
                <i class="fas fa-info-circle" style="margin-right: 6px;"></i> <?= $info ?>
            </div>
        <?php endif; ?>

        <form action="login.php?redirect=<?= urlencode($redirect) ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            
            <div style="margin-bottom: 20px;">
                <label for="email" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Email Address</label>
                <div style="position: relative;">
                    <i class="fas fa-envelope" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem;"></i>
                    <input type="email" name="email" id="email" required placeholder="name@example.com" 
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
                <i class="fas fa-sign-in-alt" style="margin-right: 6px;"></i> Sign In
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; border-top: 1px solid var(--border); padding-top: 20px;">
            <p style="color: var(--text-secondary); font-size: 0.85rem; margin: 0;">
                Don't have an account? <a href="register.php?redirect=<?= urlencode($redirect) ?>" style="color: var(--primary); font-weight: 700; text-decoration: none;">Sign Up</a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
