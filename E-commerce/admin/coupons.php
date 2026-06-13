<?php
// ============================================================
// ShopEase — Admin Discount Coupon Management
// ============================================================
$pageTitle = 'Discount Coupons';
include 'header.php';

$error = '';
$success = '';

// Handle Delete Coupon
if (isset($_GET['delete'])) {
    $cId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
    if ($stmt->execute([$cId])) {
        $success = 'Coupon deleted successfully!';
    } else {
        $error = 'Failed to delete coupon.';
    }
}

// Handle Toggle Status
if (isset($_GET['toggle_status'])) {
    $cId = (int)$_GET['toggle_status'];
    $stmt = $pdo->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?");
    if ($stmt->execute([$cId])) {
        $success = 'Coupon status toggled!';
    } else {
        $error = 'Failed to toggle coupon status.';
    }
}

// Handle Add Coupon POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coupon'])) {
    $code        = strtoupper(sanitize($_POST['code'] ?? ''));
    $type        = sanitize($_POST['type'] ?? 'percentage');
    $value       = (float)($_POST['value'] ?? 0);
    $minOrder    = (float)($_POST['min_order'] ?? 0);
    $maxDiscount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
    $usageLimit  = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
    $expiresAt   = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    $token       = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($code) || $value <= 0) {
        $error = 'Code and value are required.';
    } else {
        // Check duplicate code
        $stmt = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
        $stmt->execute([$code]);
        if ($stmt->fetch()) {
            $error = 'Coupon code already exists.';
        } else {
            $stmtInsert = $pdo->prepare("
                INSERT INTO coupons (code, type, value, min_order, max_discount, usage_limit, expires_at, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ");
            if ($stmtInsert->execute([$code, $type, $value, $minOrder, $maxDiscount, $usageLimit, $expiresAt])) {
                $success = 'Coupon created successfully!';
            } else {
                $error = 'Failed to create coupon.';
            }
        }
    }
}

// Fetch all coupons
$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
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

<div style="display: grid; grid-template-columns: 1fr 340px; gap: 30px; align-items: start;">
    
    <!-- LEFT: COUPONS LIST -->
    <div class="table-wrapper">
        <div class="table-wrapper-header">
            <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">🏷️ Active Coupons</h4>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Min Order</th>
                        <th>Used / Limit</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($coupons)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--text-secondary);">No coupons created yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($coupons as $c): ?>
                            <tr>
                                <td style="font-weight: 700; font-family: monospace; font-size: 0.95rem; color: var(--text-primary);"><?= htmlspecialchars($c['code']) ?></td>
                                <td style="text-transform: capitalize; font-size: 0.8rem;"><?= $c['type'] ?></td>
                                <td style="font-weight: 700; color: var(--primary);">
                                    <?= ($c['type'] === 'percentage') ? $c['value'] . '%' : price($c['value']) ?>
                                </td>
                                <td><?= price($c['min_order']) ?></td>
                                <td style="font-size: 0.8rem; color: var(--text-secondary);">
                                    <?= $c['used_count'] ?> / <?= $c['usage_limit'] ?: '∞' ?>
                                </td>
                                <td style="font-size: 0.8rem;">
                                    <?= $c['expires_at'] ? date('M j, Y', strtotime($c['expires_at'])) : '<span style="color:var(--text-muted);">Never</span>' ?>
                                </td>
                                <td>
                                    <a href="coupons.php?toggle_status=<?= $c['id'] ?>" class="btn <?= $c['is_active'] ? 'btn-primary' : 'btn-outline' ?> btn-xs" style="padding:4px 8px; font-size:0.7rem;">
                                        <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
                                    </a>
                                </td>
                                <td style="text-align: right;">
                                    <a href="coupons.php?delete=<?= $c['id'] ?>" class="btn btn-outline btn-xs" style="border-color:transparent; color:var(--danger);" onclick="return confirm('Are you sure you want to delete this coupon?')" title="Delete"><i class="fas fa-trash-alt"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIGHT: ADD NEW COUPON FORM -->
    <div class="glass-card" style="padding: 24px; border: 1px solid var(--border);">
        <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid var(--border); padding-bottom: 10px;">
            <i class="fas fa-plus-circle" style="color: var(--primary); margin-right: 6px;"></i> Create New Coupon
        </h4>
        <form action="coupons.php" method="POST" style="display: grid; gap: 16px;">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="add_coupon" value="1">
            
            <div>
                <label for="cCode" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Coupon Code *</label>
                <input type="text" name="code" id="cCode" required placeholder="e.g. SAVE20, FLAT1000"
                       style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; text-transform: uppercase;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label for="cType" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Type *</label>
                    <select name="type" id="cType" required style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                        <option value="percentage">Percentage</option>
                        <option value="fixed">Fixed Amount</option>
                    </select>
                </div>
                <div>
                    <label for="cVal" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Value *</label>
                    <input type="number" name="value" id="cVal" required min="0" placeholder="e.g. 20 (for 20%)"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label for="cMin" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Min Order (Rs.)</label>
                    <input type="number" name="min_order" id="cMin" value="0" min="0"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
                <div>
                    <label for="cMax" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Max Discount (Rs.)</label>
                    <input type="number" name="max_discount" id="cMax" placeholder="Optional" min="0"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 10px;">
                <div>
                    <label for="cLimit" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Usage Limit</label>
                    <input type="number" name="usage_limit" id="cLimit" placeholder="No limit" min="1"
                           style="width: 100%; padding: 8px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem;">
                </div>
                <div>
                    <label for="cExpiry" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Expiry Date</label>
                    <input type="date" name="expires_at" id="cExpiry"
                           style="width: 100%; padding: 7px 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; font-family: inherit;">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="padding: 12px; font-weight: 700; font-size: 0.9rem; margin-top: 10px;">
                <i class="fas fa-plus"></i> Create Coupon
            </button>
        </form>
    </div>

</div>

<?php include 'footer.php'; ?>
