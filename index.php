<?php
/**
 * Dashboard — SwiftPOS
 * Main overview with stats, recent sales & low stock alerts
 */
require_once 'config.php';

// Fetch stats
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalCategories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalSales = $pdo->query("SELECT COUNT(*) FROM sales")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM sales")->fetchColumn();
$totalCost = $pdo->query("SELECT COALESCE(SUM(s.quantity * p.cost_price), 0) FROM sales s LEFT JOIN products p ON s.product_id = p.id")->fetchColumn();
$totalProfit = $totalRevenue - $totalCost;
$lowStockProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();

// Recent sales
$recentSales = $pdo->query("
    SELECT s.*, p.name as product_name 
    FROM sales s 
    LEFT JOIN products p ON s.product_id = p.id 
    ORDER BY s.sale_date DESC 
    LIMIT 8
")->fetchAll();

// Low stock items
$lowStockItems = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.stock <= 5 
    ORDER BY p.stock ASC 
    LIMIT 5
")->fetchAll();

// Today's stats
$todaySales = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM sales WHERE DATE(sale_date) = CURDATE()")->fetchColumn();
$todayOrders = $pdo->query("SELECT COUNT(*) FROM sales WHERE DATE(sale_date) = CURDATE()")->fetchColumn();

$currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SwiftPOS Dashboard - Sales overview and inventory stats">
    <title>Dashboard | SwiftPOS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <button class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <div class="app-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-logo">
                <h1><i class="fas fa-bolt"></i> SwiftPOS</h1>
                <span>Point of Sale</span>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-label">Main</div>
                <a href="index.php" class="nav-item active">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
                <a href="pos.php" class="nav-item">
                    <i class="fas fa-cash-register"></i> POS Terminal
                </a>
                <div class="nav-label">Management</div>
                <a href="products.php" class="nav-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="sales.php" class="nav-item">
                    <i class="fas fa-receipt"></i> Sales History
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h2>Dashboard</h2>
                    <p>Welcome back! Here's your sales overview.</p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="pos.php" class="btn btn-primary"><i class="fas fa-cash-register"></i> Open POS</a>
                    <a href="products.php" class="btn btn-success"><i class="fas fa-plus"></i> Add Product</a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card teal animate-in">
                    <div class="stat-card-header">
                        <span class="label">Total Revenue</span>
                        <div class="stat-icon teal"><i class="fas fa-dollar-sign"></i></div>
                    </div>
                    <div class="stat-value">Rs <?= number_format($totalRevenue, 0) ?></div>
                    <div class="stat-change">Today: Rs <?= number_format($todaySales, 0) ?></div>
                </div>
                <div class="stat-card purple animate-in">
                    <div class="stat-card-header">
                        <span class="label">Profit</span>
                        <div class="stat-icon purple"><i class="fas fa-chart-line"></i></div>
                    </div>
                    <div class="stat-value">Rs <?= number_format($totalProfit, 0) ?></div>
                    <div class="stat-change"><?= $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 1) : 0 ?>% margin</div>
                </div>
                <div class="stat-card orange animate-in">
                    <div class="stat-card-header">
                        <span class="label">Total Sales</span>
                        <div class="stat-icon orange"><i class="fas fa-receipt"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($totalSales) ?></div>
                    <div class="stat-change"><?= $todayOrders ?> orders today</div>
                </div>
                <div class="stat-card blue animate-in">
                    <div class="stat-card-header">
                        <span class="label">Products</span>
                        <div class="stat-icon blue"><i class="fas fa-box"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($totalProducts) ?></div>
                    <div class="stat-change" style="color: <?= $lowStockProducts > 0 ? 'var(--warning)' : 'var(--success)' ?>">
                        <?= $lowStockProducts ?> low stock items
                    </div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Sales -->
                <div class="glass-card animate-in">
                    <div class="glass-card-header">
                        <h3><i class="fas fa-clock" style="color: var(--accent-secondary); margin-right: 8px;"></i>Recent Sales</h3>
                        <a href="sales.php" class="btn btn-outline btn-sm">View All</a>
                    </div>
                    <?php if (empty($recentSales)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <h4>No sales yet</h4>
                            <p>Sales will appear here once you process them via POS.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Qty</th>
                                        <th>Total</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentSales as $sale): ?>
                                    <tr>
                                        <td>
                                            <span class="product-name"><?= htmlspecialchars($sale['product_name'] ?? 'Deleted Product') ?></span>
                                        </td>
                                        <td><?= $sale['quantity'] ?></td>
                                        <td><span class="price">Rs <?= number_format($sale['total_price'], 0) ?></span></td>
                                        <td style="color: var(--text-muted); font-size: 0.8rem;"><?= date('M d, H:i', strtotime($sale['sale_date'])) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Low Stock Alerts -->
                <div class="glass-card animate-in">
                    <div class="glass-card-header">
                        <h3><i class="fas fa-exclamation-triangle" style="color: var(--warning); margin-right: 8px;"></i>Low Stock Alerts</h3>
                        <a href="products.php" class="btn btn-outline btn-sm">View All</a>
                    </div>
                    <?php if (empty($lowStockItems)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h4>All stocked up!</h4>
                            <p>No products with low stock levels.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Category</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lowStockItems as $item): ?>
                                    <tr>
                                        <td><span class="product-name"><?= htmlspecialchars($item['name']) ?></span></td>
                                        <td style="font-size: 0.82rem;"><?= htmlspecialchars($item['category_name'] ?? 'Uncategorized') ?></td>
                                        <td>
                                            <strong style="color: <?= $item['stock'] == 0 ? 'var(--danger)' : 'var(--warning)' ?>">
                                                <?= $item['stock'] ?>
                                            </strong>
                                            <div class="stock-bar">
                                                <div class="stock-bar-fill <?= $item['stock'] == 0 ? 'low' : 'medium' ?>" 
                                                     style="width: <?= min(($item['stock'] / 10) * 100, 100) ?>%"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($item['stock'] == 0): ?>
                                                <span class="badge badge-danger">Out of Stock</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Low Stock</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
