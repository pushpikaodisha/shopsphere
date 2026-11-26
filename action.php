<?php
session_start();
require_once __DIR__ . '/db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. PLACE ORDER TRANSACTION
if ($action === 'place_order') {
    $customer_name = isset($_POST['customer_name']) ? trim($_POST['customer_name']) : '';
    $cart_json = isset($_POST['cart_items_json']) ? $_POST['cart_items_json'] : '';

    if (empty($customer_name) || empty($cart_json)) {
        header("Location: index.php?error=invalid_checkout");
        exit;
    }

    $cart = json_decode($cart_json, true);

    if (empty($cart)) {
        header("Location: index.php?error=empty_cart");
        exit;
    }

    try {
        $db->beginTransaction();

        $checkStmt = $db->prepare("SELECT price, stock_count, name FROM products WHERE id = ?");
        $orderStmt = $db->prepare("INSERT INTO orders (customer_name, product_id, quantity, total_price) VALUES (?, ?, ?, ?)");
        $stockStmt = $db->prepare("UPDATE products SET stock_count = stock_count - ? WHERE id = ?");

        foreach ($cart as $item) {
            $p_id = isset($item['id']) ? (int)$item['id'] : 0;
            $qty = isset($item['qty']) ? (int)$item['qty'] : 0;

            if ($p_id <= 0 || $qty <= 0) {
                throw new Exception("Invalid item quantity.");
            }

            // Fetch product & check stock
            $checkStmt->execute([$p_id]);
            $prod = $checkStmt->fetch();

            if (!$prod) {
                throw new Exception("Product indices not found.");
            }

            if ($prod['stock_count'] < $qty) {
                throw new Exception("Insufficient stock inventory for: " . $prod['name']);
            }

            $total = $prod['price'] * $qty;

            // Place Order
            $orderStmt->execute([$customer_name, $p_id, $qty, $total]);

            // Deduct Stock
            $stockStmt->execute([$qty, $p_id]);
        }

        $db->commit();
        header("Location: index.php?success=checkout");
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        header("Location: index.php?error=transaction_failed&msg=" . urlencode($e->getMessage()));
        exit;
    }
}

// 2. ADD PRODUCT (ADMIN)
if ($action === 'add_product') {
    if (empty($_SESSION['shopsphere_admin'])) {
        header("Location: admin.php?error=unauthorized");
        exit;
    }
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;
    $image_url = isset($_POST['image_url']) ? trim($_POST['image_url']) : 'fa-box';
    $stock = isset($_POST['stock_count']) ? (int)$_POST['stock_count'] : 0;

    if (empty($name) || $price <= 0) {
        header("Location: admin.php?error=invalid_product");
        exit;
    }

    try {
        $stmt = $db->prepare("INSERT INTO products (name, description, price, image_url, stock_count) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $image_url, $stock]);
        header("Location: admin.php?success=created");
        exit;
    } catch (PDOException $e) {
        die("Error adding product: " . $e->getMessage());
    }
}

// 3. EDIT PRODUCT (ADMIN)
if ($action === 'edit_product') {
    if (empty($_SESSION['shopsphere_admin'])) {
        header("Location: admin.php?error=unauthorized");
        exit;
    }
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;
    $image_url = isset($_POST['image_url']) ? trim($_POST['image_url']) : 'fa-box';
    $stock = isset($_POST['stock_count']) ? (int)$_POST['stock_count'] : 0;

    if ($id <= 0 || empty($name) || $price <= 0) {
        header("Location: admin.php?error=invalid_product");
        exit;
    }

    try {
        $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, price = ?, image_url = ?, stock_count = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $image_url, $stock, $id]);
        header("Location: admin.php?success=updated");
        exit;
    } catch (PDOException $e) {
        die("Error editing product: " . $e->getMessage());
    }
}

// 4. DELETE PRODUCT (ADMIN)
if ($action === 'delete_product') {
    if (empty($_SESSION['shopsphere_admin'])) {
        header("Location: admin.php?error=unauthorized");
        exit;
    }
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($id <= 0) {
        header("Location: admin.php");
        exit;
    }

    try {
        $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: admin.php?success=deleted");
        exit;
    } catch (PDOException $e) {
        die("Error deleting product: " . $e->getMessage());
    }
}

// Fallback redirect
header("Location: index.php");
exit;
?>
