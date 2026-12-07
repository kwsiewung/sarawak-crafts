<?php

require_once '../../config/db.php';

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

$user_id = 2;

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

<<<<<<< Updated upstream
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
=======
    <!-- Cart Header -->
    <div class="cart-header">

        <h1>My Cart</h1>

        <p>
            Review and manage your selected products.
        </p>

    </div>

    <div id="cart-message"></div>

    <?php if (empty($cart_items)): ?>

        <!-- Empty Cart -->
        <div class="cart-empty">

            <i class="bi bi-cart-x fs-1"></i>

            <h3>Your cart is empty</h3>

            <p>Add products to start shopping.</p>

            <a href="../../index.php"
               class="btn btn-brand">
                Browse Products
            </a>

        </div>

    <?php else: ?>

        <!-- Cart Layout -->
        <div class="row g-4 cart-layout">

            <!-- LEFT: Shopping Cart -->
            <div class="col-12 col-lg-8">

                <div class="cart-list-header">

                    <h4>Shopping Cart</h4>

                    <span class="cart-product-count">
                        <?= $product_count ?>
                        <?= $product_count === 1 ? 'product' : 'products' ?>
                    </span>

                </div>

                <?php foreach ($cart_items as $item): ?>

                    <?php
                    $subtotal = $item['price'] * $item['quantity'];
                    ?>

                    <div class="cart-item-card">

                        <!-- Product Image -->
                        <div class="cart-product-image">

                            <?php if (!empty($item['image_path'])): ?>

                                <img
                                    src="<?= htmlspecialchars($base_url . 'assets/' . $item['image_path']) ?>"
                                    alt="<?= htmlspecialchars($item['product_name']) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="cart-image-placeholder">
                                    <i class="bi bi-image"></i>
                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- Product Information -->
                        <div class="cart-product-info">

                            <h4 class="cart-product-name">
                                <?= htmlspecialchars($item['product_name']) ?>
                            </h4>

                            <div class="cart-product-price">
                                RM <?= number_format($item['price'], 2) ?>
                            </div>

                            <div class="cart-product-stock">

                                <?php if ($item['stock_quantity'] > 0): ?>

                                    <i class="bi bi-check-circle"></i>
                                    <?= (int) $item['stock_quantity'] ?> in stock

                                <?php else: ?>

                                    <span class="text-danger">
                                        Out of stock
                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- Quantity Control -->
                            <div class="cart-quantity-section">

                                <form method="POST"
                                      action="update.php"
                                      class="update-cart-form">

                                    <input
                                        type="hidden"
                                        name="cart_item_id"
                                        value="<?= (int) $item['cart_item_id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="action"
                                        value="decrease"
                                        aria-label="Decrease quantity"
                                    >
                                        <i class="bi bi-dash"></i>
                                    </button>

                                    <span class="cart-quantity">
                                        <?= (int) $item['quantity'] ?>
                                    </span>

                                    <button
                                        type="submit"
                                        name="action"
                                        value="increase"
                                        aria-label="Increase quantity"
                                    >
                                        <i class="bi bi-plus"></i>
                                    </button>

                                </form>

                            </div>

                            <div class="item-message"></div>

                        </div>

                        <!-- Product Actions -->
                        <div class="cart-product-actions">

                            <!-- Remove Product -->
                            <form method="POST" action="remove.php">

                                <input
                                    type="hidden"
                                    name="cart_item_id"
                                    value="<?= (int) $item['cart_item_id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="cart-remove-btn btn btn-outline-danger btn-sm"
                                    title="Remove product"
                                    aria-label="Remove product"
                                >
                                    <i class="bi bi-trash3"></i>
                                </button>

                            </form>

                            <!-- Product Subtotal -->
                            <div class="cart-subtotal">

                                <span class="cart-subtotal-label">
                                    Subtotal
                                </span>

                                <strong class="cart-subtotal-value">
                                    RM <?= number_format($subtotal, 2) ?>
                                </strong>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

                <!-- Continue Shopping -->
                <div class="cart-continue-shopping">

                    <a href="../../index.php"
                       class="btn btn-outline-dark">

                        <i class="bi bi-arrow-left me-2"></i>
                        Continue Shopping

                    </a>

                </div>

            </div>

            <!-- RIGHT: Order Summary -->
            <div class="col-12 col-lg-4">

                <aside class="cart-order-summary">

                    <div class="cart-total-box">

                        <h4 class="summary-title">
                            Order Summary
                        </h4>

                        <hr>

                        <div class="summary-row">

                            <span>Products</span>

                            <strong id="summary-product-count">
                                <?= $product_count ?>
                            </strong>

                        </div>

                        <div class="summary-row">

                            <span>Total Quantity</span>

                            <strong id="summary-total-quantity">
                                <?= $total_quantity ?>
                            </strong>

                        </div>

                        <div class="summary-row">

                            <span>Subtotal</span>

                            <strong id="summary-subtotal">
                                RM <?= number_format($total, 2) ?>
                            </strong>

                        </div>

                        <hr>

                        <!-- Estimated Total -->
                        <div class="summary-total">

                            <span>Estimated Total</span>

                            <h3 id="summary-total">
                                RM <?= number_format($total, 2) ?>
                            </h3>

                        </div>

                        <!-- Checkout Button -->
                        <div class="cart-actions">

                            <a href="../checkout/index.php"
                               class="btn btn-brand w-100">

                                Proceed to Checkout
                                <i class="bi bi-arrow-right ms-2"></i>

                            </a>

                        </div>

                    </div>

                </aside>

            </div>

        </div>

    <?php endif; ?>

    <!-- Remove Product Confirmation Modal -->
    <div class="modal fade"
            id="removeCartModal"
            tabindex="-1"
            aria-labelledby="removeCartModalTitle"
            aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content cart-confirm-modal">

                <!-- Close Button -->
                <div class="modal-header border-0 pb-0">

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                    </button>

                </div>

                <!-- Confirmation Content -->
                <div class="modal-body text-center">

                    <div class="cart-confirm-icon">
                        <i class="bi bi-trash3"></i>
                    </div>

                    <h4 id="removeCartModalTitle">
                        Remove this item?
                    </h4>

                    <p class="cart-confirm-description">
                        Are you sure you want to remove
                        <strong id="removeProductName">this product</strong>
                        from your shopping cart?
                    </p>

                </div>

                <!-- Confirmation Actions -->
                <div class="modal-footer border-0">

                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button"
                            class="btn btn-brand"
                            id="confirmRemoveBtn">

                        <i class="bi bi-trash3 me-2"></i>
                        Remove Item

                    </button>

                </div>

            </div>

        </div>

    </div>

    <script src="../../assets/js/cart.js?v=1.0"></script>

</main>

<?php
require_once '../../includes/footer.php';
?>
>>>>>>> Stashed changes
