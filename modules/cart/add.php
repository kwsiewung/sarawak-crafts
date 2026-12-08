<?php

require_once __DIR__ . '/../auth/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$user = auth_current_user();
if ($user === null) {
    auth_redirect('modules/auth/login.php?next=checkout');
}
auth_assert_csrf();

$product_id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
$quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($product_id === false || $quantity === false) {
    $_SESSION['cart_message'] = 'Choose a valid product and quantity.';
    auth_redirect('modules/cart/index.php');
}

$pdo = auth_db();
$detail = 'modules/catalog/product_detail.php?product_id=' . $product_id;

try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT stock_quantity, is_available FROM products WHERE product_id = ? FOR UPDATE');
    $query->execute([$product_id]);
    $product = $query->fetch();
    if (!$product || !(int) $product['is_available']) {
        $pdo->rollBack();
        $_SESSION['cart_message'] = 'This product is no longer available.';
        auth_redirect('modules/cart/index.php');
    }

    $pdo->prepare('INSERT INTO carts (user_id) VALUES (?) ON DUPLICATE KEY UPDATE cart_id = LAST_INSERT_ID(cart_id)')
        ->execute([$user['user_id']]);
    $cart_id = (int) $pdo->lastInsertId();
    $query = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? ORDER BY cart_item_id FOR UPDATE');
    $query->execute([$cart_id, $product_id]);
    $items = $query->fetchAll();
    $in_cart = array_sum(array_column($items, 'quantity'));
    if ($quantity > (int) $product['stock_quantity'] - $in_cart) {
        $pdo->rollBack();
        $_SESSION['cart_message'] = 'Cannot add more than available stock.';
        auth_redirect($detail);
    }

    if ($items) {
        $pdo->prepare('UPDATE cart_items SET quantity = quantity + ? WHERE cart_item_id = ?')
            ->execute([$quantity, $items[0]['cart_item_id']]);
    } else {
        $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)')
            ->execute([$cart_id, $product_id, $quantity]);
    }
    $pdo->commit();
    $_SESSION['cart_message'] = 'Item added successfully!';
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Cart add failed: ' . $error->getCode());
    $_SESSION['cart_message'] = 'Unable to add the item. Please try again.';
}

auth_redirect($detail);
