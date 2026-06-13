<?php
// ============================================================
// ShopEase — Admin Review Moderation Dashboard
// ============================================================
$pageTitle = 'Reviews Moderation';
include 'header.php';

$error = '';
$success = '';

// Handle Delete Review
if (isset($_GET['delete'])) {
    $rId = (int)$_GET['delete'];
    
    // Fetch product_id first to recalculate rating later
    $stmt = $pdo->prepare("SELECT product_id FROM reviews WHERE id = ?");
    $stmt->execute([$rId]);
    $productId = (int)$stmt->fetchColumn();

    $stmtDel = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    if ($stmtDel->execute([$rId])) {
        if ($productId > 0) {
            updateProductRating($productId);
        }
        $success = 'Review deleted successfully!';
    } else {
        $error = 'Failed to delete review.';
    }
}

// Handle Toggle Approval Status
if (isset($_GET['toggle_approval'])) {
    $rId = (int)$_GET['toggle_approval'];

    // Fetch review and product_id
    $stmt = $pdo->prepare("SELECT product_id, is_approved FROM reviews WHERE id = ?");
    $stmt->execute([$rId]);
    $rev = $stmt->fetch();

    if ($rev) {
        $newApproval = ($rev['is_approved']) ? 0 : 1;
        $stmtUpdate = $pdo->prepare("UPDATE reviews SET is_approved = ? WHERE id = ?");
        if ($stmtUpdate->execute([$newApproval, $rId])) {
            updateProductRating($rev['product_id']);
            $success = 'Review approval status updated!';
        } else {
            $error = 'Failed to update approval status.';
        }
    } else {
        $error = 'Review not found.';
    }
}

// Fetch all reviews
$reviews = $pdo->query("
    SELECT r.*, u.name AS user_name, p.name AS product_name, p.thumbnail AS product_thumbnail 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    JOIN products p ON r.product_id = p.id 
    ORDER BY r.created_at DESC
")->fetchAll();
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
        <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">⭐ Product Review Moderation</h4>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product Details</th>
                    <th>Customer</th>
                    <th>Rating</th>
                    <th>Comment Details</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reviews)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-secondary);">No reviews posted.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reviews as $r): ?>
                        <tr style="transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.01)';" onmouseout="this.style.background='transparent';">
                            <td>
                                <div class="product-cell">
                                    <img src="<?= htmlspecialchars($r['product_thumbnail']) ?>" alt="Product" onerror="this.src='https://via.placeholder.com/40'">
                                    <div style="font-weight: 700; color: var(--text-primary); max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($r['product_name']) ?></div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($r['user_name']) ?></td>
                            <td><?= starRating($r['rating'], false) ?></td>
                            <td style="max-width: 300px; white-space: normal; line-height: 1.4;">
                                <?php if (!empty($r['title'])): ?>
                                    <div style="font-weight: 700; color: var(--text-primary); font-size: 0.8rem; margin-bottom: 2px;"><?= htmlspecialchars($r['title']) ?></div>
                                <?php endif; ?>
                                <span style="font-size: 0.8rem; color: var(--text-secondary);"><?= htmlspecialchars($r['body']) ?></span>
                            </td>
                            <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <a href="reviews.php?toggle_approval=<?= $r['id'] ?>" class="btn <?= $r['is_approved'] ? 'btn-primary' : 'btn-outline' ?> btn-xs" style="padding: 4px 8px; font-size: 0.7rem;">
                                    <?= $r['is_approved'] ? 'Approved' : 'Disapproved' ?>
                                </a>
                            </td>
                            <td style="text-align: right;">
                                <a href="reviews.php?delete=<?= $r['id'] ?>" class="btn btn-outline btn-xs" style="border-color:transparent; color:var(--danger);" onclick="return confirm('Are you sure you want to delete this review?')" title="Delete Review"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>
