<?php
/**
 * POS Terminal — SwiftPOS
 * Live point of sale with product grid & cart
 */
require_once 'config.php';

// Fetch all products with categories
$products = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.name ASC
")->fetchAll();

// Fetch categories for filter tabs
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$currentPage = 'pos';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SwiftPOS Point of Sale Terminal - Quick sales processing">
    <title>POS Terminal | SwiftPOS</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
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
                <a href="pos.php" class="nav-item active">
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
            <div class="pos-layout">
                <!-- LEFT: Products Grid -->
                <div class="pos-products-panel">
                    <div class="pos-products-header">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="posSearch" placeholder="Search products..." oninput="filterPosProducts()">
                        </div>
                        <div class="pos-category-tabs">
                            <button class="pos-cat-tab active" onclick="filterPosCategory(this, '')" id="pos-cat-all">All</button>
                            <?php foreach ($categories as $cat): ?>
                                <button class="pos-cat-tab" onclick="filterPosCategory(this, '<?= $cat['id'] ?>')"><?= htmlspecialchars($cat['name']) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="pos-products-grid" id="posProductsGrid">
                        <?php foreach ($products as $product): ?>
                        <div class="pos-product-card <?= $product['stock'] <= 0 ? 'out-of-stock' : '' ?>" 
                             data-id="<?= $product['id'] ?>"
                             data-name="<?= htmlspecialchars($product['name']) ?>"
                             data-price="<?= $product['price'] ?>"
                             data-stock="<?= $product['stock'] ?>"
                             data-category="<?= $product['category_id'] ?>">
                            <div class="pos-prod-icon">
                                <?php if ($product['image']): ?>
                                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                                <?php else: ?>
                                    <i class="fas fa-box"></i>
                                <?php endif; ?>
                            </div>
                            <div class="pos-prod-details">
                                <div class="pos-prod-name"><?= htmlspecialchars($product['name']) ?></div>
                                <div class="pos-prod-stock">
                                    <?php if ($product['stock'] <= 0): ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php else: ?>
                                        <?= $product['stock'] ?> in stock
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="pos-prod-price">Rs <?= number_format($product['price'], 0) ?></div>
                            <div class="pos-prod-action">
                                <button type="button" class="btn btn-sm btn-primary" onclick="addToCart(this.closest('.pos-product-card'))">
                                    <i class="fas fa-plus"></i> Add
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($products)): ?>
                        <div class="empty-state" style="grid-column: 1 / -1;">
                            <i class="fas fa-box-open"></i>
                            <h4>No products available</h4>
                            <p>Add products from the <a href="products.php" style="color: var(--accent-2);">Products</a> page.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT: Cart Panel -->
                <div class="pos-cart-panel">
                    <div class="pos-cart-header">
                        <h3><i class="fas fa-shopping-cart"></i> Current Order</h3>
                        <span class="pos-cart-count" id="cartCount">0</span>
                    </div>

                    <div class="pos-cart-items" id="cartItems">
                        <div class="pos-cart-empty" id="cartEmpty">
                            <i class="fas fa-shopping-basket"></i>
                            <p>Tap products to add them here</p>
                        </div>
                    </div>

                    <div class="pos-cart-footer">
                        <div class="pos-cart-summary">
                            <div class="pos-summary-row">
                                <span>Subtotal</span>
                                <span id="cartSubtotal">Rs 0</span>
                            </div>
                            <div class="pos-summary-row">
                                <span>Items</span>
                                <span id="cartItemCount">0</span>
                            </div>
                            <div class="pos-summary-row total">
                                <span>Total</span>
                                <span id="cartTotal">Rs 0</span>
                            </div>
                        </div>
                        <input type="text" class="pos-customer-input" id="posCustomerName" placeholder="Customer name (optional)">
                        <button class="pos-checkout-btn" id="checkoutBtn" onclick="posCheckout()" disabled>
                            <i class="fas fa-check-circle"></i> Complete Sale
                        </button>
                        <button class="pos-clear-btn" onclick="clearCart()">
                            <i class="fas fa-times"></i> Clear Cart
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Receipt Modal -->
    <div class="modal-overlay" id="receiptModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h3><i class="fas fa-receipt" style="color: var(--success); margin-right: 8px;"></i>Sale Complete</h3>
                <button class="modal-close" onclick="closeModal('receiptModal')">&times;</button>
            </div>
            <div id="receiptContent" style="text-align: center; padding: 20px 0;">
                <div style="font-size: 3rem; color: var(--success); margin-bottom: 16px;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3 style="font-size: 1.2rem; margin-bottom: 8px;">Payment Received!</h3>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 16px;">Transaction completed successfully</p>
                <div style="background: var(--success-bg); border: 1px solid var(--success-border); border-radius: var(--radius-md); padding: 16px; margin-bottom: 20px;">
                    <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Total Amount</div>
                    <div style="font-size: 2rem; font-weight: 800; color: var(--success);" id="receiptTotal">Rs 0</div>
                    <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 4px;" id="receiptItems">0 items</div>
                </div>
                <div style="font-size: 0.78rem; color: var(--text-muted);" id="receiptCustomer">Customer: Walk-in Customer</div>
            </div>
            <div class="form-actions" style="justify-content: center;">
                <button class="btn btn-success" onclick="closeModal('receiptModal')"><i class="fas fa-check"></i> Done</button>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
    <script>
        // ===== POS CART STATE =====
        let cart = [];

        function addToCart(el) {
            const id = parseInt(el.dataset.id);
            const name = el.dataset.name;
            const price = parseFloat(el.dataset.price);
            const maxStock = parseInt(el.dataset.stock);

            // Check if already in cart
            const existing = cart.find(item => item.id === id);
            if (existing) {
                if (existing.qty >= maxStock) {
                    showToast(`Max stock reached for ${name}`, 'warning');
                    return;
                }
                existing.qty++;
            } else {
                cart.push({ id, name, price, qty: 1, maxStock });
            }

            // Pulse animation
            const pulse = document.createElement('div');
            pulse.className = 'pos-add-pulse';
            el.appendChild(pulse);
            setTimeout(() => pulse.remove(), 400);

            renderCart();
        }

        function updateCartQty(id, delta) {
            const item = cart.find(i => i.id === id);
            if (!item) return;

            item.qty += delta;
            if (item.qty <= 0) {
                cart = cart.filter(i => i.id !== id);
            } else if (item.qty > item.maxStock) {
                item.qty = item.maxStock;
                showToast('Max stock reached', 'warning');
            }
            renderCart();
        }

        function removeFromCart(id) {
            cart = cart.filter(i => i.id !== id);
            renderCart();
        }

        function updateCartPrice(id, newPrice) {
            const item = cart.find(i => i.id === id);
            if (!item) return;
            const val = parseFloat(newPrice);
            if (!isNaN(val) && val >= 0) {
                item.price = val;
            }
            renderCart();
        }

        function clearCart() {
            if (cart.length === 0) return;
            cart = [];
            renderCart();
            showToast('Cart cleared', 'warning');
        }

        function renderCart() {
            const container = document.getElementById('cartItems');
            const emptyEl = document.getElementById('cartEmpty');
            const countEl = document.getElementById('cartCount');
            const subtotalEl = document.getElementById('cartSubtotal');
            const itemCountEl = document.getElementById('cartItemCount');
            const totalEl = document.getElementById('cartTotal');
            const checkoutBtn = document.getElementById('checkoutBtn');

            if (cart.length === 0) {
                container.innerHTML = '<div class="pos-cart-empty" id="cartEmpty"><i class="fas fa-shopping-basket"></i><p>Tap products to add them here</p></div>';
                countEl.textContent = '0';
                subtotalEl.textContent = 'Rs 0';
                itemCountEl.textContent = '0';
                totalEl.textContent = 'Rs 0';
                checkoutBtn.disabled = true;
                return;
            }

            let totalItems = 0;
            let grandTotal = 0;
            let html = '';

            cart.forEach(item => {
                const itemTotal = item.price * item.qty;
                totalItems += item.qty;
                grandTotal += itemTotal;

                html += `
                    <div class="pos-cart-item">
                        <div class="pos-cart-item-info">
                            <div class="pos-cart-item-name">${item.name}</div>
                            <div class="pos-cart-item-price-edit" style="display:flex; align-items:center; gap: 4px; margin-top:4px;">
                                <span style="font-size: 0.75rem; color: var(--text-muted);">Rs</span>
                                <input type="number" value="${item.price}" 
                                       onchange="updateCartPrice(${item.id}, this.value)" 
                                       style="width: 70px; padding: 2px 4px; background: var(--bg-glass); border: 1px solid var(--border-glass); border-radius: 4px; color: var(--text-primary); font-size: 0.75rem;" />
                                <span style="font-size: 0.75rem; color: var(--text-muted);"> × ${item.qty}</span>
                            </div>
                        </div>
                        <div class="pos-cart-item-qty">
                            <button onclick="updateCartQty(${item.id}, -1)"><i class="fas fa-minus"></i></button>
                            <span>${item.qty}</span>
                            <button onclick="updateCartQty(${item.id}, 1)"><i class="fas fa-plus"></i></button>
                        </div>
                        <div class="pos-cart-item-total">Rs ${itemTotal.toLocaleString()}</div>
                        <button class="pos-cart-item-remove" onclick="removeFromCart(${item.id})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            });

            container.innerHTML = html;
            countEl.textContent = cart.length;
            subtotalEl.textContent = 'Rs ' + grandTotal.toLocaleString();
            itemCountEl.textContent = totalItems;
            totalEl.textContent = 'Rs ' + grandTotal.toLocaleString();
            checkoutBtn.disabled = false;
        }

        function posCheckout() {
            if (cart.length === 0) return;

            const customerName = document.getElementById('posCustomerName').value || 'Walk-in Customer';
            const checkoutBtn = document.getElementById('checkoutBtn');
            checkoutBtn.disabled = true;
            checkoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

            const cartData = cart.map(i => ({ id: i.id, qty: i.qty, price: i.price }));

            const formData = new FormData();
            formData.append('action', 'checkout');
            formData.append('cart', JSON.stringify(cartData));
            formData.append('customer_name', customerName);

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    // Show receipt
                    document.getElementById('receiptTotal').textContent = 'Rs ' + (res.data.grand_total || 0).toLocaleString();
                    document.getElementById('receiptItems').textContent = (res.data.items_count || 0) + ' items';
                    document.getElementById('receiptCustomer').textContent = 'Customer: ' + customerName;
                    openModal('receiptModal');

                    showToast(res.message, 'success');
                    cart = [];
                    renderCart();
                    document.getElementById('posCustomerName').value = '';

                    // Update stock on product cards
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showToast(res.message, 'error');
                }
            })
            .catch(() => {
                showToast('Network error. Please try again.', 'error');
            })
            .finally(() => {
                checkoutBtn.disabled = false;
                checkoutBtn.innerHTML = '<i class="fas fa-check-circle"></i> Complete Sale';
            });
        }

        // ===== POS FILTERING =====
        let activePosCategory = '';

        function filterPosProducts() {
            const query = document.getElementById('posSearch').value.toLowerCase();
            document.querySelectorAll('.pos-product-card').forEach(card => {
                const name = card.dataset.name.toLowerCase();
                const catMatch = !activePosCategory || card.dataset.category === activePosCategory;
                const searchMatch = !query || name.includes(query);
                card.style.display = (catMatch && searchMatch) ? '' : 'none';
            });
        }

        function filterPosCategory(btn, catId) {
            document.querySelectorAll('.pos-cat-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            activePosCategory = catId;
            filterPosProducts();
        }
    </script>
</body>
</html>
