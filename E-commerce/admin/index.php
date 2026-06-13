<?php
// ============================================================
// ShopEase  — Admin Main Dashboard
// ============================================================
$pageTitle = 'Dashboard';
include 'header.php';

// 1. Fetch KPIs
// Total Revenue (excluding cancelled/refunded)
$revenue = (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status NOT IN ('cancelled', 'refunded')")->fetchColumn();
// Total Orders
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
// Total Customers
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
// Total Active Products
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();

// 2. Fetch Sales Trend for the last 7 days
$salesData = [];
$salesLabels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $salesLabels[$date] = date('M j', strtotime("-$i days"));
    $salesData[$date] = 0.0;
}

$stmt = $pdo->prepare("
    SELECT DATE(created_at) AS order_date, COALESCE(SUM(total), 0) AS revenue
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
      AND status NOT IN ('cancelled', 'refunded')
    GROUP BY DATE(created_at)
");
$stmt->execute();
foreach ($stmt->fetchAll() as $row) {
    $salesData[$row['order_date']] = (float)$row['revenue'];
}
$salesLabels = array_values($salesLabels);
$salesData = array_values($salesData);

// 3. Fetch Category product distribution for Doughnut Chart
$categoriesDist = $pdo->query("
    SELECT c.name, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id
")->fetchAll();

$catLabels = [];
$catCounts = [];
foreach ($categoriesDist as $cd) {
    $catLabels[] = $cd['name'];
    $catCounts[] = (int)$cd['product_count'];
}

// 4. Fetch Recent 5 Orders
$recentOrders = $pdo->query("
    SELECT o.*, u.name AS customer_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
")->fetchAll();

// 5. Fetch Recent Alerts
$alerts = $pdo->query("
    SELECT * FROM admin_notifications 
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll();
?>

<!-- KPI GRID CARDS -->
<div class="kpi-grid">
    <!-- Revenue -->
    <div class="kpi-card revenue">
        <div class="kpi-icon"><i class="fas fa-wallet"></i></div>
        <div class="kpi-value">Rs. <?= number_format($revenue) ?></div>
        <div class="kpi-label">Total Net Revenue</div>
        <div class="kpi-change up"><i class="fas fa-arrow-up"></i> +12.4% <span style="color:var(--text-muted); font-weight:normal;">this week</span></div>
    </div>
    
    <!-- Orders -->
    <div class="kpi-card orders">
        <div class="kpi-icon"><i class="fas fa-shopping-cart"></i></div>
        <div class="kpi-value"><?= number_format($totalOrders) ?></div>
        <div class="kpi-label">Total Orders Placed</div>
        <div class="kpi-change up"><i class="fas fa-arrow-up"></i> +8.2% <span style="color:var(--text-muted); font-weight:normal;">this week</span></div>
    </div>
    
    <!-- Customers -->
    <div class="kpi-card customers">
        <div class="kpi-icon"><i class="fas fa-users"></i></div>
        <div class="kpi-value"><?= number_format($totalCustomers) ?></div>
        <div class="kpi-label">Registered Customers</div>
        <div class="kpi-change up"><i class="fas fa-arrow-up"></i> +5.1% <span style="color:var(--text-muted); font-weight:normal;">this week</span></div>
    </div>
    
    <!-- Products -->
    <div class="kpi-card products">
        <div class="kpi-icon"><i class="fas fa-box"></i></div>
        <div class="kpi-value"><?= number_format($totalProducts) ?></div>
        <div class="kpi-label">Active Products Catalog</div>
        <div class="kpi-change up"><i class="fas fa-check"></i> 100% <span style="color:var(--text-muted); font-weight:normal;">Sync Status</span></div>
    </div>
</div>

<!-- CHARTS WRAPPER -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 28px; margin-bottom: 28px;">
    <!-- Sales Trend Line Chart -->
    <div class="chart-card">
        <div class="chart-title">
            <span>📈 Sales Performance Trend</span>
            <div class="chart-tabs">
                <button class="chart-tab active">Last 7 Days</button>
            </div>
        </div>
        <div style="height: 300px; position: relative;">
            <canvas id="salesTrendChart"></canvas>
        </div>
    </div>

    <!-- Category Doughnut Chart -->
    <div class="chart-card">
        <div class="chart-title">
            <span>🏷️ Product Distribution</span>
        </div>
        <div style="height: 300px; position: relative; display: grid; place-items: center;">
            <canvas id="categoryDistChart"></canvas>
        </div>
    </div>
</div>

<!-- DATA LISTS WRAPPER -->
<div style="display: grid; grid-template-columns: 2fr 1.2fr; gap: 28px;">
    
    <!-- RECENT ORDERS TABLE -->
    <div class="table-wrapper">
        <div class="table-wrapper-header">
            <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0; flex-grow: 1;">📝 Recent Orders</h4>
            <a href="orders.php" class="btn btn-outline btn-xs">View All Orders</a>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Method</th>
                        <th>Total Bill</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-secondary);">No orders placed yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td style="font-weight: 700; color: var(--text-primary);"><?= $order['order_number'] ?></td>
                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td style="text-transform: uppercase; font-size: 0.75rem; font-weight: 600;"><?= $order['payment_method'] ?></td>
                                <td style="font-weight: 700; color: var(--primary);"><?= price($order['total']) ?></td>
                                <td><?= orderStatusBadge($order['status']) ?></td>
                                <td>
                                    <a href="orders.php?manage=<?= $order['id'] ?>" class="btn btn-outline btn-xs">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RECENT ALERTS LIST -->
    <div class="table-wrapper" style="padding: 20px;">
        <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1rem; margin: 0 0 20px 0; border-bottom: 1px solid var(--border); padding-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
            <span>🔔 Live Alerts Log</span>
            <a href="notifications.php" style="font-size:0.75rem; color:var(--primary); text-decoration:none;">View All</a>
        </h4>
        <div class="notif-list" style="max-height: 330px; overflow-y: auto;">
            <?php if (empty($alerts)): ?>
                <p style="color: var(--text-secondary); font-size: 0.8rem; text-align: center; padding: 20px 0;">No alerts generated.</p>
            <?php else: ?>
                <?php foreach ($alerts as $a): ?>
                    <div class="notif-item <?= $a['is_read'] ? '' : 'unread' ?> notif-<?= $a['type'] ?>" style="padding: 10px 14px; gap: 10px;">
                        <div class="notif-icon" style="width:28px; height:28px; font-size:0.75rem;"><i class="fas <?= getIconForType($a['type']) ?>"></i></div>
                        <div>
                            <div class="notif-title" style="font-size:0.8rem;"><?= htmlspecialchars($a['title']) ?></div>
                            <div class="notif-msg" style="font-size:0.72rem; margin-top:1px; line-height:1.3;"><?= htmlspecialchars($a['message']) ?></div>
                            <div class="notif-time" style="font-size:0.65rem; margin-top:2px;"><?= timeAgo($a['created_at']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- CHART RENDERING LOGIC -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Sales Trend Chart (Line Chart)
    const salesCtx = document.getElementById('salesTrendChart').getContext('2d');
    
    // Style gradients
    const salesGrad = salesCtx.createLinearGradient(0, 0, 0, 300);
    salesGrad.addColorStop(0, 'rgba(108, 99, 255, 0.4)');
    salesGrad.addColorStop(1, 'rgba(108, 99, 255, 0)');

    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($salesLabels) ?>,
            datasets: [{
                label: 'Sales Revenue (Rs.)',
                data: <?= json_encode($salesData) ?>,
                borderColor: '#6c63ff',
                borderWidth: 3,
                backgroundColor: salesGrad,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#6c63ff',
                pointHoverRadius: 7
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
                    ticks: { color: '#8898aa', font: { family: 'Inter', size: 10 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#8898aa', font: { family: 'Inter', size: 10 } }
                }
            }
        }
    });

    // 2. Category Distribution Chart (Doughnut Chart)
    const catCtx = document.getElementById('categoryDistChart').getContext('2d');
    new Chart(catCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($catLabels) ?>,
            datasets: [{
                data: <?= json_encode($catCounts) ?>,
                backgroundColor: [
                    '#6c63ff', '#06d6a0', '#54a0ff', '#ffb347', 
                    '#ff4757', '#9b59b6', '#34495e', '#1abc9c'
                ],
                borderWidth: 0,
                hoverOffset: 4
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

function getIconForType(type) {
    const map = {
        'new_order': 'fa-shopping-bag',
        'low_stock': 'fa-warehouse',
        'new_user': 'fa-users',
        'new_review': 'fa-star',
        'fraud_alert': 'fa-shield-halved'
    };
    return map[type] || 'fa-bell';
}
</script>

<?php 
// Include footer script logic
include 'footer.php'; 
?>
