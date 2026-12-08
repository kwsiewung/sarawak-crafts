<?php

$page_title = "Product Details";
$module_css = "catalog.css";
$enable_catalog_search = true;

require_once __DIR__ . '/../auth/auth.php';

// Validate product_id from URL
$is_admin_preview = isset($preview_product_id);
if ($is_admin_preview) {
    auth_require_role('admin');
    header('Cache-Control: no-store');
}
$product_id = filter_var($preview_product_id ?? $_GET['product_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);

$product = null;

if ($product_id > 0) {
    $pdo = auth_db();
    $publication_filter = $is_admin_preview ? '' : ' AND p.is_available = 1';
    $stmt = $pdo->prepare("
        SELECT p.product_id, p.product_name, p.description, p.price,
               p.stock_quantity, p.image_path, p.is_available, c.category_name
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id = :product_id $publication_filter
        LIMIT 1
    ");
    $stmt->execute([":product_id" => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$product) {
    http_response_code(404);
}
require_once __DIR__ . "/../../includes/header.php";

?>

<main class="container my-5">

    <div class="mb-4">
        <a href="<?= auth_escape($base_url . ($is_admin_preview ? 'modules/admin_dashboard/products/index.php' : 'index.php')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>
            <?= $is_admin_preview ? 'Back to Products' : 'Back to Catalog' ?>
        </a>
    </div>

    <?php if (!$product): ?>

        <div class="catalog-empty text-center py-5">
            <i class="bi bi-exclamation-circle fs-1 text-muted"></i>
            <h2 class="mt-3">Product not found</h2>
            <p class="text-muted">
                The product you are looking for does not exist or may have been removed.
            </p>
            <a href="<?= auth_escape($base_url) ?>" class="btn btn-brand mt-2">
                Return to Home
            </a>
        </div>

    <?php else: ?>

        <?php if ($is_admin_preview): ?>
            <p class="alert alert-info">Admin preview · <?= $product['is_available'] ? 'Published' : 'Unpublished' ?></p>
        <?php elseif (!empty($_SESSION['cart_message'])): ?>

        <div class="alert alert-success">

            <?php
            echo auth_escape($_SESSION['cart_message']);
            unset($_SESSION['cart_message']);
            ?>

            <div class="mt-3">

                <a href="../../index.php"
                class="btn btn-outline-success btn-sm">
                    Continue Shopping
                </a>

                <a href="../cart/index.php"
                class="btn btn-success btn-sm">
                    View Cart
                </a>

            </div>

        </div>

        <?php endif; ?>


        <?php
            $is_out_of_stock = $product["stock_quantity"] <= 0;
        ?>

        <div class="row g-5 align-items-start">

            <!-- Product Image -->
            <div class="col-md-6">
                <div class="product-image rounded overflow-hidden border d-flex align-items-center justify-content-center"
                     style="min-height: 380px;">
                    <?php if (!empty($product["image_path"])): ?>
                        <img src="<?php echo htmlspecialchars($base_url . 'assets/' . $product["image_path"]); ?>"
                            alt="<?php echo htmlspecialchars($product["product_name"]); ?>"
                            class="img-fluid w-100 h-100 object-fit-cover">
                    <?php else: ?>
                        <i class="bi bi-image"></i>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Product Info -->
            <div class="col-md-6">
                <span class="product-category text-uppercase text-muted small">
                    <?php echo htmlspecialchars($product["category_name"]); ?>
                </span>

                <h1 class="mt-2 mb-3">
                    <?php echo htmlspecialchars($product["product_name"]); ?>
                </h1>

                <p class="product-price fs-3 fw-bold mb-3">
                    RM <?php echo number_format((float)$product["price"], 2); ?>
                </p>

                <!-- Stock Status -->
                <div class="mb-4">
                    <?php if ($is_out_of_stock): ?>
                        <span class="badge bg-secondary fs-6">Out of Stock</span>
                    <?php else: ?>
                        <span class="badge bg-success fs-6">
                            In Stock (<?php echo (int)$product["stock_quantity"]; ?> available)
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <div class="mb-4">
                    <h5 class="fw-semibold">Description</h5>
                    <p class="text-muted">
                        <?php echo nl2br(htmlspecialchars($product["description"])); ?>
                    </p>
                </div>

                <!-- Add to Cart -->
                <?php if (!$is_admin_preview): ?>
                <form action="<?= auth_escape($base_url) ?>modules/cart/add.php" method="POST" class="d-flex gap-3 align-items-center">
                    <input type="hidden"
                        name="product_id" 
                        value="<?php echo (int)$product["product_id"]; ?>">
                    
                    <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">

                    <div style="width: 100px;">
                        <input type="number"
                               name="quantity"
                               class="form-control"
                               value="1"
                               min="1"
                               max="<?php echo max(1, (int)$product["stock_quantity"]); ?>"
                               <?php echo $is_out_of_stock ? "disabled" : ""; ?>>
                    </div>

                    <button type="submit"
                            class="btn btn-brand flex-grow-1"
                            <?php echo $is_out_of_stock ? "disabled" : ""; ?>>
                        <i class="bi bi-cart-plus me-2"></i>
                        <?php echo $is_out_of_stock ? "Out of Stock" : "Add to Cart"; ?>
                    </button>
                </form>
                <?php endif; ?>
            </div>

        </div>

    <?php endif; ?>

</main>

<?php

require_once __DIR__ . "/../../includes/footer.php";

?>
