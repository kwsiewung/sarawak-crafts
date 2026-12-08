<?php

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

header('Content-Type: application/json');

// Return JSON response
function cart_response($data)
{
    echo json_encode($data);
    exit();
}


// ========================================
// 1. Authentication
// ========================================

$user = auth_current_user();

if ($user === null)
{
    cart_response([
        'success' => false,
        'message' => 'Login required'
    ]);
}

$user_id = (int) $user['user_id'];


// ========================================
// 2. Request Validation
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
{
    cart_response([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$cart_item_id = filter_var(
    $_POST['cart_item_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$action = $_POST['action'] ?? '';

if (!$cart_item_id)
{
    cart_response([
        'success' => false,
        'message' => 'Invalid cart item'
    ]);
}

if (!in_array($action, ['increase', 'decrease'], true))
{
    cart_response([
        'success' => false,
        'message' => 'Invalid action'
    ]);
}


// ========================================
// 3. Update Cart
// ========================================

try
{
    // Start database transaction
    $pdo->beginTransaction();

    // Fetch cart item belonging to current user
    $stmt = $pdo->prepare("
        SELECT
            cart_items.cart_item_id,
            cart_items.quantity,
            products.product_id,
            products.product_name,
            products.price,
            products.stock_quantity,
            products.is_available

        FROM cart_items

        INNER JOIN carts
            ON cart_items.cart_id = carts.cart_id

        INNER JOIN products
            ON cart_items.product_id = products.product_id

        WHERE cart_items.cart_item_id = ?
        AND carts.user_id = ?

        FOR UPDATE
    ");

    $stmt->execute([
        $cart_item_id,
        $user_id
    ]);

    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    // Validate cart ownership
    if (!$item)
    {
        $pdo->rollBack();

        cart_response([
            'success' => false,
            'message' => 'Cart item not found'
        ]);
    }

    $quantity = (int) $item['quantity'];

    $stock_quantity = (int) $item['stock_quantity'];

    $price = (float) $item['price'];

    $removed = false;


    // ========================================
    // 4. Increase Quantity
    // ========================================

    if ($action === 'increase')
    {
        if (!(int) $item['is_available']) {
            $pdo->rollBack();
            cart_response(['success' => false, 'message' => 'This product is no longer available for purchase.']);
        }
        // Prevent quantity exceeding stock
        if ($quantity >= $stock_quantity)
        {
            $pdo->rollBack();

            cart_response([
                'success' => false,
                'message' => 'Maximum available stock reached.'
            ]);
        }

        $quantity++;
    }


    // ========================================
    // 5. Decrease Quantity
    // ========================================

    if ($action === 'decrease')
    {
        $quantity--;
    }


    // ========================================
    // 6. Save Updated Quantity
    // ========================================

    if ($quantity <= 0)
    {
        // Remove item when quantity reaches zero
        $stmt = $pdo->prepare("
            DELETE FROM cart_items
            WHERE cart_item_id = ?
        ");

        $stmt->execute([
            $cart_item_id
        ]);

        $quantity = 0;
        $removed = true;
    }
    else
    {
        // Update product quantity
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


    // ========================================
    // 7. Calculate Product Subtotal
    // ========================================

    $subtotal = $price * $quantity;


    // ========================================
    // 8. Calculate Updated Cart Summary
    // ========================================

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


    // ========================================
    // 9. Commit Database Changes
    // ========================================

    $pdo->commit();


    // ========================================
    // 10. Return AJAX Response
    // ========================================

    cart_response([

        'success' => true,

        'message' => $removed
            ? 'Product removed successfully'
            : 'Cart updated successfully',

        'cart_item_id' => $cart_item_id,

        'quantity' => $quantity,

        'removed' => $removed,

        'subtotal' => round($subtotal, 2),

        'total_products' =>
            (int) $summary['total_products'],

        'total_quantity' =>
            (int) $summary['total_quantity'],

        'unavailable_count' => (int) $summary['unavailable_count'],
        'cart_total' =>
            round((float) $summary['cart_total'], 2)

    ]);

}
catch (Throwable $e)
{
    if ($pdo->inTransaction())
    {
        $pdo->rollBack();
    }

    // Log error without exposing database information
    error_log($e->getMessage());

    cart_response([
        'success' => false,
        'message' => 'Unable to update cart. Please try again.'
    ]);
}
