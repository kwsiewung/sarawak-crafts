<?php

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

$user = auth_current_user();

if ($user === null)
{
    header('Content-Type: application/json');

    echo json_encode([
        'success' => false,
        'message' => 'Login required'
    ]);

    exit();
}

if (
    !isset($_POST['cart_item_id']) ||
    !isset($_POST['action'])
)
{
    header('Content-Type: application/json');

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);

    exit();
}

$cart_item_id = $_POST['cart_item_id'];
$action = $_POST['action'];

if ($action === 'increase')
{
    $stmt = $pdo->prepare("
        SELECT
            cart_items.quantity,
            products.stock_quantity
        FROM cart_items
        JOIN products
            ON cart_items.product_id = products.product_id
        WHERE cart_item_id = ?
    ");

    $stmt->execute([$cart_item_id]);

    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item['quantity'] >= $item['stock_quantity'])
    {
        header('Content-Type: application/json');

        echo json_encode([
            'success' => false,
            'message' => 'Maximum stock reached'
        ]);

        exit();
    }

    $stmt = $pdo->prepare("
        UPDATE cart_items
        SET quantity = quantity + 1
        WHERE cart_item_id = ?
    ");

    $stmt->execute([$cart_item_id]);
}

if ($action === 'decrease')
{
    $stmt = $pdo->prepare("
        SELECT quantity
        FROM cart_items
        WHERE cart_item_id = ?
    ");

    $stmt->execute([$cart_item_id]);

    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item['quantity'] > 1)
    {
        $stmt = $pdo->prepare("
            UPDATE cart_items
            SET quantity = quantity - 1
            WHERE cart_item_id = ?
        ");

        $stmt->execute([$cart_item_id]);
    }
    else
    {
        $stmt = $pdo->prepare("
            DELETE FROM cart_items
            WHERE cart_item_id = ?
        ");

        $stmt->execute([$cart_item_id]);
    }
}

header('Content-Type: application/json');

echo json_encode([
    'success' => true
]);

exit();