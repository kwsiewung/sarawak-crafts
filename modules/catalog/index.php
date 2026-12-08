<?php

$page_title = "Home";
$module_css = "catalog.css";
$enable_catalog_search = true;

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../includes/header.php";

// Map Bootstrap icons to category names
$category_icons = [
    "Pua Kumbu" => "bi-grid-3x3-gap",
    "Beadwork" => "bi-gem",
    "Wood Carvings" => "bi-tree",
    "Pottery" => "bi-cup-hot"
];

// Fetch all categories for the filter dropdown and cards
$cat_stmt = $pdo->prepare("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
");
$cat_stmt->execute();
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

// Read filter, sort, and pagination inputs from URL
$search = trim($_GET["search"] ?? "");
$category_id = isset($_GET["category"]) && is_numeric($_GET["category"]) ? (int)$_GET["category"] : 0;
$min_price = isset($_GET["min_price"]) && $_GET["min_price"] !== "" && is_numeric($_GET["min_price"]) ? (float)$_GET["min_price"] : null;
$max_price = isset($_GET["max_price"]) && $_GET["max_price"] !== "" && is_numeric($_GET["max_price"]) ? (float)$_GET["max_price"] : null;
$sort = $_GET["sort"] ?? "newest";
$page = isset($_GET["page"]) && is_numeric($_GET["page"]) && (int)$_GET["page"] > 0 ? (int)$_GET["page"] : 1;

$per_page = 8;
$offset = ($page - 1) * $per_page;

// Build dynamic WHERE conditions safely
$conditions = ['p.is_available = 1'];
$params = [];

if ($search !== "") {
    $conditions[] = "(p.product_name LIKE :search_name OR p.description LIKE :search_description)";
    $keyword = "%" . $search . "%";
    $params[":search_name"] = $keyword;
    $params[":search_description"] = $keyword;
}

if ($category_id > 0) {
    $conditions[] = "p.category_id = :category_id";
    $params[":category_id"] = $category_id;
}

if ($min_price !== null) {
    $conditions[] = "p.price >= :min_price";
    $params[":min_price"] = $min_price;
}

if ($max_price !== null) {
    $conditions[] = "p.price <= :max_price";
    $params[":max_price"] = $max_price;
}

$where_sql = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Whitelist ORDER BY options to prevent SQL injection
$order_map = [
    "newest" => "p.created_at DESC, p.product_id DESC",
    "price_asc" => "p.price ASC",
    "price_desc" => "p.price DESC"
];
$order_sql = $order_map[$sort] ?? $order_map["newest"];

// Count total matching products for pagination
$count_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    $where_sql
");
$count_stmt->execute($params);
$total_products = (int)$count_stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total_products / $per_page));

if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $per_page;
}

// Fetch paginated products
$prod_sql = "
    SELECT p.product_id, p.product_name, p.price, p.stock_quantity,
           p.image_path, p.is_available, c.category_name
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    $where_sql
    ORDER BY $order_sql
    LIMIT :limit OFFSET :offset
";
$prod_stmt = $pdo->prepare($prod_sql);

foreach ($params as $key => $value) {
    $prod_stmt->bindValue($key, $value);
}
$prod_stmt->bindValue(":limit", $per_page, PDO::PARAM_INT);
$prod_stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$prod_stmt->execute();
$products = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper to keep active filters in pagination links
function buildPageUrl($target_page) {
    $query = $_GET;
    $query["page"] = $target_page;
    return "?" . http_build_query($query) . "#featured-products";
}

?>

