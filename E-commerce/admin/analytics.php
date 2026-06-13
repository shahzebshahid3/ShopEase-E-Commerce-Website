<?php
// ============================================================
// ShopEase — Admin Sales Analytics Dashboard
// ============================================================
$pageTitle = 'Sales Analytics';
include 'header.php';

// 1. Fetch Top Selling Products
$topSelling = $pdo->query("
    SELECT oi.product_name, SUM(oi.quantity) AS units_sold, SUM(oi.total) AS total_revenue, p.thumbnail 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY oi.product_id 
    ORDER BY units_sold DESC 
    LIMIT 5
")->fetchAll();

// 2. Fetch Payment Method stats
$pmStats = $pdo->query("
    SELECT payment_method, COUNT(id) AS count, COALESCE(SUM(total), 0) AS total_revenue 
    FROM orders 
    GROUP BY payment_method
")->fetchAll();

$pmLabels = [];
$pmCounts = [];
$pmRevenue = [];
foreach ($pmStats as $stat) {
    $pmLabels[] = strtoupper($stat['payment_method']);
    $pmCounts[] = (int)$stat['count'];
    $pmRevenue[] = (float)$stat['total_revenue'];
}

// 3. Fetch orders status breakdown
$statusBreakdown = $pdo->query("
    SELECT status, COUNT(id) AS count 
    FROM orders 
    GROUP BY status
")->fetchAll();

$statusLabels = [];
$statusCounts = [];
foreach ($statusBreakdown as $sb) {
    $statusLabels[] = ucfirst($sb['status']);
    $statusCounts[] = (int)$sb['count'];
}
?>

<!-- ANALYTICS CARDS GRID -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-bottom: 28px;">
    <!-- Payment Methods Breakdown Chart -->
    <div class="chart-card">
        <div class="chart-title">
            <span>💳 Sales by Payment Method</span>
        </div>
        <div style="height: 280px; position: relative;">
            <canvas id="paymentMethodChart"></canvas>
        </div>
    </div>

    <!-- Order Status Distribution -->
    <div class="chart-card">
        <div class="chart-title">
            <span>📦 Order Delivery Statuses</span>
        </div>
        <div style="height: 280px; position: relative;">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
</div>

<!-- TOP SELLING PRODUCTS -->
<div class="table-wrapper">
    <div class="table-wrapper-header">
        <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">🔥 Top Selling Products</h4>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Units Sold</th>
                    <th>Gross Revenue Generated</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topSelling)): ?>
                    <tr>
                        <td colspan="3" style="text-align: center; color: var(--text-secondary);">No sales data available.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($topSelling as $p): ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <img src="<?= htmlspecialchars($p['thumbnail']) ?>" alt="Product" onerror="this.src='https://via.placeholder.com/40'">
                                    <div style="font-weight: 700; color: var(--text-primary);"><?= htmlspecialchars($p['product_name']) ?></div>
                                </div>
                            </td>
                            <td style="font-weight: 700; color: var(--accent);"><?= number_format($p['units_sold']) ?> units</td>
                            <td style="font-weight: 800; color: var(--primary);"><?= price($p['total_revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Payment Method Chart (Bar Chart)
    const pmCtx = document.getElementById('paymentMethodChart').getContext('2d');
    new Chart(pmCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($pmLabels) ?>,
            datasets: [{
                label: 'Gross revenue (Rs.)',
                data: <?= json_encode($pmRevenue) ?>,
                backgroundColor: 'rgba(108, 99, 255, 0.65)',
                borderColor: '#6c63ff',
                borderWidth: 2,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#8898aa', font: { family: 'Inter', size: 9 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#8898aa', font: { family: 'Inter', size: 9 } }
                }
            }
        }
    });

    // 2. Status Distribution (Pie Chart)
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'pie',
        data: {
            labels: <?= json_encode($statusLabels) ?>,
            datasets: [{
                data: <?= json_encode($statusCounts) ?>,
                backgroundColor: [
                    '#ffb347', '#54a0ff', '#6c63ff', '#9b59b6', '#06d6a0', '#ff4757', '#34495e'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#8898aa',
                        font: { family: 'Inter', size: 9 },
                        padding: 10
                    }
                }
            }
        }
    });
});
</script>

<?php include 'footer.php'; ?>
