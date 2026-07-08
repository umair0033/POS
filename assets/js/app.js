/**
 * Inventory & E-Commerce Management System
 * Main JavaScript - AJAX CRUD Operations
 */

// === Toast Notifications ===
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const icons = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        warning: 'fas fa-exclamation-triangle'
    };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<i class="${icons[type] || icons.success}"></i><span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// === Modal Management ===
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.active').forEach(modal => {
            modal.classList.remove('active');
        });
        document.body.style.overflow = '';
    }
});

// === AJAX Helper ===
async function apiRequest(action, data = {}) {
    const formData = new FormData();
    formData.append('action', action);
    
    for (const [key, value] of Object.entries(data)) {
        formData.append(key, value);
    }

    try {
        const response = await fetch('api.php', {
            method: 'POST',
            body: formData
        });
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        showToast('Network error. Please try again.', 'error');
        return { success: false, message: 'Network error' };
    }
}

// === Product Functions ===
function resetProductForm() {
    const form = document.getElementById('productForm');
    if (form) {
        form.reset();
        document.getElementById('productId').value = '';
        document.getElementById('productModalTitle').textContent = 'Add New Product';
    }
}

function addProduct() {
    resetProductForm();
    openModal('productModal');
}

function editProduct(id) {
    apiRequest('get_product', { id }).then(res => {
        if (res.success && res.data) {
            const p = res.data;
            document.getElementById('productId').value = p.id;
            document.getElementById('productName').value = p.name;
            document.getElementById('productCategory').value = p.category_id || '';
            document.getElementById('productPrice').value = p.price;
            document.getElementById('productCostPrice').value = p.cost_price;
            document.getElementById('productStock').value = p.stock;
            document.getElementById('productDescription').value = p.description || '';
            document.getElementById('productImage').value = p.image || '';
            document.getElementById('productModalTitle').textContent = 'Edit Product';
            openModal('productModal');
        }
    });
}

function saveProduct() {
    const id = document.getElementById('productId').value;
    const data = {
        name: document.getElementById('productName').value,
        category_id: document.getElementById('productCategory').value,
        price: document.getElementById('productPrice').value,
        cost_price: document.getElementById('productCostPrice').value,
        stock: document.getElementById('productStock').value,
        description: document.getElementById('productDescription').value,
        image: document.getElementById('productImage').value
    };

    if (!data.name || !data.price) {
        showToast('Please fill in product name and price', 'warning');
        return;
    }

    const action = id ? 'update_product' : 'add_product';
    if (id) data.id = id;

    apiRequest(action, data).then(res => {
        if (res.success) {
            showToast(res.message, 'success');
            closeModal('productModal');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function deleteProduct(id) {
    document.getElementById('deleteItemId').value = id;
    document.getElementById('deleteItemType').value = 'product';
    document.getElementById('deleteConfirmText').innerHTML = '<i class="fas fa-exclamation-triangle"></i>Are you sure you want to delete this product? This action cannot be undone.';
    openModal('deleteModal');
}

function confirmDelete() {
    const id = document.getElementById('deleteItemId').value;
    const type = document.getElementById('deleteItemType').value;
    const action = type === 'product' ? 'delete_product' : 'delete_category';

    apiRequest(action, { id }).then(res => {
        if (res.success) {
            showToast(res.message, 'success');
            closeModal('deleteModal');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(res.message, 'error');
        }
    });
}

// === Category Functions ===
function resetCategoryForm() {
    const form = document.getElementById('categoryForm');
    if (form) {
        form.reset();
        document.getElementById('categoryId').value = '';
        document.getElementById('categoryModalTitle').textContent = 'Add New Category';
    }
}

function addCategory() {
    resetCategoryForm();
    openModal('categoryModal');
}

function editCategory(id) {
    apiRequest('get_category', { id }).then(res => {
        if (res.success && res.data) {
            const c = res.data;
            document.getElementById('categoryId').value = c.id;
            document.getElementById('categoryName').value = c.name;
            document.getElementById('categoryDescription').value = c.description || '';
            document.getElementById('categoryModalTitle').textContent = 'Edit Category';
            openModal('categoryModal');
        }
    });
}

function saveCategory() {
    const id = document.getElementById('categoryId').value;
    const data = {
        name: document.getElementById('categoryName').value,
        description: document.getElementById('categoryDescription').value
    };

    if (!data.name) {
        showToast('Please enter a category name', 'warning');
        return;
    }

    const action = id ? 'update_category' : 'add_category';
    if (id) data.id = id;

    apiRequest(action, data).then(res => {
        if (res.success) {
            showToast(res.message, 'success');
            closeModal('categoryModal');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function deleteCategory(id) {
    document.getElementById('deleteItemId').value = id;
    document.getElementById('deleteItemType').value = 'category';
    document.getElementById('deleteConfirmText').innerHTML = '<i class="fas fa-exclamation-triangle"></i>Are you sure you want to delete this category? Products in this category will become uncategorized.';
    openModal('deleteModal');
}

// === Sale Functions ===
function updateSaleTotal() {
    const productSelect = document.getElementById('saleProduct');
    const quantity = parseInt(document.getElementById('saleQuantity').value) || 0;
    const selectedOption = productSelect.options[productSelect.selectedIndex];
    
    if (selectedOption && selectedOption.dataset.price) {
        const price = parseFloat(selectedOption.dataset.price);
        const total = price * quantity;
        document.getElementById('saleUnitPrice').value = price.toFixed(2);
        document.getElementById('saleTotalPrice').value = total.toFixed(2);
        
        const stock = parseInt(selectedOption.dataset.stock);
        const stockInfo = document.getElementById('stockInfo');
        if (stockInfo) {
            stockInfo.textContent = `Available: ${stock} units`;
            stockInfo.style.color = quantity > stock ? 'var(--danger)' : 'var(--success)';
        }
    }
}

function saveSale() {
    const data = {
        product_id: document.getElementById('saleProduct').value,
        quantity: document.getElementById('saleQuantity').value,
        customer_name: document.getElementById('saleCustomer').value || 'Walk-in Customer'
    };

    if (!data.product_id || !data.quantity || data.quantity < 1) {
        showToast('Please select a product and quantity', 'warning');
        return;
    }

    apiRequest('add_sale', data).then(res => {
        if (res.success) {
            showToast(res.message, 'success');
            closeModal('saleModal');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(res.message, 'error');
        }
    });
}

// === Search & Filter ===
function searchTable(inputId, tableId) {
    const query = document.getElementById(inputId).value.toLowerCase();
    const rows = document.querySelectorAll(`#${tableId} tbody tr`);
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
    });
}

function filterByCategory(selectId, tableId) {
    const value = document.getElementById(selectId).value;
    const rows = document.querySelectorAll(`#${tableId} tbody tr`);
    
    rows.forEach(row => {
        if (!value) {
            row.style.display = '';
        } else {
            const category = row.dataset.category;
            row.style.display = category === value ? '' : 'none';
        }
    });
}

// === Mobile Sidebar Toggle ===
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('open');
}

// Close sidebar on outside click (mobile)
document.addEventListener('click', function(e) {
    const sidebar = document.querySelector('.sidebar');
    const toggle = document.querySelector('.mobile-toggle');
    
    if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('open')) {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    }
});

// === Format Currency ===
function formatCurrency(amount) {
    return 'Rs ' + parseFloat(amount).toLocaleString('en-PK', { minimumFractionDigits: 2 });
}
