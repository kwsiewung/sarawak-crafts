<?php

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

// Detect AJAX request
$is_ajax = strtolower(
    $_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''
) === 'xmlhttprequest';


// Return JSON or redirect
function remove_response($data, $is_ajax)
{
    if ($is_ajax)
    {
        header('Content-Type: application/json');

        echo json_encode($data);
    }
    else
    {
        header('Location: index.php');
    }

    exit();
}


// Check logged-in user
$user = auth_current_user();

if ($user === null)
{
    if ($is_ajax)
    {
        remove_response([
            'success' => false,
            'message' => 'Login required'
        ], true);
    }

    auth_redirect('modules/auth/login.php?next=checkout');

    exit();
}

$user_id = (int) $user['user_id'];


// Validate request
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
{
    remove_response([
        'success' => false,
        'message' => 'Invalid request method'
    ], $is_ajax);
}


// Validate cart item ID
$cart_item_id = filter_var(
    $_POST['cart_item_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$cart_item_id)
{
    remove_response([
        'success' => false,
        'message' => 'Invalid cart item'
    ], $is_ajax);
}


try
{
    $pdo->beginTransaction();


    // Remove item belonging to the current user
    $stmt = $pdo->prepare("
        DELETE cart_items

        FROM cart_items

        INNER JOIN carts
            ON cart_items.cart_id = carts.cart_id

        WHERE cart_items.cart_item_id = ?
        AND carts.user_id = ?
    ");

    $stmt->execute([
        $cart_item_id,
        $user_id
    ]);


    // Check whether the item was removed
    if ($stmt->rowCount() === 0)
    {
        $pdo->rollBack();

        remove_response([
            'success' => false,
            'message' => 'Cart item not found'
        ], $is_ajax);
    }


    // Calculate updated cart summary
    $stmt = $pdo->prepare("
        SELECT

            COUNT(cart_items.cart_item_id)
                AS total_products,

            COALESCE(
                SUM(cart_items.quantity),
                0
            ) AS total_quantity,

            COALESCE(
                SUM(
                    CASE WHEN products.is_available = 1 THEN products.price * cart_items.quantity ELSE 0 END
                ),
                0
            ) AS cart_total,
            COALESCE(SUM(products.is_available <> 1), 0) AS unavailable_count

        FROM cart_items

        INNER JOIN carts
            ON cart_items.cart_id = carts.cart_id

        INNER JOIN products
            ON cart_items.product_id = products.product_id

        WHERE carts.user_id = ?
    ");

    $stmt->execute([
        $user_id
    ]);

    $summary = $stmt->fetch(PDO::FETCH_ASSOC);


    // Commit database changes
    $pdo->commit();


    // Return updated cart information
    remove_response([

        'success' => true,

        'message' => 'Product removed successfully',

        'cart_item_id' => $cart_item_id,

        'removed' => true,

        'total_products' =>
            (int) $summary['total_products'],

        'total_quantity' =>
            (int) $summary['total_quantity'],

        'unavailable_count' => (int) $summary['unavailable_count'],
        'cart_total' =>
            (float) $summary['cart_total']

    ], $is_ajax);

}
catch (Throwable $e)
{
    if ($pdo->inTransaction())
    {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    remove_response([
        'success' => false,
        'message' => 'Unable to remove product. Please try again.'
    ], $is_ajax);
}
