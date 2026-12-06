<?php

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

$product_id = $_POST['product_id'];

$quantity = isset($_POST['quantity'])
    ? (int)$_POST['quantity']
    : 1;

if ($quantity < 1)
{
    $quantity = 1;
}

$user = auth_current_user();

if ($user === null)
{
    auth_redirect('modules/auth/login.php?next=checkout');
}

$user_id = $user['user_id'];

// Find user's cart

$stmt = $pdo->prepare("
    SELECT cart_id
    FROM carts
    WHERE user_id = ?
");

$stmt->execute([$user_id]);

$cart = $stmt->fetch(PDO::FETCH_ASSOC);


// Create cart if none exists

if (!$cart)
{
    $stmt = $pdo->prepare("
        INSERT INTO carts(user_id)
        VALUES(?)
    ");

    $stmt->execute([$user_id]);

    $cart_id = $pdo->lastInsertId();
}
else
{
    $cart_id = $cart['cart_id'];
}


// Check if product already exists

$stmt = $pdo->prepare("
    SELECT cart_item_id, quantity
    FROM cart_items
    WHERE cart_id = ?
    AND product_id = ?
");

$stmt->execute([
    $cart_id,
    $product_id
]);

$existing_item = $stmt->fetch(PDO::FETCH_ASSOC);


// Update quantity if exists

if ($existing_item)
{
    $stmt = $pdo->prepare("
        UPDATE cart_items
        SET quantity = quantity + ?
        WHERE cart_item_id = ?
    ");

    $stmt->execute([
        $quantity,
        $existing_item['cart_item_id']
    ]);
}
else
{
    $stmt = $pdo->prepare("
        INSERT INTO cart_items
        (cart_id, product_id, quantity)
        VALUES (?, ?, ?)
    ");

    $stmt->execute([
        $cart_id,
        $product_id,
        $quantity
    ]);
}

$_SESSION['cart_message'] = 'Item added successfully!';

$return_to = $_POST['return_to'] ?? 'index.php';

header("Location: " . $return_to);

exit();