<main class="container catalog-home my-4">

    <!-- ==================== HERO SECTION ==================== -->

    <section class="catalog-hero">

        <div class="row align-items-center">

            <div class="col-lg-7">

                <p class="hero-label">
                    Discover the Heritage of Sarawak
                </p>

                <h1 class="hero-title">
                    Discover Sarawak.<br>
                    Celebrate Local.
                </h1>

                <p class="hero-description">
                    Explore unique handicrafts, traditional
                    artistry and locally inspired creations
                    from the Land of the Hornbills.
                </p>

                <a href="#featured-products"
                   class="btn btn-accent">

                    Explore Collection

                    <i class="bi bi-arrow-right ms-2"></i>

                </a>

            </div>

            <div class="col-lg-5">
                <div class="hero-visual">
                    <!-- SarawakMart Brand Logo -->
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
                            src="<?php echo $base_url; ?>assets/images/brand/logo-icon.png"
                            alt="SarawakMart Logo"
                            class="img-fluid"
                            style="width: 100%; height: auto; object-fit: contain;"
                        >
                    </div>
                </div>
            </div>
        </div>

    </section>


    <!-- ==================== CATEGORIES ==================== -->

    <section id="categories" class="catalog-section">

        <div class="section-heading">

            <h2>Shop by Category</h2>

            <p>
                Explore the diversity of Sarawak craftsmanship.
            </p>

        </div>

        <div class="row g-3">

            <?php foreach ($categories as $category): ?>
                <?php
                    $icon = $category_icons[$category["category_name"]] ?? "bi-tag";
                    $is_active = ($category_id === (int)$category["category_id"]);
                ?>

                <div class="col-6 col-md-3">

                    <a href="?category=<?php echo (int)$category["category_id"]; ?>#featured-products"
                       class="category-card w-100 text-decoration-none d-block text-center <?php echo $is_active ? 'border-dark' : ''; ?>">

                        <div class="category-icon">

                            <i class="bi <?php echo htmlspecialchars($icon); ?>"></i>

                        </div>

                        <h5>
                            <?php echo htmlspecialchars($category["category_name"]); ?>
                        </h5>

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- ==================== FEATURED PRODUCTS ==================== -->

    <section id="featured-products" class="catalog-section">

        <div class="section-heading">

            <h2>Featured Products</h2>

            <p>
                Discover our collection of Sarawak-inspired crafts.
            </p>

        </div>

        <!-- Search, Filter & Sort Form -->
        <form method="GET" action="#featured-products" class="card p-3 mb-4 shadow-sm border-0">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small text-muted mb-1">Search</label>
                    <input type="text"
                           id="search"
                           name="search"
                           class="form-control form-control-sm"
                           placeholder="Keyword..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <div class="col-md-2">
                    <label for="category" class="form-label small text-muted mb-1">Category</label>
                    <select id="category" name="category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat["category_id"]; ?>"
                                <?php echo $category_id === (int)$cat["category_id"] ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($cat["category_name"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label for="min_price" class="form-label small text-muted mb-1">Min Price (RM)</label>
                    <input type="number"
                           id="min_price"
                           name="min_price"
                           class="form-control form-control-sm"
                           min="0"
                           step="0.01"
                           placeholder="0"
                           value="<?php echo $min_price !== null ? htmlspecialchars((string)$min_price) : ""; ?>">
                </div>

                <div class="col-6 col-md-2">
                    <label for="max_price" class="form-label small text-muted mb-1">Max Price (RM)</label>
                    <input type="number"
                           id="max_price"
                           name="max_price"
                           class="form-control form-control-sm"
                           min="0"
                           step="0.01"
                           placeholder="500"
                           value="<?php echo $max_price !== null ? htmlspecialchars((string)$max_price) : ""; ?>">
                </div>

                <div class="col-md-2">
                    <label for="sort" class="form-label small text-muted mb-1">Sort By</label>
                    <select id="sort" name="sort" class="form-select form-select-sm">
                        <option value="newest" <?php echo $sort === "newest" ? "selected" : ""; ?>>Newest</option>
                        <option value="price_asc" <?php echo $sort === "price_asc" ? "selected" : ""; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php echo $sort === "price_desc" ? "selected" : ""; ?>>Price: High to Low</option>
                    </select>
                </div>

                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-brand btn-sm">
                        Filter
                    </button>
                </div>
            </div>
        </form>

        <!-- Product Filter Toolbar -->
        <div class="catalog-toolbar">

            <p id="productCount"
               class="mb-0 text-muted"
               aria-live="polite">
                Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products
            </p>

            <a href="index.php#featured-products"
               class="btn btn-outline-dark btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i>
                Show All Products
            </a>
        </div>
        

        <?php if (empty($products)): ?>

            <!-- No Products Found -->
            <div id="emptyState" class="catalog-empty mt-4">

                <i class="bi bi-search"></i>

                <h3>No products found</h3>

                <p>
                    Try a different keyword or adjust your filters.
                </p>

            </div>

        <?php else: ?>

            <div class="row g-4">

                <?php foreach ($products as $product): ?>
                    <?php
                        $is_out_of_stock = ($product["stock_quantity"] <= 0 || !$product["is_available"]);
                    ?>

                    <div class="col-6 col-lg-3 product-item">

                        <article class="product-card">

                            <!-- Product Image -->
                            <div class="product-image">
                                <?php if (!empty($product["image_path"])): ?>
                                    <img src="<?php echo htmlspecialchars($base_url . 'assets/' . $product["image_path"]); ?>"
                                        alt="<?php echo htmlspecialchars($product["product_name"]); ?>"
                                        class="img-fluid w-100 h-100 object-fit-cover">
                                <?php else: ?>
                                    <i class="bi bi-image"></i>
                                <?php endif; ?>
                            </div>

                            <div class="product-info">

                                <span class="product-category">
                                    <?php echo htmlspecialchars($product["category_name"]); ?>
                                </span>

                                <h3 class="product-name">
                                    <?php echo htmlspecialchars($product["product_name"]); ?>
                                </h3>

                                <p class="product-price">
                                    RM <?php echo number_format((float)$product["price"], 2); ?>
                                </p>

                                <?php if ($is_out_of_stock): ?>
                                    <span class="badge bg-secondary mb-2">Out of Stock</span>
                                <?php endif; ?>

                                <a href="<?php echo htmlspecialchars($base_url); ?>modules/catalog/product_detail.php?product_id=<?php echo (int)$product["product_id"]; ?>"
                                   class="btn btn-brand w-100">
                                    View Product
                                </a>

                            </div>

                        </article>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Product pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? "disabled" : ""; ?>">
                            <a class="page-link" href="<?php echo buildPageUrl($page - 1); ?>">Previous</a>
                        </li>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? "active" : ""; ?>">
                                <a class="page-link" href="<?php echo buildPageUrl($i); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?php echo $page >= $total_pages ? "disabled" : ""; ?>">
                            <a class="page-link" href="<?php echo buildPageUrl($page + 1); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php endif; ?>

    </section>


    <!-- ==================== ABOUT SECTION ==================== -->

    <section id="about" class="catalog-about">

        <p class="about-label">
            Our Story
        </p>

        <h2>
            Connecting Culture and Commerce
        </h2>

        <p class="about-description">
            SarawakMart is a proposed online marketplace
            dedicated to showcasing the richness of Sarawak's
            cultural heritage and locally produced goods.
            Our goal is to connect local craftsmanship with
            customers beyond geographical boundaries.
        </p>

        <p class="about-tagline">
            Local Products, Global Opportunities.
        </p>

    </section>

</main>

<?php

require_once __DIR__ . "/../../includes/footer.php";

?>
