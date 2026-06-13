<?php
// ============================================================
// ShopEase AI — Registration Page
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
$redirect = sanitize($_GET['redirect'] ?? '/index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $city     = sanitize($_POST['city'] ?? '');
    $address  = sanitize($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $token    = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed. Please try again.';
    } elseif (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email exists in users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existingUser = $stmt->fetch();

        if ($existingUser) {
            $error = 'This email is already registered. Please login.';
        } else {
            // Hash password using password_hash()
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            
            try {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, city, address, email_verified, verification_token) VALUES (?, ?, ?, ?, ?, ?, 1, NULL)");
                $stmt->execute([$name, $email, $hashed, $phone, $city, $address]);
                $userId = $pdo->lastInsertId();
                
                // Add Welcome loyalty points (50 pts)
                addLoyaltyPoints($userId, 50, 'bonus', 'Welcome bonus points');
                
                // Track behavior
                trackBehavior('register', $userId);
                
                // Add admin notification
                addAdminNotification('new_user', 'New User Registered', "$name ($email) has registered on ShopEase AI.");
                
                // Send Welcome email (non-blocking — registration succeeds even if mail fails)
                try {
                    $loginLink = SITE_URL . "/login.php";
                    $subject = "Welcome to ShopEase AI!";
                    $bodyHtml = "
                    <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e1e8ed; border-radius: 8px;'>
                        <h2 style='color: #6C63FF; text-align: center; margin-bottom: 20px;'>Welcome to ShopEase AI!</h2>
                        <p>Dear <strong>" . htmlspecialchars($name) . "</strong>,</p>
                        <p>Thank you for registering with <strong>ShopEase AI</strong>! Your account has been successfully created and activated.</p>
                        <p>You can now log in and start shopping for premium products with AI-driven recommendations.</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='" . $loginLink . "' style='display: inline-block; padding: 12px 30px; background-color: #6C63FF; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 1rem;'>Login to Your Account</a>
                        </div>
                        <hr style='border: none; border-top: 1px solid #e1e8ed; margin: 25px 0;'>
                        <p>Best regards,<br><strong>ShopEase Admin</strong></p>
                    </div>";
                    ShopEaseMailer::send($email, $subject, $bodyHtml);
                } catch (Exception $mailEx) {
                    // Mail failed but we still allow registration to complete
                    error_log("Welcome email failed for $email: " . $mailEx->getMessage());
                }
                
                $pdo->commit();
                
                header('Location: ' . SITE_URL . '/login.php?registered=1');
                exit;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Sign Up – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="min-height: 85vh; display: grid; place-items: center; padding: 40px 20px;">
    <div class="glass-card" style="width: 100%; max-width: 550px; padding: 40px; border: 1px solid rgba(108, 99, 255, 0.2); box-shadow: var(--shadow-lg);">
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="font-size: 3rem; margin-bottom: 10px;">🚀</div>
            <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.8rem; margin-bottom: 5px; background: var(--grad-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Create Account</h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Join ShopEase AI today & get 50 bonus loyalty points instantly!</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5;">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form action="register.php?redirect=<?= urlencode($redirect) ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <label for="name" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Full Name <span style="color: var(--danger)">*</span></label>
                    <input type="text" name="name" id="name" required placeholder="e.g. Shahzeb Khan" 
                           style="width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                           onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                           onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                </div>
                <div>
                    <label for="email" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Email Address <span style="color: var(--danger)">*</span></label>
                    <input type="email" name="email" id="email" required placeholder="name@example.com" 
                           style="width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                           onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                           onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div>
                    <label for="phone" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Phone Number</label>
                    <input type="tel" name="phone" id="phone" placeholder="e.g. 0300-1234567" 
                           style="width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                           onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                           onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                </div>
                <div>
                    <label for="city" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">City</label>
                    <select name="city" id="city" 
                            style="width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem; appearance: none; -webkit-appearance: none;"
                            onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                            onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                        <option value="" style="background: var(--bg-secondary);">Select City</option>
                        <option value="Karachi" style="background: var(--bg-secondary);">Karachi</option>
                        <option value="Lahore" style="background: var(--bg-secondary);">Lahore</option>
                        <option value="Islamabad" style="background: var(--bg-secondary);">Islamabad</option>
                        <option value="Rawalpindi" style="background: var(--bg-secondary);">Rawalpindi</option>
                        <option value="Peshawar" style="background: var(--bg-secondary);">Peshawar</option>
                        <option value="Quetta" style="background: var(--bg-secondary);">Quetta</option>
                        <option value="Multan" style="background: var(--bg-secondary);">Multan</option>
                        <option value="Faisalabad" style="background: var(--bg-secondary);">Faisalabad</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label for="address" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Shipping Address</label>
                <textarea name="address" id="address" placeholder="Complete physical address..." rows="2"
                          style="width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem; font-family: inherit; resize: vertical;"
                          onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                          onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';"></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px;">
                <div>
                    <label for="password" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Password <span style="color: var(--danger)">*</span></label>
                    <input type="password" name="password" id="password" required placeholder="Min. 6 chars" 
                           style="width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                           onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                           onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                </div>
                <div>
                    <label for="confirm_password" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: var(--text-primary);">Confirm Password <span style="color: var(--danger)">*</span></label>
                    <input type="password" name="confirm_password" id="confirm_password" required placeholder="Re-enter password" 
                           style="width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); transition: all 0.3s; font-size: 0.9rem;"
                           onfocus="this.style.borderColor='var(--primary)'; this.style.boxShadow='0 0 0 3px rgba(108,99,255,0.25)';"
                           onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none';">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-weight: 700; font-size: 0.95rem;">
                <i class="fas fa-user-plus" style="margin-right: 6px;"></i> Register Account
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; border-top: 1px solid var(--border); padding-top: 20px;">
            <p style="color: var(--text-secondary); font-size: 0.85rem; margin: 0;">
                Already have an account? <a href="login.php?redirect=<?= urlencode($redirect) ?>" style="color: var(--primary); font-weight: 700; text-decoration: none;">Sign In</a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
