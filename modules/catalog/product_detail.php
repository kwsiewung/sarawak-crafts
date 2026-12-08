<?php

$page_title = "Product Details";
$module_css = "catalog.css";
$enable_catalog_search = true;

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../includes/header.php";

// Validate product_id from URL
$product_id = isset($_GET["product_id"]) && is_numeric($_GET["product_id"])
    ? (int)$_GET["product_id"]
    : 0;

$product = null;

if ($product_id > 0) {
    $stmt = $pdo->prepare("
        SELECT p.product_id, p.product_name, p.description, p.price,
               p.stock_quantity, p.image_path, p.is_available, c.category_name
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id = :product_id
        LIMIT 1
    ");
    $stmt->execute([":product_id" => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
}

?>

<main class="container my-5">

    <div class="mb-4">
        <a href="../../index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>
            Back to Catalog
        </a>
    </div>

    <?php if (!$product): ?>

        <div class="catalog-empty text-center py-5">
            <i class="bi bi-exclamation-circle fs-1 text-muted"></i>
            <h2 class="mt-3">Product not found</h2>
            <p class="text-muted">
                The product you are looking for does not exist or may have been removed.
            </p>
            <a href="../../index.php" class="btn btn-brand mt-2">
                Return to Home
            </a>
        </div>

    <?php else: ?>

        <?php if (!empty($_SESSION['cart_message'])): ?>

        <div class="alert alert-success">

            <?php
            echo $_SESSION['cart_message'];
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
            $is_out_of_stock = ($product["stock_quantity"] <= 0 || !$product["is_available"]);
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
                <form action="../cart/add.php" method="POST" class="d-flex gap-3 align-items-center">
                    <input type="hidden"
                        name="product_id" 
                        value="<?php echo (int)$product["product_id"]; ?>">
                    
                    <input type="hidden"
                        name="return_to"
                        value="../catalog/product_detail.php?product_id=<?php 
                    echo (int)$product["product_id"]; ?>">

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
            </div>

        </div>

    <?php endif; ?>

</main>

<?php

require_once __DIR__ . "/../../includes/footer.php";

?>