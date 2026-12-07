<?php

$page_title = "My Cart";
$module_css = "cart.css";

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';
require_once '../../includes/header.php';

$user = auth_current_user();

?>

<main class="container my-5">

<div class="cart-header">

    <h1>My Cart</h1>

    <p>
        Review and manage your selected products.
    </p>

</div>

<div id="cart-message"></div>

<?php

$user_id = $user['user_id'];

$stmt = $pdo->prepare("
    SELECT
        cart_items.cart_item_id,
        products.product_name,
        products.price,
        products.stock_quantity,
        cart_items.quantity
    FROM cart_items
    JOIN carts
        ON cart_items.cart_id = carts.cart_id
    JOIN products
        ON cart_items.product_id = products.product_id
    WHERE carts.user_id = ?
");

$stmt->execute([$user_id]);

$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php if (empty($cart_items)): ?>

<div class="cart-empty">

    <h3>Your cart is empty</h3>

    <p>Add products to start shopping.</p>

    <a href="../../index.php"
       class="btn btn-brand">
       Browse Products
    </a>

</div>

<?php else: ?>

<?php $total = 0; ?>

<?php foreach($cart_items as $item): ?>

<?php

$subtotal = $item['price'] * $item['quantity'];
$total += $subtotal;

?>
    
<div class="cart-item-card">

    <h4 class="cart-product-name">
        <?php echo $item['product_name']; ?>
    </h4>

    <br>

    RM <?php echo number_format($item['price'], 2); ?>

    <p>
        Available Stock:
        <?php echo $item['stock_quantity']; ?>
    </p>

    <form method="POST"
        action="update.php"
        class="update-cart-form">

        <input
            type="hidden"
            name="cart_item_id"
            value="<?php echo $item['cart_item_id']; ?>"
        >

        <button
            type="submit"
            name="action"
            value="decrease"
        >
            -
        </button>

        <span class="cart-quantity">
            <?php echo $item['quantity']; ?>
        </span>

        <button
            type="submit"
            name="action"
            value="increase"
        >
            +
        </button>

    </form>

    <div class="item-message"></div>

    <br>

    Subtotal:
    RM <?php echo number_format($subtotal, 2); ?>

    <br></br>

    <form method="POST" action="remove.php">

    <input
        type="hidden"
        name="cart_item_id"
        value="<?php echo $item['cart_item_id']; ?>"
    >

    <button type="submit"
            class="btn btn-outline-danger btn-sm">
        Remove
    </button>

</form>

</div>

<?php endforeach; ?>

<div class="cart-total-box">

    <h3>
        Cart Total:
        RM <?php echo number_format($total, 2); ?>
    </h3>

    <div class="cart-actions">

        <a href="../../index.php"
           class="btn btn-outline-dark">
            Continue Shopping
        </a>

        <a href="../checkout/index.php"
            class="btn btn-brand">
            Checkout
        </a>

    </div>

</div>

<?php endif; ?>

<script src="../../assets/js/cart.js?v=1.0"></script>
</main>

<?php
require_once '../../includes/footer.php';
?>