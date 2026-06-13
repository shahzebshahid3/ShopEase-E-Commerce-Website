<?php
// ============================================================
// ShopEase — Forgot Password Request
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Look up email in users table
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $resetToken = generateToken(32);
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            if ($update->execute([$resetToken, $expires, $user['id']])) {
                $resetLink = SITE_URL . "/reset-password.php?token=" . $resetToken;
                
                $subject = "Password Reset Request - ShopEase AI";
                $bodyHtml = "
                <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e1e8ed; border-radius: 8px;'>
                    <h2 style='color: #6C63FF; text-align: center; margin-bottom: 20px;'>Reset Your Password</h2>
                    <p>Dear <strong>" . htmlspecialchars($user['name']) . "</strong>,</p>
                    <p>We received a request to reset the password for your account on <strong>ShopEase AI</strong>. Please click the button below to set a new password. This link is valid for 1 hour:</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . $resetLink . "' style='display: inline-block; padding: 12px 30px; background-color: #6C63FF; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 1rem;'>Reset Password</a>
                    </div>
                    <p style='font-size: 0.85rem; color: #7f8c8d; text-align: center;'>If the button doesn't work, you can copy and paste the following URL into your browser:<br><a href='" . $resetLink . "' style='color: #6C63FF;'>" . $resetLink . "</a></p>
                    <hr style='border: none; border-top: 1px solid #e1e8ed; margin: 25px 0;'>
                    <p>If you did not request this, you can safely ignore this email. Your password will remain unchanged.</p>
                    <p>Best regards,<br><strong>ShopEase AI Team</strong></p>
                </div>";

                ShopEaseMailer::send($email, $subject, $bodyHtml);
            }
        }
        
        // Show success message regardless of existence to prevent email enumeration attacks
        $success = 'If that email address is registered, a password reset link has been sent to it. Please check your inbox.';
    }
}

$pageTitle = 'Forgot Password – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="min-height: 80vh; display: grid; place-items: center; padding: 40px 20px;">
    <div class="glass-card" style="width: 100%; max-width: 450px; padding: 40px; border: 1px solid rgba(108, 99, 255, 0.2); box-shadow: var(--shadow-lg);">
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="font-size: 3rem; margin-bottom: 10px;">🔑</div>
            <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.8rem; margin-bottom: 5px; background: var(--grad-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Forgot Password</h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Reset your password via verified email address</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5;">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="badge badge-success" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5; background: rgba(46, 204, 113, 0.15); border: 1px solid rgba(46, 204, 113, 0.3); color: #2ecc71;">
                <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= $success ?>
            </div>
            <div style="text-align: center; margin-top: 20px;">
                <a href="login.php" class="btn btn-outline" style="width: 100%; padding: 12px;"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
        <?php else: ?>
            <form action="forgot-password.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                
                <div style="margin-bottom: 24px;">
                    <label for="email" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Email Address</label>
                    <div style="position: relative;">
                        <i class="fas fa-envelope" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem;"></i>
                        <input type="email" name="email" id="email" required placeholder="name@example.com" 
                               style="width: 100%; padding: 12px 16px 12px 46px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                               onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                               onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-weight: 700; font-size: 0.95rem;">
                    <i class="fas fa-paper-plane" style="margin-right: 6px;"></i> Send Reset Link
                </button>
            </form>

            <div style="text-align: center; margin-top: 25px; border-top: 1px solid var(--border); padding-top: 20px;">
                <p style="color: var(--text-secondary); font-size: 0.85rem; margin: 0;">
                    Remember your password? <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Sign In</a>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
