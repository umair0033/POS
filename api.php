<?php
/**
 * API Endpoint — SwiftPOS
 * Handles all CRUD operations & POS checkout via AJAX
 */
require_once 'config.php';

$action = $_POST['action'] ?? '';

switch ($action) {
    // ===================== PRODUCTS =====================
    case 'add_product':
        $stmt = $pdo->prepare("INSERT INTO products (name, category_id, price, cost_price, stock, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['name'],
            $_POST['category_id'] ?: null,
            $_POST['price'],
            $_POST['cost_price'] ?: 0,
            $_POST['stock'] ?: 0,
            $_POST['description'] ?? '',
            $_POST['image'] ?? ''
        ]);
        jsonResponse(true, 'Product added successfully!');
        break;

    case 'update_product':
        $stmt = $pdo->prepare("UPDATE products SET name=?, category_id=?, price=?, cost_price=?, stock=?, description=?, image=? WHERE id=?");
        $stmt->execute([
            $_POST['name'],
            $_POST['category_id'] ?: null,
            $_POST['price'],
            $_POST['cost_price'] ?: 0,
            $_POST['stock'] ?: 0,
            $_POST['description'] ?? '',
            $_POST['image'] ?? '',
            $_POST['id']
        ]);
        jsonResponse(true, 'Product updated successfully!');
        break;

    case 'get_product':
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $product = $stmt->fetch();
        jsonResponse(true, '', $product);
        break;

    case 'delete_product':
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, 'Product deleted successfully!');
        break;

    // ===================== CATEGORIES =====================
    case 'add_category':
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->execute([
            $_POST['name'],
            $_POST['description'] ?? ''
        ]);
        jsonResponse(true, 'Category added successfully!');
        break;

    case 'update_category':
        $stmt = $pdo->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
        $stmt->execute([
            $_POST['name'],
            $_POST['description'] ?? '',
            $_POST['id']
        ]);
        jsonResponse(true, 'Category updated successfully!');
        break;

    case 'get_category':
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $category = $stmt->fetch();
        jsonResponse(true, '', $category);
        break;

    case 'delete_category':
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, 'Category deleted successfully!');
        break;

    // ===================== SALES =====================
    case 'add_sale':
        $product_id = $_POST['product_id'];
        $quantity = (int)$_POST['quantity'];
        $customer_name = $_POST['customer_name'] ?: 'Walk-in Customer';

        // Get product details
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if (!$product) {
            jsonResponse(false, 'Product not found!');
        }

        if ($product['stock'] < $quantity) {
            jsonResponse(false, 'Insufficient stock! Available: ' . $product['stock']);
        }

        $unit_price = $product['price'];
        $total_price = $unit_price * $quantity;

        // Begin transaction
        $pdo->beginTransaction();
        try {
            // Record sale
            $stmt = $pdo->prepare("INSERT INTO sales (product_id, quantity, unit_price, total_price, customer_name) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$product_id, $quantity, $unit_price, $total_price, $customer_name]);

            // Deduct stock
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$quantity, $product_id]);

            $pdo->commit();
            jsonResponse(true, 'Sale recorded successfully! Total: Rs ' . number_format($total_price, 2));
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(false, 'Sale failed: ' . $e->getMessage());
        }
        break;

    // ===================== POS CHECKOUT =====================
    case 'checkout':
        $cartJson = $_POST['cart'] ?? '[]';
        $cart = json_decode($cartJson, true);
        $customer_name = $_POST['customer_name'] ?: 'Walk-in Customer';

        if (empty($cart)) {
            jsonResponse(false, 'Cart is empty!');
        }

        // Validate all items first
        $errors = [];
        $validItems = [];
        foreach ($cart as $item) {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$item['id']]);
            $product = $stmt->fetch();

            if (!$product) {
                $errors[] = "Product #{$item['id']} not found";
                continue;
            }
            if ($product['stock'] < $item['qty']) {
                $errors[] = "{$product['name']}: only {$product['stock']} in stock (requested {$item['qty']})";
                continue;
            }
            $validItems[] = [
                'product' => $product,
                'qty' => (int)$item['qty'],
                'custom_price' => isset($item['price']) ? (float)$item['price'] : $product['price']
            ];
        }

        if (!empty($errors)) {
            jsonResponse(false, implode(', ', $errors));
        }

        // Process checkout
        $pdo->beginTransaction();
        try {
            $grandTotal = 0;
            foreach ($validItems as $vi) {
                $p = $vi['product'];
                $qty = $vi['qty'];
                $customPrice = isset($vi['custom_price']) ? $vi['custom_price'] : $p['price'];
                $total = $customPrice * $qty;
                $grandTotal += $total;

                // Record each sale
                $stmt = $pdo->prepare("INSERT INTO sales (product_id, quantity, unit_price, total_price, customer_name) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$p['id'], $qty, $customPrice, $total, $customer_name]);

                // Deduct stock
                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$qty, $p['id']]);
            }

            $pdo->commit();
            jsonResponse(true, 'Checkout successful! Total: Rs ' . number_format($grandTotal, 2), [
                'grand_total' => $grandTotal,
                'items_count' => count($validItems)
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(false, 'Checkout failed: ' . $e->getMessage());
        }
        break;

    case 'delete_sale':
        // Restore stock when deleting a sale
        $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $sale = $stmt->fetch();

        if ($sale && $sale['product_id']) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                $stmt->execute([$sale['quantity'], $sale['product_id']]);
                
                $stmt = $pdo->prepare("DELETE FROM sales WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                
                $pdo->commit();
                jsonResponse(true, 'Sale deleted and stock restored!');
            } catch (Exception $e) {
                $pdo->rollBack();
                jsonResponse(false, 'Failed to delete sale');
            }
        } else {
            $stmt = $pdo->prepare("DELETE FROM sales WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            jsonResponse(true, 'Sale deleted!');
        }
        break;

    default:
        jsonResponse(false, 'Invalid action');
}
?>
