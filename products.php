<?php
/**
 * Products Management — SwiftPOS
 * Full CRUD with search, filter, and modals
 */
require_once 'config.php';

// Fetch products with category names
$products = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
")->fetchAll();

// Fetch categories for filter & form
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$currentPage = 'products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SwiftPOS - Manage your product inventory">
    <title>Products | SwiftPOS</title>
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
                <a href="products.php" class="nav-item active">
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
                    <h2>Products</h2>
                    <p>Manage your product inventory</p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button class="btn btn-outline" onclick="addCategory()"><i class="fas fa-tags"></i> Add Category</button>
                    <button class="btn btn-primary" onclick="addProduct()"><i class="fas fa-plus"></i> Add Product</button>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="glass-card" style="padding: 16px 24px; margin-bottom: 24px;">
                <div class="filter-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="productSearch" placeholder="Search products..." oninput="searchTable('productSearch', 'productsTable')">
                    </div>
                    <select class="filter-select" id="categoryFilter" onchange="filterByCategory('categoryFilter', 'productsTable')">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span style="color: var(--text-muted); font-size: 0.85rem; margin-left: auto;">
                        <strong style="color: var(--text-primary);"><?= count($products) ?></strong> products found
                    </span>
                </div>
            </div>

            <!-- Products Table -->
            <div class="glass-card">
                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h4>No products yet</h4>
                        <p>Add your first product to get started.</p>
                        <button class="btn btn-primary" style="margin-top: 16px;" onclick="addProduct()"><i class="fas fa-plus"></i> Add Product</button>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table id="productsTable">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Cost Price</th>
                                    <th>Sell Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr data-category="<?= $product['category_id'] ?>">
                                    <td>
                                        <div class="product-cell">
                                            <div class="product-thumb">
                                                <?php if ($product['image']): ?>
                                                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                                                <?php else: ?>
                                                    <i class="fas fa-box"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="product-name"><?= htmlspecialchars($product['name']) ?></div>
                                                <div class="product-sku">ID: #<?= str_pad($product['id'], 4, '0', STR_PAD_LEFT) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($product['category_name']): ?>
                                            <span class="badge badge-purple"><?= htmlspecialchars($product['category_name']) ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 0.82rem;">Uncategorized</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: var(--text-muted);">Rs <?= number_format($product['cost_price'], 0) ?></td>
                                    <td><span class="price">Rs <?= number_format($product['price'], 0) ?></span></td>
                                    <td>
                                        <strong style="color: <?= $product['stock'] == 0 ? 'var(--danger)' : ($product['stock'] <= 5 ? 'var(--warning)' : 'var(--text-primary)') ?>">
                                            <?= $product['stock'] ?>
                                        </strong>
                                        <div class="stock-bar">
                                            <?php 
                                                $stockPercent = min(($product['stock'] / max(50, $product['stock'])) * 100, 100);
                                                $stockClass = $product['stock'] == 0 ? 'low' : ($product['stock'] <= 5 ? 'medium' : 'high');
                                            ?>
                                            <div class="stock-bar-fill <?= $stockClass ?>" style="width: <?= $stockPercent ?>%"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($product['stock'] == 0): ?>
                                            <span class="badge badge-danger">Out of Stock</span>
                                        <?php elseif ($product['stock'] <= 5): ?>
                                            <span class="badge badge-warning">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">In Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <button class="btn-icon" onclick="editProduct(<?= $product['id'] ?>)" title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button class="btn-icon danger" onclick="deleteProduct(<?= $product['id'] ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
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

    <!-- Add/Edit Product Modal -->
    <div class="modal-overlay" id="productModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="productModalTitle">Add New Product</h3>
                <button class="modal-close" onclick="closeModal('productModal')">&times;</button>
            </div>
            <form id="productForm" onsubmit="event.preventDefault(); saveProduct();">
                <input type="hidden" id="productId" value="">
                
                <div class="form-group">
                    <label for="productName">Product Name *</label>
                    <input type="text" class="form-control" id="productName" placeholder="Enter product name" required>
                </div>

                <div class="form-group">
                    <label for="productCategory">Category</label>
                    <select class="form-control" id="productCategory">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="productCostPrice">Cost Price (Rs)</label>
                        <input type="number" step="0.01" class="form-control" id="productCostPrice" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label for="productPrice">Sell Price (Rs) *</label>
                        <input type="number" step="0.01" class="form-control" id="productPrice" placeholder="0.00" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="productStock">Stock Quantity</label>
                    <input type="number" class="form-control" id="productStock" placeholder="0" value="0">
                </div>

                <div class="form-group">
                    <label for="productImage">Image URL</label>
                    <input type="text" class="form-control" id="productImage" placeholder="https://example.com/image.jpg">
                </div>

                <div class="form-group">
                    <label for="productDescription">Description</label>
                    <textarea class="form-control" id="productDescription" placeholder="Product description..."></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('productModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add/Edit Category Modal -->
    <div class="modal-overlay" id="categoryModal">
        <div class="modal" style="max-width: 450px;">
            <div class="modal-header">
                <h3 id="categoryModalTitle">Add New Category</h3>
                <button class="modal-close" onclick="closeModal('categoryModal')">&times;</button>
            </div>
            <form id="categoryForm" onsubmit="event.preventDefault(); saveCategory();">
                <input type="hidden" id="categoryId" value="">
                
                <div class="form-group">
                    <label for="categoryName">Category Name *</label>
                    <input type="text" class="form-control" id="categoryName" placeholder="e.g., Electronics, Clothing" required>
                </div>

                <div class="form-group">
                    <label for="categoryDescription">Description</label>
                    <textarea class="form-control" id="categoryDescription" placeholder="Brief description of this category..."></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('categoryModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Category</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 420px;">
            <input type="hidden" id="deleteItemId">
            <input type="hidden" id="deleteItemType">
            <div class="confirm-delete-text" id="deleteConfirmText">
                <i class="fas fa-exclamation-triangle"></i>
                Are you sure you want to delete this item?
            </div>
            <div class="confirm-actions">
                <button class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
                <button class="btn btn-danger" onclick="confirmDelete()"><i class="fas fa-trash"></i> Delete</button>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
