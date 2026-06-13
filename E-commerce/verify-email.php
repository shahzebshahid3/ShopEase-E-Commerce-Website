<?php
// ============================================================
// ShopEase — Email Verification Handler
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$token = sanitize($_GET['token'] ?? '');
$success = '';
$error = '';

if (!empty($token)) {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE verification_token = ? AND email_verified = 0");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        $update = $pdo->prepare("UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?");
        if ($update->execute([$user['id']])) {
            $success = "Welcome, " . htmlspecialchars($user['name']) . "! Your email address has been successfully verified. You can now log in.";
        } else {
            $error = "Failed to update email verification status. Please try again later.";
        }
    } else {
        $error = "Invalid, expired, or already-used verification token.";
    }
} else {
    $error = "No verification token provided. Please check the link in your email.";
}

$pageTitle = 'Email Verification – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="min-height: 80vh; display: grid; place-items: center; padding: 40px 20px;">
    <div class="glass-card" style="width: 100%; max-width: 500px; padding: 40px; border: 1px solid rgba(108, 99, 255, 0.2); box-shadow: var(--shadow-lg); text-align: center;">
        <?php if (!empty($success)): ?>
            <div style="font-size: 4rem; margin-bottom: 20px;">🎉</div>
            <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.8rem; margin-bottom: 15px; color: var(--success);">Email Verified</h2>
            <p style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 25px; line-height: 1.6;"><?= $success ?></p>
            <a href="login.php" class="btn btn-primary" style="width: 100%; padding: 12px; font-weight: 700;">
                <i class="fas fa-sign-in-alt" style="margin-right: 6px;"></i> Proceed to Login
            </a>
        <?php else: ?>
            <div style="font-size: 4rem; margin-bottom: 20px;">❌</div>
            <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.8rem; margin-bottom: 15px; color: var(--danger);">Verification Failed</h2>
            <p style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 25px; line-height: 1.6;"><?= $error ?></p>
            <a href="register.php" class="btn btn-outline" style="width: 100%; padding: 12px; font-weight: 700;">
                <i class="fas fa-user-plus" style="margin-right: 6px;"></i> Sign Up Again
            </a>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
