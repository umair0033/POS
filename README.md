# ⚡ SwiftPOS — Point of Sale System

A modern, full-featured **Point of Sale (POS)** system built with PHP, MySQL, and vanilla JavaScript. Features a stunning dark UI with glassmorphism design, real-time cart management, and complete CRUD operations.

---

## ✨ Features

### 🖥️ POS Terminal
- **Product Grid** — Click-to-add products with visual pulse feedback
- **Live Cart** — Real-time quantity controls (+/-), item removal, auto-calculated totals
- **Category Filtering** — Quick-filter products by category tabs
- **Search** — Instant product search
- **Multi-Item Checkout** — Process entire cart in a single transaction
- **Receipt Modal** — Confirmation with total, item count, and customer info
- **Stock Validation** — Prevents overselling with real-time stock checks

### 📊 Dashboard
- Revenue, profit, and sales statistics
- Today's sales overview
- Recent transactions table
- Low stock alerts with visual indicators

### 📦 Products Management (CRUD)
- **Create** — Add products with name, category, cost/sell price, stock, image URL
- **Read** — View all products with search and category filter
- **Update** — Edit product details via modal form
- **Delete** — Remove products with confirmation dialog
- **Category Management** — Add/edit categories via modal (integrated into Products page)

### 📋 Sales History
- View all transactions with product details
- Search through sales records
- Void/delete sales (automatically restores stock)
- Revenue and order statistics

---

## 🛠️ Tech Stack

| Technology | Purpose |
|-----------|---------|
| **PHP 7.4+** | Backend server-side logic |
| **MySQL / MariaDB** | Database (via PDO) |
| **HTML5** | Page structure |
| **CSS3** | Premium dark UI with glassmorphism |
| **Vanilla JavaScript** | AJAX CRUD, cart logic, UI interactions |
| **Font Awesome 6** | Icons |
| **Inter Font** | Typography |

---

## 🚀 Installation

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP)
- A modern web browser

### Setup Steps

1. **Clone or copy** the project into your XAMPP's `htdocs` directory:
   ```
   C:\xampp\htdocs\inventory\
   ```

2. **Start XAMPP** — Launch Apache and MySQL from the XAMPP Control Panel.

3. **Open in browser**:
   ```
   http://localhost/inventory/
   ```

4. **That's it!** ✅ The database (`inventory_system`) and all tables are **auto-created** on first visit. No manual SQL setup needed.

---

## 📁 Project Structure

```
inventory/
├── index.php           # Dashboard — stats & overview
├── pos.php             # POS Terminal — product grid + cart + checkout
├── products.php        # Products Management — CRUD operations
├── sales.php           # Sales History — transaction records
├── api.php             # API endpoint — handles all AJAX requests
├── config.php          # Database config & auto-setup
├── README.md           # This file
└── assets/
    ├── css/
    │   └── style.css   # Complete design system
    └── js/
        └── app.js      # Shared JavaScript (CRUD, modals, toasts)
```

---

## 🗄️ Database Schema

The system uses 3 tables, all auto-created:

### `categories`
| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Auto-increment ID |
| name | VARCHAR(100) | Category name |
| description | TEXT | Optional description |
| created_at | TIMESTAMP | Creation date |

### `products`
| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Auto-increment ID |
| category_id | INT (FK) | Links to categories |
| name | VARCHAR(200) | Product name |
| description | TEXT | Product description |
| price | DECIMAL(10,2) | Selling price |
| cost_price | DECIMAL(10,2) | Cost price |
| stock | INT | Available stock |
| image | VARCHAR(500) | Image URL |
| created_at | TIMESTAMP | Creation date |
| updated_at | TIMESTAMP | Last update |

### `sales`
| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Auto-increment ID |
| product_id | INT (FK) | Links to products |
| quantity | INT | Quantity sold |
| unit_price | DECIMAL(10,2) | Price per unit |
| total_price | DECIMAL(10,2) | Total amount |
| customer_name | VARCHAR(200) | Customer name |
| sale_date | TIMESTAMP | Sale date/time |

---

## 🔌 API Reference

All API calls use `POST` to `api.php` with an `action` parameter.

| Action | Parameters | Description |
|--------|-----------|-------------|
| `add_product` | name, category_id, price, cost_price, stock, description, image | Create product |
| `update_product` | id, name, category_id, price, cost_price, stock, description, image | Update product |
| `get_product` | id | Get single product |
| `delete_product` | id | Delete product |
| `add_category` | name, description | Create category |
| `update_category` | id, name, description | Update category |
| `get_category` | id | Get single category |
| `delete_category` | id | Delete category |
| `checkout` | cart (JSON), customer_name | Process POS cart checkout |
| `add_sale` | product_id, quantity, customer_name | Record single sale |
| `delete_sale` | id | Delete/void sale + restore stock |

---

## 📸 Pages

| Page | URL | Description |
|------|-----|-------------|
| Dashboard | `/inventory/index.php` | Revenue stats, recent sales, low stock alerts |
| POS Terminal | `/inventory/pos.php` | Main point of sale with cart |
| Products | `/inventory/products.php` | Product CRUD management |
| Sales History | `/inventory/sales.php` | Transaction history & void sales |

---

## 🎨 Design

- **Dark Mode** — Premium dark UI with deep navy/purple tones
- **Glassmorphism** — Frosted glass card effects with backdrop-filter
- **Micro-Animations** — Smooth transitions, pulse effects, fade-ins
- **Responsive** — Works on desktop, tablet, and mobile
- **Inter Font** — Clean, modern typography

---

## 📝 License

This project is open source and available for personal and commercial use.
