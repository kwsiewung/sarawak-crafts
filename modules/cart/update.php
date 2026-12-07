<?php

<<<<<<< Updated upstream
require_once '../../config/db.php';
=======
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

header('Content-Type: application/json; charset=utf-8');

// Return JSON error response
function cart_error($message)
{
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);

    exit();
}

// Validate logged-in user
$user = auth_current_user();

if ($user === null) {
    cart_error('Login required');
}
>>>>>>> Stashed changes

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cart_error('Invalid request method');
}

// Validate request data
$cart_item_id = filter_var(
    $_POST['cart_item_id'] ?? null,
    FILTER_VALIDATE_INT
);

$action = $_POST['action'] ?? '';

if (
    !$cart_item_id ||
    $cart_item_id < 1 ||
    !in_array($action, ['increase', 'decrease'], true)
) {
    cart_error('Invalid request');
}

$user_id = (int) $user['user_id'];

try {

    $pdo->beginTransaction();

    // Retrieve cart item belonging to current user
    $stmt = $pdo->prepare("
<<<<<<< Updated upstream
        UPDATE cart_items
        SET quantity = quantity + 1
        WHERE cart_item_id = ?
    ");
=======
        SELECT
            ci.cart_item_id,
            ci.quantity,
            p.price,
            p.stock_quantity,
            p.is_available
        FROM cart_items ci
        JOIN carts c
            ON ci.cart_id = c.cart_id
        JOIN products p
            ON ci.product_id = p.product_id
        WHERE ci.cart_item_id = ?
          AND c.user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([
        $cart_item_id,
        $user_id
    ]);

    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        $pdo->rollBack();
        cart_error('Cart item not found');
    }

    $quantity = (int) $item['quantity'];
    $stock = (int) $item['stock_quantity'];
    $price = (float) $item['price'];
    $removed = false;
>>>>>>> Stashed changes

    // Increase quantity
    if ($action === 'increase') {

        if (!$item['is_available']) {
            $pdo->rollBack();
            cart_error('Product is unavailable');
        }

        if ($quantity >= $stock) {
            $pdo->rollBack();
            cart_error('Maximum stock reached');
        }

        $quantity++;
    }

    // Decrease quantity
    if ($action === 'decrease') {
        $quantity--;
    }

    // Remove item when quantity reaches zero
    if ($quantity <= 0) {

        $stmt = $pdo->prepare("
            DELETE FROM cart_items
            WHERE cart_item_id = ?
        ");

        $stmt->execute([$cart_item_id]);

        $quantity = 0;
        $removed = true;

    } else {

        // Update cart item quantity
        $stmt = $pdo->prepare("
            UPDATE cart_items
            SET quantity = ?
            WHERE cart_item_id = ?
        ");

        $stmt->execute([
            $quantity,
            $cart_item_id
        ]);
    }

    // Calculate updated item subtotal
    $subtotal = $price * $quantity;

    // Retrieve updated cart summary
    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT ci.product_id) AS total_products,
            COALESCE(SUM(ci.quantity), 0) AS total_quantity,
            COALESCE(
                SUM(ci.quantity * p.price), 0
            ) AS cart_total
        FROM cart_items ci
        JOIN carts c
            ON ci.cart_id = c.cart_id
        JOIN products p
            ON ci.product_id = p.product_id
        WHERE c.user_id = ?
    ");

    $stmt->execute([$user_id]);

    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $pdo->commit();

    // Return updated cart information
    echo json_encode([
        'success' => true,
        'message' => 'Cart updated successfully',

        'cart_item_id' => $cart_item_id,
        'quantity' => $quantity,
        'removed' => $removed,

        'subtotal' => number_format(
            $subtotal, 2, '.', ''
        ),

        'total_products' => (int) $summary['total_products'],

        'total_quantity' => (int) $summary['total_quantity'],

        'cart_total' => number_format(
            (float) $summary['cart_total'],
            2,
            '.',
            ''
        )
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    cart_error('Unable to update cart. Please try again.');
}

exit();