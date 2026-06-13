<?php
// ============================================================
// ShopEase — Admin User Roles & Account Listing
// ============================================================
$pageTitle = 'Registered Users';
include 'header.php';

$error = '';
$success = '';

// Handle Role Updates
if (isset($_GET['toggle_role']) && isset($_GET['toggle_id']) && isset($_GET['current_role'])) {
    $tId = (int)$_GET['toggle_id'];
    $role = sanitize($_GET['current_role']);
    
    // Check if demoting self
    if ($role === 'admin' && $tId === $currentAdmin['id']) {
        $error = 'You cannot demote or modify your own administrator role!';
    } else {
        if ($role === 'admin') {
            // Demote Admin to Customer
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
            $stmt->execute([$tId]);
            $adminUser = $stmt->fetch();
            
            if ($adminUser) {
                if ($adminUser['email'] === $currentAdmin['email']) {
                    $error = 'You cannot demote yourself!';
                } else {
                    try {
                        $pdo->beginTransaction();
                        // Copy to users
                        $stmtInsert = $pdo->prepare("INSERT INTO users (name, email, password, phone, email_verified) VALUES (?, ?, ?, ?, 1)");
                        $stmtInsert->execute([$adminUser['name'], $adminUser['email'], $adminUser['password'], $adminUser['phone']]);
                        // Delete from admins
                        $stmtDelete = $pdo->prepare("DELETE FROM admins WHERE id = ?");
                        $stmtDelete->execute([$tId]);
                        $pdo->commit();
                        $success = "Administrator '{$adminUser['name']}' demoted to Customer.";
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error = 'Failed to demote administrator: ' . $e->getMessage();
                    }
                }
            } else {
                $error = 'Administrator not found.';
            }
        } else {
            // Promote Customer to Admin
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$tId]);
            $customerUser = $stmt->fetch();
            
            if ($customerUser) {
                try {
                    $pdo->beginTransaction();
                    // Copy to admins
                    $username = explode('@', $customerUser['email'])[0];
                    $stmtInsert = $pdo->prepare("INSERT INTO admins (username, name, email, password, phone) VALUES (?, ?, ?, ?, ?)");
                    $stmtInsert->execute([$username, $customerUser['name'], $customerUser['email'], $customerUser['password'], $customerUser['phone']]);
                    // Delete from users
                    $stmtDelete = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmtDelete->execute([$tId]);
                    $pdo->commit();
                    $success = "Customer '{$customerUser['name']}' promoted to Administrator.";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Failed to promote customer: ' . $e->getMessage();
                }
            } else {
                $error = 'Customer not found.';
            }
        }
    }
}

// Pagination logic
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Fetch users and admins with specific columns using UNION and pagination
$stmt = $pdo->prepare("
    SELECT id, avatar, name, email, phone, city, loyalty_points, created_at, 'customer' AS role FROM users
    UNION ALL
    SELECT id, avatar, COALESCE(name, username) AS name, email, phone, NULL AS city, 0 AS loyalty_points, created_at, 'admin' AS role FROM admins
    ORDER BY created_at DESC LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();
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

<div class="table-wrapper">
    <div class="table-wrapper-header">
        <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">👥 Users & Accounts Directory</h4>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User Profile</th>
                    <th>Email Address</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Loyalty Points</th>
                    <th>Role</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr style="transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.01)';" onmouseout="this.style.background='transparent';">
                        <td style="font-weight: 700; color: var(--text-muted);"><?= $u['id'] ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 36px; height: 36px; border-radius: 50%; overflow: hidden; background: var(--bg-secondary); border: 1px solid var(--border); display: grid; place-items: center;">
                                    <?php if ($u['avatar']): ?>
                                        <img src="../<?= $u['avatar'] ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="font-weight: 800; color: var(--primary); font-size: 0.85rem;"><?= strtoupper(substr($u['name'], 0, 1)) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div style="font-weight: 700; color: var(--text-primary);"><?= htmlspecialchars($u['name']) ?></div>
                                    <span style="font-size: 0.7rem; color: var(--text-muted);">Joined <?= date('M Y', strtotime($u['created_at'])) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= htmlspecialchars($u['phone'] ?: '—') ?></td>
                        <td><?= htmlspecialchars($u['city'] ?: '—') ?></td>
                        <td style="font-weight: 700; color: var(--accent);">💎 <?= number_format($u['loyalty_points'] ?? 0) ?></td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'badge-danger' : 'badge-primary' ?>" style="text-transform: uppercase; font-size: 0.65rem;">
                                <?= $u['role'] ?>
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <?php if ($u['email'] !== $currentAdmin['email']): ?>
                                <a href="users.php?toggle_role=1&toggle_id=<?= $u['id'] ?>&current_role=<?= $u['role'] ?>" class="btn btn-outline btn-xs" style="padding: 6px 12px; font-size: 0.75rem;">
                                    Make <?= $u['role'] === 'admin' ? 'Customer' : 'Admin' ?>
                                </a>
                            <?php else: ?>
                                <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Myself</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="display: flex; justify-content: space-between; padding: 15px 20px; background: var(--bg-secondary); border-top: 1px solid var(--border); border-bottom-left-radius: var(--radius); border-bottom-right-radius: var(--radius);">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>" class="btn btn-outline btn-sm" style="padding: 6px 12px; font-size: 0.8rem;">&laquo; Previous</a>
        <?php else: ?>
            <div></div>
        <?php endif; ?>
        
        <?php if (count($users) === $perPage): ?>
            <a href="?page=<?= $page + 1 ?>" class="btn btn-outline btn-sm" style="padding: 6px 12px; font-size: 0.8rem;">Next &raquo;</a>
        <?php else: ?>
            <div></div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
