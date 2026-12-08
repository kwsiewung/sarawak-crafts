<?php

$page_title = "Home";
$module_css = "catalog.css";
$enable_catalog_search = false;

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/header.php";

// Fetch available products and pick a balanced mix across categories (up to 4)
$all_avail_stmt = $pdo->prepare("
    SELECT p.product_id, p.product_name, p.price, p.stock_quantity,
           p.image_path, p.is_available, p.category_id, c.category_name
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    WHERE p.is_available = 1
    ORDER BY p.created_at DESC, p.product_id DESC
");
$all_avail_stmt->execute();
$all_available = $all_avail_stmt->fetchAll(PDO::FETCH_ASSOC);

$recommended_products = [];
$used_ids = [];
$seen_categories = [];

// Pass 1: one product per category for variety
foreach ($all_available as $item) {
    $cat_key = (int)$item["category_id"];
    if (!isset($seen_categories[$cat_key])) {
        $recommended_products[] = $item;
        $used_ids[(int)$item["product_id"]] = true;
        $seen_categories[$cat_key] = true;
        if (count($recommended_products) === 4) {
            break;
        }
    }
}

// Pass 2: fill up to 4 if fewer than 4 categories had items
if (count($recommended_products) < 4) {
    foreach ($all_available as $item) {
        $pid = (int)$item["product_id"];
        if (!isset($used_ids[$pid])) {
            $recommended_products[] = $item;
            $used_ids[$pid] = true;
            if (count($recommended_products) === 4) {
                break;
            }
        }
    }
}

$catalog_url = $base_url . "modules/catalog/index.php";
$categories_page_url = $base_url . "modules/catalog/categories.php";
$about_page_url = $base_url . "about.php";
?>

<main class="container catalog-home my-4">

    <!-- ==================== HERO SECTION ==================== -->
    <section class="catalog-hero">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <p class="hero-label">Discover the Heritage of Sarawak</p>
                <h1 class="hero-title">
                    Discover Sarawak.<br>
                    Celebrate Local.
                </h1>
                <p class="hero-description">
                    Explore unique handicrafts, traditional
                    artistry and locally inspired creations
                    from the Land of the Hornbills.
                </p>
                <a href="<?= htmlspecialchars($catalog_url) ?>" class="btn btn-accent">
                    Explore Collection
                    <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>

            <div class="col-lg-5">
                <div class="hero-visual">
                    <div class="d-flex align-items-center justify-content-center mx-auto"
                        style="
                            width: 320px;
                            max-width: 100%;
                            aspect-ratio: 1 / 1;
                            background-color: #FFF8E7;
                            border-radius: 50%;
                            padding: 40px;
                            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
                        ">
                        <img
                            src="<?= htmlspecialchars($base_url) ?>assets/images/brand/logo-icon.png"
                            alt="SarawakMart Logo"
                            class="img-fluid"
                            style="width: 100%; height: auto; object-fit: contain;"
                        >
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== RECOMMENDED PICKS ==================== -->
    <section id="recommended-products" class="catalog-section">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div class="section-heading text-start mb-0">
                <h2>Recommended for You</h2>
                <p class="mb-0">A cross-craft selection of standout pieces from local makers.</p>
            </div>
            <a href="<?= htmlspecialchars($catalog_url) ?>" class="btn btn-outline-dark btn-sm">
                Browse Full Shop <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if (empty($recommended_products)): ?>
            <div class="catalog-empty mt-4">
                <i class="bi bi-box-seam"></i>
                <h3>No recommended products yet</h3>
                <p>Check back soon or browse the full shop catalog.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($recommended_products as $product): ?>
                    <?php $is_out_of_stock = ($product["stock_quantity"] <= 0 || !$product["is_available"]); ?>
                    <div class="col-6 col-lg-3 product-item">
                        <article class="product-card">
                            <div class="product-image">
                                <?php if (!empty($product["image_path"])): ?>
                                    <img src="<?= htmlspecialchars($base_url . 'assets/' . $product["image_path"]) ?>"
                                         alt="<?= htmlspecialchars($product["product_name"]) ?>"
                                         class="img-fluid w-100 h-100 object-fit-cover">
                                <?php else: ?>
                                    <i class="bi bi-image"></i>
                                <?php endif; ?>
                            </div>

                            <div class="product-info">
                                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                    <span class="product-category mb-0">
                                        <?= htmlspecialchars($product["category_name"]) ?>
                                    </span>
                                    <span class="badge text-bg-light border small">Recommended</span>
                                </div>
                                <h3 class="product-name">
                                    <?= htmlspecialchars($product["product_name"]) ?>
                                </h3>
                                <p class="product-price">
                                    RM <?= number_format((float)$product["price"], 2) ?>
                                </p>
                                <?php if ($is_out_of_stock): ?>
                                    <span class="badge bg-secondary mb-2">Out of Stock</span>
                                <?php endif; ?>
                                <a href="<?= htmlspecialchars($base_url) ?>modules/catalog/product_detail.php?product_id=<?= (int)$product["product_id"] ?>"
                                   class="btn btn-brand w-100">
                                    View Product
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ==================== CRAFTED ACROSS BORNEO STRIP ==================== -->
    <section class="catalog-about text-center py-5 px-3 px-md-5">
        <p class="about-label mb-2">SarawakMart Heritage</p>
        <h2 class="mb-2">Crafted Across Borneo</h2>
        <p class="about-description mx-auto mb-4" style="max-width: 620px;">
            Explore dedicated craft traditions, learn about our local makers,
            or dive straight into the full marketplace catalog.
        </p>
        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
            <a href="<?= htmlspecialchars($categories_page_url) ?>" class="btn btn-brand px-4">
                Explore Craft Traditions
            </a>
            <a href="<?= htmlspecialchars($about_page_url) ?>" class="btn btn-outline-dark px-4">
                Read Our Story
            </a>
        </div>
    </section>

</main>

<?php
require_once __DIR__ . "/includes/footer.php";
?>