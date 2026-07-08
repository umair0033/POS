<?php
/**
 * Sales History — SwiftPOS
 * View all transactions, void/delete sales
 */
require_once 'config.php';

// Fetch sales with product names
$sales = $pdo->query("
    SELECT s.*, p.name as product_name, p.image as product_image 
    FROM sales s 
    LEFT JOIN products p ON s.product_id = p.id 
    ORDER BY s.sale_date DESC
")->fetchAll();

// Stats
$totalSalesAmount = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM sales")->fetchColumn();
$todaySalesAmount = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM sales WHERE DATE(sale_date) = CURDATE()")->fetchColumn();
$todaySalesCount = $pdo->query("SELECT COUNT(*) FROM sales WHERE DATE(sale_date) = CURDATE()")->fetchColumn();
$avgOrderValue = $pdo->query("SELECT COALESCE(AVG(total_price), 0) FROM sales")->fetchColumn();

$currentPage = 'sales';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SwiftPOS - Sales History & Transaction Records">
    <title>Sales History | SwiftPOS</title>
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
                <a href="index.php" class="nav-item">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
                <a href="pos.php" class="nav-item">
                    <i class="fas fa-cash-register"></i> POS Terminal
                </a>
                <div class="nav-label">Management</div>
                <a href="products.php" class="nav-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="sales.php" class="nav-item active">
                    <i class="fas fa-receipt"></i> Sales History
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h2>Sales History</h2>
                    <p>View and manage all sales transactions</p>
                </div>
                <a href="pos.php" class="btn btn-primary"><i class="fas fa-cash-register"></i> Open POS</a>
            </div>

            <!-- Sales Stats -->
            <div class="stats-grid">
                <div class="stat-card teal animate-in">
                    <div class="stat-card-header">
                        <span class="label">Total Revenue</span>
                        <div class="stat-icon teal"><i class="fas fa-dollar-sign"></i></div>
                    </div>
                    <div class="stat-value">Rs <?= number_format($totalSalesAmount, 0) ?></div>
                    <div class="stat-change"><?= count($sales) ?> total orders</div>
                </div>
                <div class="stat-card purple animate-in">
                    <div class="stat-card-header">
                        <span class="label">Today's Sales</span>
                        <div class="stat-icon purple"><i class="fas fa-calendar-day"></i></div>
                    </div>
                    <div class="stat-value">Rs <?= number_format($todaySalesAmount, 0) ?></div>
                    <div class="stat-change"><?= $todaySalesCount ?> orders today</div>
                </div>
                <div class="stat-card orange animate-in">
                    <div class="stat-card-header">
                        <span class="label">Avg Order Value</span>
                        <div class="stat-icon orange"><i class="fas fa-chart-line"></i></div>
                    </div>
                    <div class="stat-value">Rs <?= number_format($avgOrderValue, 0) ?></div>
                    <div class="stat-change">Per transaction</div>
                </div>
            </div>

            <!-- Sales History -->
            <div class="glass-card">
                <div class="glass-card-header">
                    <h3><i class="fas fa-history" style="color: var(--accent-secondary); margin-right: 8px;"></i>All Transactions</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="salesSearch" placeholder="Search sales..." oninput="searchTable('salesSearch', 'salesTable')">
                    </div>
                </div>
                <?php if (empty($sales)): ?>
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <h4>No sales recorded yet</h4>
                        <p>Process your first sale via the <a href="pos.php" style="color: var(--accent-2);">POS Terminal</a>.</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table id="salesTable">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Product</th>
                                    <th>Customer</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sales as $sale): ?>
                                <tr>
                                    <td style="color: var(--text-muted);">#<?= str_pad($sale['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                    <td>
                                        <div class="product-cell">
                                            <div class="product-thumb">
                                                <?php if (!empty($sale['product_image'])): ?>
                                                    <img src="<?= htmlspecialchars($sale['product_image']) ?>" alt="">
                                                <?php else: ?>
                                                    <i class="fas fa-box"></i>
                                                <?php endif; ?>
                                            </div>
                                            <span class="product-name"><?= htmlspecialchars($sale['product_name'] ?? 'Deleted Product') ?></span>
                                        </div>
                                    </td>
                                    <td style="font-size: 0.85rem;"><?= htmlspecialchars($sale['customer_name']) ?></td>
                                    <td><span class="badge badge-info"><?= $sale['quantity'] ?></span></td>
                                    <td style="color: var(--text-secondary);">Rs <?= number_format($sale['unit_price'], 0) ?></td>
                                    <td><span class="sale-total">Rs <?= number_format($sale['total_price'], 0) ?></span></td>
                                    <td style="color: var(--text-muted); font-size: 0.82rem;">
                                        <?= date('M d, Y', strtotime($sale['sale_date'])) ?><br>
                                        <small><?= date('h:i A', strtotime($sale['sale_date'])) ?></small>
                                    </td>
                                    <td>
                                        <button class="btn-icon danger" onclick="deleteSale(<?= $sale['id'] ?>)" title="Void Sale">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 420px;">
            <input type="hidden" id="deleteItemId">
            <input type="hidden" id="deleteItemType">
            <div class="confirm-delete-text" id="deleteConfirmText">
                <i class="fas fa-exclamation-triangle"></i>
                Are you sure you want to void this sale? Stock will be restored.
            </div>
            <div class="confirm-actions">
                <button class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
                <button class="btn btn-danger" onclick="confirmDeleteSale()"><i class="fas fa-trash"></i> Void Sale</button>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
    <script>
        function deleteSale(id) {
            document.getElementById('deleteItemId').value = id;
            document.getElementById('deleteItemType').value = 'sale';
            openModal('deleteModal');
        }

        function confirmDeleteSale() {
            const id = document.getElementById('deleteItemId').value;
            apiRequest('delete_sale', { id }).then(res => {
                if (res.success) {
                    showToast(res.message, 'success');
                    closeModal('deleteModal');
                    setTimeout(() => location.reload(), 500);
                } else {
                    showToast(res.message, 'error');
                }
            });
        }
    </script>
</body>
</html>
