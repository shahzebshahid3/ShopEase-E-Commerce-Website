<?php
// ============================================================
// ShopEase — Admin Fraud Detection Console
// ============================================================
$pageTitle = 'Fraud Control';
include 'header.php';

$error = '';
$success = '';

// Handle Resolve Flag
if (isset($_GET['resolve'])) {
    $flagId = (int)$_GET['resolve'];
    try {
        $stmt = $pdo->prepare("UPDATE fraud_flags SET is_resolved = 1 WHERE id = ?");
        if ($stmt->execute([$flagId])) {
            $success = 'Fraud flag marked as resolved.';
        } else {
            $error = 'Failed to update fraud flag.';
        }
    } catch (PDOException $e) {
        error_log('[Fraud Resolve] ' . $e->getMessage());
        $error = 'Database error while resolving flag. Please try again.';
    }
}

// Handle Suspend/Ban User (Deactivate User account)
if (isset($_GET['ban_user'])) {
    $banUserId = (int)$_GET['ban_user'];
    
    if (isset($currentAdmin['id']) && $banUserId === (int)$currentAdmin['id']) {
        $error = 'You cannot ban yourself!';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            if ($stmt->execute([$banUserId])) {
                // Also mark user's fraud flags as resolved since action was taken
                $pdo->prepare("UPDATE fraud_flags SET is_resolved = 1 WHERE user_id = ?")->execute([$banUserId]);
                $success = 'User account suspended and fraud flags resolved.';
            } else {
                $error = 'Failed to suspend user.';
            }
        } catch (PDOException $e) {
            error_log('[Fraud Ban] ' . $e->getMessage());
            $error = 'Database error while suspending user. The "is_active" column may be missing — please run migrate.php first.';
        }
    }
}

// Fetch fraud flags
$flags = [];
try {
    $stmt = $pdo->query("
        SELECT f.*, u.name AS user_name, u.email AS user_email, u.is_active AS user_active, o.order_number 
        FROM fraud_flags f 
        LEFT JOIN users u ON f.user_id = u.id 
        LEFT JOIN orders o ON f.order_id = o.id 
        ORDER BY f.is_resolved ASC, 
                 CASE f.severity 
                    WHEN 'high' THEN 1 
                    WHEN 'medium' THEN 2 
                    WHEN 'low' THEN 3 
                 END ASC, 
                 f.created_at DESC
    ");
    $flags = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[Fraud List] ' . $e->getMessage());
    $error = 'Could not load fraud flags. Please run <a href="../database/migrate.php" style="color:var(--primary);font-weight:700;">migrate.php</a> to update the database schema.';
}
?>

<?php if (!empty($error)): ?>
    <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal;">
        <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="badge badge-success" style="display: block; width: 100%; padding: 12px; margin-bottom: 20px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal;">
        <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?= $success ?>
    </div>
<?php endif; ?>

<!-- Overview Panel -->
<div style="background: rgba(255, 71, 87, 0.05); border: 1px solid rgba(255, 71, 87, 0.2); border-radius: var(--radius-xl); padding: 24px; margin-bottom: 30px; display: flex; align-items: center; gap: 20px;">
    <div style="font-size: 3rem; color: var(--danger);">🛡️</div>
    <div>
        <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.15rem; margin: 0 0 6px 0;">Fraud Detection & Suspicious Patterns</h3>
        <p style="color: var(--text-secondary); font-size: 0.825rem; margin: 0; line-height: 1.5;">ShopEase monitors customer behavior patterns, order volumes, card transactions, and rapid orders to flag suspicious activities for review. Manual verification of high-severity alerts is strongly advised.</p>
    </div>
</div>

<!-- LIST OF FRAUD ALERTS -->
<div style="display: grid; gap: 20px;">
    <?php if (empty($flags)): ?>
        <div class="glass-card" style="padding: 40px; text-align: center; border: 1px solid var(--border);">
            <div style="font-size: 3rem; margin-bottom: 12px;">✅</div>
            <h4 style="margin: 0 0 6px 0; font-size: 1.1rem;">All Clear! No Fraud Flags</h4>
            <p style="color: var(--text-secondary); font-size: 0.85rem; margin: 0;">No suspicious activities have been flagged by the AI engine.</p>
        </div>
    <?php else: ?>
        <?php foreach ($flags as $f): ?>
            <div class="fraud-card <?= $f['severity'] ?> <?= $f['is_resolved'] ? 'resolved' : '' ?>" 
                 style="position: relative; opacity: <?= $f['is_resolved'] ? '0.6' : '1' ?>; background: var(--bg-secondary); border: 1px solid var(--border); padding: 20px; border-radius: var(--radius); display: flex; justify-content: space-between; align-items: start; border-left: 4px solid <?= $f['severity'] === 'high' ? 'var(--danger)' : ($f['severity'] === 'medium' ? 'var(--warning)' : 'var(--info)') ?>;">
                
                <div style="display: flex; gap: 16px;">
                    <div style="font-size: 1.8rem; line-height: 1;">
                        <?php if ($f['severity'] === 'high'): ?>
                            🚨
                        <?php elseif ($f['severity'] === 'medium'): ?>
                            ⚠️
                        <?php else: ?>
                            ℹ️
                        <?php endif; ?>
                    </div>
                    
                    <div style="display: grid; gap: 6px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; color: var(--text-primary);">
                                <?= htmlspecialchars($f['flag_type']) ?>
                            </h4>
                            <span class="badge" style="font-size: 0.65rem; background: <?= $f['severity'] === 'high' ? 'var(--danger)' : ($f['severity'] === 'medium' ? 'var(--warning)' : 'var(--info)') ?>; color: #fff; text-transform: uppercase;">
                                <?= $f['severity'] ?> Severity
                            </span>
                            <?php if ($f['is_resolved']): ?>
                                <span class="badge badge-success" style="font-size: 0.65rem; text-transform: uppercase;">Resolved</span>
                            <?php endif; ?>
                        </div>
                        
                        <p style="color: var(--text-secondary); font-size: 0.85rem; margin: 0; line-height: 1.5;">
                            <?= htmlspecialchars($f['details']) ?>
                        </p>
                        
                        <div style="font-size: 0.72rem; color: var(--text-muted); display: flex; gap: 14px; margin-top: 4px;">
                            <span><i class="far fa-clock"></i> <?= timeAgo($f['created_at']) ?></span>
                            <?php if (!empty($f['user_name'])): ?>
                                <span><i class="far fa-user"></i> Customer: <strong><?= htmlspecialchars($f['user_name']) ?></strong> (<?= htmlspecialchars($f['user_email']) ?>)</span>
                            <?php endif; ?>
                            <?php if (!empty($f['order_number'])): ?>
                                <span><i class="fas fa-shopping-bag"></i> Order: <strong style="color:var(--primary);"><?= $f['order_number'] ?></strong></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Button Block -->
                <div style="display: flex; gap: 10px; align-items: center; flex-shrink: 0;">
                    <?php if (!$f['is_resolved']): ?>
                        <a href="fraud.php?resolve=<?= $f['id'] ?>" class="btn btn-outline btn-xs" style="font-size: 0.75rem; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-check"></i> Mark Resolved
                        </a>
                        <?php if (!empty($f['user_id']) && !empty($f['user_active'])): ?>
                            <a href="fraud.php?ban_user=<?= $f['user_id'] ?>" class="btn btn-primary btn-xs" style="background: var(--danger); border-color: var(--danger); font-size: 0.75rem; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;"
                               onclick="return confirm('Are you sure you want to suspend this user? This will disable their login access.')">
                                <i class="fas fa-user-slash"></i> Suspend User
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
