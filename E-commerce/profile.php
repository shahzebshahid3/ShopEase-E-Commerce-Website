<?php
// ============================================================
// ShopEase AI — User Profile & Dashboard
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin('/login.php');

$user = getCurrentUser();
$userId = $user['id'];

$error = '';
$success = '';

// Update Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name    = sanitize($_POST['name'] ?? '');
    $phone   = sanitize($_POST['phone'] ?? '');
    $city    = sanitize($_POST['city'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $token   = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($name)) {
        $error = 'Name is required.';
    } else {
        // Handle Avatar Upload
        $avatarPath = $user['avatar'];
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['avatar']['tmp_name'];
            $fileName = $_FILES['avatar']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = 'avatar_' . $userId . '_' . time() . '.' . $fileExtension;
                $uploadFileDir = __DIR__ . '/uploads/avatars/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $dest_path = $uploadFileDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $avatarPath = 'uploads/avatars/' . $newFileName;
                    $_SESSION['user_avatar'] = $avatarPath; // Update session
                }
            } else {
                $error = 'Invalid avatar file type. Allowed: jpg, jpeg, png, webp.';
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, city = ?, address = ?, avatar = ? WHERE id = ?");
            if ($stmt->execute([$name, $phone, $city, $address, $avatarPath, $userId])) {
                $_SESSION['user_name'] = $name; // Update session
                $success = 'Profile updated successfully!';
                $user = getCurrentUser(); // Refresh data
            } else {
                $error = 'Failed to update profile.';
            }
        }
    }
}

// Update Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $token   = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($current) || empty($new) || empty($confirm)) {
        $error = 'All password fields are required.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } else {
        if (verifyPassword($current, $user['password'])) {
            $hashed = hashPassword($new);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed, $userId])) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Failed to update password.';
            }
        } else {
            $error = 'Current password is incorrect.';
        }
    }
}

