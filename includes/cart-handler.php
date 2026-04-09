<?php
// AJAX Cart Handler for website pages
require_once 'db.php';
require_once 'functions.php';

// Initialize cart session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    switch ($_POST['action']) {
        case 'add_to_cart':
            $product_id = (int)$_POST['product_id'];
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

            // Check if product exists and has stock
            try {
                $stmt = $pdo->prepare("SELECT prod_id, prod_name, price, stock FROM products WHERE prod_id = ? AND stock > 0");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();

                if (!$product) {
                    echo json_encode(['success' => false, 'message' => 'Product not found or out of stock']);
                    exit;
                }

                if ($product['stock'] < $quantity) {
                    echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                    exit;
                }
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Database error']);
                exit;
            }

            // Add to session cart
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }

            // Ensure we don't exceed stock
            if ($_SESSION['cart'][$product_id] > $product['stock']) {
                $_SESSION['cart'][$product_id] = $product['stock'];
            }

            echo json_encode([
                'success' => true,
                'message' => 'Product added to cart',
                'cart_count' => array_sum($_SESSION['cart'])
            ]);
            break;

        case 'remove_from_cart':
            $product_id = (int)$_POST['product_id'];
            if (isset($_SESSION['cart'][$product_id])) {
                unset($_SESSION['cart'][$product_id]);
            }
            echo json_encode([
                'success' => true,
                'cart_count' => array_sum($_SESSION['cart'])
            ]);
            break;

        case 'get_cart':
            $cart_items = [];
            $total = 0;
            if (!empty($_SESSION['cart'])) {
                $product_ids = array_keys($_SESSION['cart']);
                $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
                $stmt = $pdo->prepare("SELECT p.prod_id as id, p.prod_name as name, p.price, p.image, c.cat_name as category_name FROM products p JOIN categories c ON p.cat_id = c.cat_id WHERE p.prod_id IN ($placeholders)");
                $stmt->execute($product_ids);
                $cart_items = $stmt->fetchAll();
                foreach ($cart_items as &$item) {
                    $item['quantity'] = $_SESSION['cart'][$item['id']];
                    $item['subtotal'] = $item['price'] * $item['quantity'];
                    $total += $item['subtotal'];
                }
            }
            echo json_encode(['success' => true, 'cart_items' => $cart_items, 'total' => $total, 'cart_count' => array_sum($_SESSION['cart'] ?? [])]);
            break;

        case 'get_cart_count':
            echo json_encode(['cart_count' => array_sum($_SESSION['cart'])]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}
?>