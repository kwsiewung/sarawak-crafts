<?php

$page_title = "My Cart";
$module_css = "cart.css";

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

$user = auth_current_user();

// Redirect guests to the login page
if ($user === null) {
    header("Location: " . auth_base_url() . "modules/auth/login.php");
    exit;
}

require_once '../../includes/header.php';

$user_id = $user['user_id'];

// Fetch cart products
$stmt = $pdo->prepare("
    SELECT
        cart_items.cart_item_id,
        products.product_id,
        products.product_name,
        products.image_path,
        products.price,
        products.stock_quantity,
        products.is_available,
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

// Calculate cart summary
$total = 0;
$total_quantity = 0;
$product_count = count($cart_items);
$unavailable_count = 0;

foreach ($cart_items as $item) {
    if ((int) $item['is_available']) {
        $total += $item['price'] * $item['quantity'];
    } else {
        $unavailable_count++;
    }
    $total_quantity += (int) $item['quantity'];
}

$shop_page_url = $base_url . "modules/catalog/index.php";
?>

<main class="container my-5">

    <!-- Cart Header -->
    <div class="cart-header">

        <h1>My Cart</h1>

        <p>
            Review and manage your selected products.
        </p>

    </div>

    <div id="cart-message"></div>
    <?php if (!empty($_SESSION['cart_message'])): ?>
        <p class="alert alert-warning" role="status"><?= auth_escape($_SESSION['cart_message']) ?></p>
        <?php unset($_SESSION['cart_message']); ?>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>

        <!-- Empty Cart -->
        <div class="cart-empty">

            <i class="bi bi-cart-x fs-1"></i>

            <h3>Your cart is empty</h3>

            <p>Add products to start shopping.</p>

            <a href="<?= htmlspecialchars($shop_page_url) ?>"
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

                                <?php if (!(int) $item['is_available']): ?>
                                    <span class="text-danger">No longer available for purchase</span>
                                <?php elseif ($item['stock_quantity'] > 0): ?>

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
                                        <?= (int) $item['is_available'] ? '' : 'disabled' ?>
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

                    <a href="<?= htmlspecialchars($shop_page_url) ?>"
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

                            <p id="cart-unavailable-warning" class="text-danger mb-2" role="status" <?= $unavailable_count ? '' : 'hidden' ?>>
                                Remove unavailable products before proceeding to checkout.
                            </p>
                            <a id="cart-checkout-link" href="../checkout/index.php"
                               class="btn btn-brand w-100 <?= $unavailable_count ? 'd-none' : '' ?>">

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