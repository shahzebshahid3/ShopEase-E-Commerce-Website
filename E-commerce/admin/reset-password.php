<?php
// ============================================================
// ShopEase — Admin Reset Password Form
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

if (isAdmin()) {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

$token = sanitize($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$success = '';
$admin = null;

if (empty($token)) {
    $error = 'No reset token provided.';
} else {
    // Validate token and expiration
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $admin = $stmt->fetch();

    if (!$admin) {
        $error = 'The password reset link is invalid or has expired.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $csrf     = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($csrf)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($password) || empty($confirm)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $hashed = hashPassword($password);
        
        $update = $pdo->prepare("UPDATE admins SET password = ?, reset_token = NULL, reset_expires = NULL, remember_token = NULL WHERE id = ?");
        if ($update->execute([$hashed, $admin['id']])) {
            $success = 'Your administrator password has been successfully reset! You can now log in.';
            
            // Send Confirmation Email
            $email = $admin['email'];
            $subject = "Security Alert: Admin Password Changed - ShopEase AI";
            $resetTime = date('Y-m-d H:i:s');
            
            $bodyHtml = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e1e8ed; border-radius: 8px;'>
                <div style='text-align: center; border-bottom: 2px solid #e74c3c; padding-bottom: 20px; margin-bottom: 20px;'>
                    <span style='font-size: 3rem;'>🛡️</span>
                    <h2 style='color: #e74c3c; margin: 10px 0 0 0;'>Admin Password Reset Confirmation</h2>
                </div>
                <p>Hello <strong>" . htmlspecialchars($admin['username'] ?? $admin['name'] ?? 'Administrator') . "</strong>,</p>
                <p>This is a security confirmation that the password for your ShopEase AI Administrator account associated with <strong>" . htmlspecialchars($email) . "</strong> has been successfully changed.</p>
                
                <div style='background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 4px; color: #856404;'>
                    <strong>Date & Time of Reset:</strong> " . htmlspecialchars($resetTime) . "
                </div>
                
                <p><strong>Did you not perform this action?</strong></p>
                <p>If you did not request this password change, please contact our system administrator or support team immediately at security@shopease.com to lock the account.</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='" . SITE_URL . "/admin/login.php' style='display: inline-block; padding: 12px 30px; background-color: #e74c3c; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 1rem;'>Login to Admin Portal</a>
                </div>
                
                <hr style='border: none; border-top: 1px solid #e1e8ed; margin: 25px 0;'>
                <p style='font-size: 0.85rem; color: #7f8c8d; text-align: center; margin: 0;'>ShopEase AI System Security Team | Security: security@shopease.com</p>
            </div>";
            
            ShopEaseMailer::send($email, $subject, $bodyHtml);
        } else {
            $error = 'Failed to reset password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reset Password – ShopEase</title>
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

<div class="glass-card" style="width: 100%; max-width: 450px; padding: 40px; border: 1px solid rgba(108, 99, 255, 0.2); box-shadow: var(--shadow-lg);">
    <div style="text-align: center; margin-bottom: 30px;">
        <div style="font-size: 3rem; margin-bottom: 10px;">🔐</div>
        <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.8rem; margin-bottom: 5px; background: var(--grad-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Admin Reset Password</h2>
        <p style="color: var(--text-secondary); font-size: 0.9rem;">Set a new administrator password</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5; background: rgba(231, 76, 60, 0.15); border: 1px solid rgba(231, 76, 60, 0.3); color: #e74c3c;">
            <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="badge badge-success" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5; background: rgba(46, 204, 113, 0.15); border: 1px solid rgba(46, 204, 113, 0.3); color: #2ecc71;">
            <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= $success ?>
        </div>
        <div style="text-align: center; margin-top: 20px;">
            <a href="login.php" class="btn btn-primary" style="width: 100%; padding: 12px;"><i class="fas fa-sign-in-alt"></i> Go to Admin Login</a>
        </div>
    <?php elseif ($admin): ?>
        <form action="reset-password.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            
            <div style="margin-bottom: 20px;">
                <label for="password" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">New Password</label>
                <div style="position: relative;">
                    <i class="fas fa-lock" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem;"></i>
                    <input type="password" name="password" id="password" required placeholder="Min. 6 characters" 
                           style="width: 100%; padding: 12px 16px 12px 46px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                           onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                           onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <label for="confirm_password" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Confirm Password</label>
                <div style="position: relative;">
                    <i class="fas fa-lock" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem;"></i>
                    <input type="password" name="confirm_password" id="confirm_password" required placeholder="Re-enter password" 
                           style="width: 100%; padding: 12px 16px 12px 46px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                           onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                           onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-weight: 700; font-size: 0.95rem;">
                <i class="fas fa-check-circle" style="margin-right: 6px;"></i> Update Admin Password
            </button>
        </form>
    <?php else: ?>
        <div style="text-align: center; margin-top: 20px;">
            <a href="forgot-password.php" class="btn btn-outline" style="width: 100%; padding: 12px;"><i class="fas fa-paper-plane"></i> Request New Reset Link</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
