<?php

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

$user = auth_current_user();

$stmt = $pdo->query("SELECT * FROM products");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Shopping Cart</title>
</head>
<body>

<h1>Products</h1>

<?php foreach ($products as $product): ?>

    <div>
        <h3><?php echo $product['product_name']; ?></h3>
        <p>RM <?php echo $product['price']; ?></p>
        
        <form method="POST" action="add.php">
    
            <input
                type="hidden"
                name="product_id"
                value="<?php echo $product['product_id']; ?>"
            >

            <button type="submit">
                Add To Cart
            </button>

        </form>

        <hr>
        
    </div>

<?php endforeach; ?>


<h2>My Cart</h2>

<?php

$user_id = $user['user_id'];

$stmt = $pdo->prepare("
    SELECT
        cart_items.cart_item_id,
        products.product_name,
        products.price,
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

<?php $total = 0; ?>

<?php foreach($cart_items as $item): ?>

<?php

$subtotal = $item['price'] * $item['quantity'];
$total += $subtotal;

?>
    
<div>

    <strong>
        <?php echo $item['product_name']; ?>
    </strong>

    <br>

    RM <?php echo $item['price']; ?>

    <br>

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

        <?php echo $item['quantity']; ?>

        <button
            type="submit"
            name="action"
            value="increase"
        >
            +
        </button>

    </form>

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

    <button type="submit">
        Remove
    </button>

</form>

</div>

<hr>

<?php endforeach; ?>

<h3>
Cart Total:
RM <?php echo number_format($total, 2); ?>
</h3>

<script src="../../assets/js/cart.js"></script>
</body>
</html>