// Fetch orders
$stmt = $pdo->prepare("SELECT order_number, total, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$recentOrders = $stmt->fetchAll();

// Fetch loyalty transactions
$stmt = $pdo->prepare("SELECT description, type, points, created_at FROM loyalty_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$loyaltyHistory = $stmt->fetchAll();

$pageTitle = 'My Profile – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px;">
    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 40px; align-items: start;">
        
        <!-- SIDEBAR INFO CARD -->
        <div class="glass-card" style="padding: 30px; text-align: center; border: 1px solid var(--border);">
            <div style="position: relative; width: 120px; height: 120px; margin: 0 auto 20px; border-radius: 50%; overflow: hidden; border: 3px solid var(--primary); background: var(--bg-secondary);">
                <?php if ($user['avatar']): ?>
                    <img src="<?= SITE_URL . '/' . $user['avatar'] ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <div style="width: 100%; height: 100%; display: grid; place-items: center; font-size: 3rem; font-weight: 800; background: var(--grad-primary); color: #fff;">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.3rem; margin-bottom: 6px;"><?= $user['name'] ?></h3>
            <span class="badge <?= $user['role'] === 'admin' ? 'badge-danger' : 'badge-primary' ?>" style="text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; padding: 4px 10px; margin-bottom: 20px; display: inline-block;">
                <?= $user['role'] ?>
            </span>
            
            <div style="border-top: 1px solid var(--border); padding-top: 20px; text-align: left; font-size: 0.85rem; color: var(--text-secondary);">
                <div style="margin-bottom: 12px;"><i class="fas fa-envelope" style="width: 20px; color: var(--primary)"></i> <?= $user['email'] ?></div>
                <div style="margin-bottom: 12px;"><i class="fas fa-phone" style="width: 20px; color: var(--primary)"></i> <?= ($user['phone'] ?? '') ?: 'No Phone Added' ?></div>
                <div style="margin-bottom: 12px;"><i class="fas fa-map-marker-alt" style="width: 20px; color: var(--primary)"></i> <?= ($user['city'] ?? '') ?: 'No City Added' ?></div>
            </div>

            <!-- LOYALTY CARD -->
            <div style="background: var(--grad-hero); border: 1px solid rgba(108, 99, 255, 0.3); border-radius: var(--radius); padding: 20px; margin-top: 25px; color: #fff; text-align: center; position: relative; overflow: hidden;">
                <div style="position: absolute; right: -15px; bottom: -15px; font-size: 4rem; opacity: 0.15; transform: rotate(-15deg);"><i class="fas fa-crown"></i></div>
                <div style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; opacity: 0.9; margin-bottom: 4px;">Loyalty Club</div>
                <div style="font-size: 2.2rem; font-weight: 900; color: var(--accent);"><?= number_format($user['loyalty_points'] ?? 0) ?></div>
                <div style="font-size: 0.75rem; opacity: 0.8;">Available Points</div>
            </div>
        </div>

        <!-- MAIN ACCOUNT TABS / FORMS -->
        <div style="display: grid; gap: 30px;">
            
            <?php if (!empty($error)): ?>
                <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="badge badge-success" style="display: block; width: 100%; padding: 12px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5;">
                    <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= $success ?>
                </div>
            <?php endif; ?>

            <!-- DASHBOARD OVERVIEW -->
            <div class="glass-card" style="padding: 30px; border: 1px solid var(--border);">
                <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-shopping-bag" style="color: var(--primary)"></i> Recent Orders
                </h3>
                
                <?php if (empty($recentOrders)): ?>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; text-align: center; padding: 20px 0;">You haven't placed any orders yet. <a href="shop.php" style="color: var(--primary); font-weight: 700;">Start shopping!</a></p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid var(--border); color: var(--text-secondary);">
                                    <th style="padding: 12px 8px; font-weight: 600;">Order #</th>
                                    <th style="padding: 12px 8px; font-weight: 600;">Date</th>
                                    <th style="padding: 12px 8px; font-weight: 600;">Total</th>
                                    <th style="padding: 12px 8px; font-weight: 600;">Status</th>
                                    <th style="padding: 12px 8px; font-weight: 600; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr style="border-bottom: 1px solid var(--border);">
                                        <td style="padding: 16px 8px; font-weight: 700; color: var(--text-primary);"><?= $order['order_number'] ?></td>
                                        <td style="padding: 16px 8px; color: var(--text-secondary);"><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                                        <td style="padding: 16px 8px; font-weight: 700; color: var(--primary);"><?= price($order['total']) ?></td>
                                        <td style="padding: 16px 8px;"><?= orderStatusBadge($order['status']) ?></td>
                                        <td style="padding: 16px 8px; text-align: right;">
                                            <a href="order-tracking.php?order=<?= $order['order_number'] ?>" class="btn btn-outline btn-xs" style="padding: 6px 12px; font-size: 0.75rem;"><i class="fas fa-location-arrow"></i> Track</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- LOYALTY HISTORY -->
            <div class="glass-card" style="padding: 30px; border: 1px solid var(--border);">
                <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-award" style="color: var(--primary)"></i> Loyalty Transactions
                </h3>
                
                <?php if (empty($loyaltyHistory)): ?>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; text-align: center; padding: 20px 0;">No loyalty transactions recorded.</p>
                <?php else: ?>
                    <div style="display: grid; gap: 12px;">
                        <?php foreach ($loyaltyHistory as $t): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.02); border: 1px solid var(--border); padding: 14px 20px; border-radius: var(--radius);">
                                <div>
                                    <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-primary);"><?= $t['description'] ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= timeAgo($t['created_at']) ?></div>
                                </div>
                                <div style="font-size: 1.1rem; font-weight: 900; color: <?= in_array($t['type'], ['earn','bonus']) ? '#00e676' : '#ff1744' ?>;">
                                    <?= in_array($t['type'], ['earn','bonus']) ? '+' : '-' ?><?= $t['points'] ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PROFILE EDIT FORM -->
            <div class="glass-card" style="padding: 30px; border: 1px solid var(--border);">
                <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-user-edit" style="color: var(--primary)"></i> Edit Profile
                </h3>
                <form action="profile.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                        <div>
                            <label for="name" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">Full Name</label>
                            <input type="text" name="name" id="name" required value="<?= $user['name'] ?>" 
                                   style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);"
                                   onfocus="this.style.borderColor='var(--primary)';" onblur="this.style.borderColor='var(--border)';">
                        </div>
                        <div>
                            <label for="phone" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">Phone Number</label>
                            <input type="tel" name="phone" id="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                                   style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);"
                                   onfocus="this.style.borderColor='var(--primary)';" onblur="this.style.borderColor='var(--border)';">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 200px 1fr; gap: 20px; margin-bottom: 20px;">
                        <div>
                            <label for="city" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">City</label>
                            <select name="city" id="city" 
                                    style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); appearance: none; -webkit-appearance: none;">
                                <option value="" style="background: var(--bg-secondary);">Select City</option>
                                <?php foreach (['Karachi','Lahore','Islamabad','Rawalpindi','Peshawar','Quetta','Multan','Faisalabad'] as $c): ?>
                                    <option value="<?= $c ?>" <?= ($user['city'] ?? '') === $c ? 'selected' : '' ?> style="background: var(--bg-secondary);"><?= $c ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="avatar" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">Profile Avatar</label>
                            <input type="file" name="avatar" id="avatar" accept="image/*"
                                   style="width: 100%; padding: 8px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);">
                        </div>
                    </div>

                    <div style="margin-bottom: 24px;">
                        <label for="address" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">Shipping Address</label>
                        <textarea name="address" id="address" rows="2" style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-family: inherit; resize: vertical;"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save" style="margin-right: 6px;"></i> Save Profile Details</button>
                </form>
            </div>

            <!-- SECURITY CHANGE PASSWORD -->
            <div class="glass-card" style="padding: 30px; border: 1px solid var(--border);">
                <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-key" style="color: var(--primary)"></i> Change Password
                </h3>
                <form action="profile.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="update_password" value="1">
                    
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 24px;">
                        <div>
                            <label for="current_password" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">Current Password</label>
                            <input type="password" name="current_password" id="current_password" required
                                   style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);">
                        </div>
                        <div>
                            <label for="new_password" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">New Password</label>
                            <input type="password" name="new_password" id="new_password" required placeholder="Min. 6 chars"
                                   style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);">
                        </div>
                        <div>
                            <label for="confirm_password" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 8px;">Confirm New</label>
                            <input type="password" name="confirm_password" id="confirm_password" required
                                   style="width: 100%; padding: 10px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-outline btn-sm"><i class="fas fa-shield-alt" style="margin-right: 6px;"></i> Change Password</button>
                </form>
            </div>

        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
