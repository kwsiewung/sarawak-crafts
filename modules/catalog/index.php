<?php

$page_title = "Shop";
$module_css = "catalog.css";
<<<<<<< Updated upstream
$module_js = "catalog.js";
=======
$enable_catalog_search = false;
>>>>>>> Stashed changes

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../includes/header.php";

$cat_stmt = $pdo->prepare("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
");
$cat_stmt->execute();
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

$suggest_stmt = $pdo->prepare("
    SELECT DISTINCT product_name
    FROM products
    WHERE is_available = 1
    ORDER BY product_name ASC
");
$suggest_stmt->execute();
$product_names = $suggest_stmt->fetchAll(PDO::FETCH_COLUMN);

$search = trim($_GET["search"] ?? "");
$category_id = isset($_GET["category"]) && is_numeric($_GET["category"]) ? (int)$_GET["category"] : 0;
$min_price = isset($_GET["min_price"]) && $_GET["min_price"] !== "" && is_numeric($_GET["min_price"]) ? (float)$_GET["min_price"] : null;
$max_price = isset($_GET["max_price"]) && $_GET["max_price"] !== "" && is_numeric($_GET["max_price"]) ? (float)$_GET["max_price"] : null;
$sort = $_GET["sort"] ?? "newest";
$page = isset($_GET["page"]) && is_numeric($_GET["page"]) && (int)$_GET["page"] > 0 ? (int)$_GET["page"] : 1;

$per_page = 8;
$offset = ($page - 1) * $per_page;

<<<<<<< Updated upstream
// Build dynamic WHERE conditions safely
$conditions = [];
=======
$conditions = ['p.is_available = 1'];
>>>>>>> Stashed changes
$params = [];

if ($search !== "") {
    $conditions[] = "(p.product_name LIKE :search OR p.description LIKE :search)";
    $params[":search"] = "%" . $search . "%";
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

$order_map = [
    "newest" => "p.created_at DESC, p.product_id DESC",
    "price_asc" => "p.price ASC",
    "price_desc" => "p.price DESC"
];
$order_sql = $order_map[$sort] ?? $order_map["newest"];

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

if (!function_exists("buildPageUrl")) {
    function buildPageUrl($target_page) {
        $query = $_GET;
        $query["page"] = $target_page;
        return "?" . http_build_query($query) . "#shop-catalog";
    }
}

$categories_page_url = $base_url . "modules/catalog/categories.php";
?>

<main class="container catalog-home my-4">

    <section id="shop-catalog" class="catalog-section pt-2">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h1 class="h2 mb-1">Shop Sarawak Crafts</h1>
                <p class="text-muted small mb-0">
                    Search, filter by category or price, and browse handmade goods.
                </p>
            </div>
            <a href="<?= htmlspecialchars($categories_page_url) ?>" class="btn btn-outline-dark btn-sm">
                Explore Craft Guide
            </a>
        </div>

        <form id="catalogFilterForm" method="GET" action="index.php#shop-catalog" class="card p-3 mb-4 shadow-sm border-0">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small text-muted mb-1">Search</label>
                    <input type="text"
                           id="search"
                           name="search"
                           list="productSuggestions"
                           class="form-control form-control-sm"
                           placeholder="Product or craft name..."
                           autocomplete="off"
                           value="<?= htmlspecialchars($search) ?>">
                    <datalist id="productSuggestions">
                        <?php foreach ($product_names as $pname): ?>
                            <option value="<?= htmlspecialchars($pname) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="col-md-2">
                    <label for="category" class="form-label small text-muted mb-1">Category</label>
                    <select id="category" name="category" class="form-select form-select-sm auto-submit-filter">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat["category_id"] ?>"
                                <?= $category_id === (int)$cat["category_id"] ? "selected" : "" ?>>
                                <?= htmlspecialchars($cat["category_name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label for="min_price" class="form-label small text-muted mb-1">Min Price (RM)</label>
                    <input type="number"
                           id="min_price"
                           name="min_price"
                           class="form-control form-control-sm auto-submit-price"
                           min="0"
                           step="0.01"
                           placeholder="0"
                           value="<?= $min_price !== null ? htmlspecialchars((string)$min_price) : "" ?>">
                </div>

                <div class="col-6 col-md-2">
                    <label for="max_price" class="form-label small text-muted mb-1">Max Price (RM)</label>
                    <input type="number"
                           id="max_price"
                           name="max_price"
                           class="form-control form-control-sm auto-submit-price"
                           min="0"
                           step="0.01"
                           placeholder="500"
                           value="<?= $max_price !== null ? htmlspecialchars((string)$max_price) : "" ?>">
                </div>

                <div class="col-md-2">
                    <label for="sort" class="form-label small text-muted mb-1">Sort By</label>
                    <select id="sort" name="sort" class="form-select form-select-sm auto-submit-filter">
                        <option value="newest" <?= $sort === "newest" ? "selected" : "" ?>>Newest</option>
                        <option value="price_asc" <?= $sort === "price_asc" ? "selected" : "" ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sort === "price_desc" ? "selected" : "" ?>>Price: High to Low</option>
                    </select>
                </div>

                <div class="col-md-1 d-grid">
                    <a href="index.php#shop-catalog" class="btn btn-outline-dark btn-sm">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="catalog-toolbar">
            <p id="productCount"
               class="mb-0 text-muted"
               aria-live="polite">
                Showing <?= count($products) ?> of <?= $total_products ?> products
            </p>
        </div>

        <?php if (empty($products)): ?>
            <div id="emptyState" class="catalog-empty mt-4">
                <i class="bi bi-search"></i>
                <h3>No products found</h3>
                <p>Try a different keyword or adjust your filters.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($products as $product): ?>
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
                                <span class="product-category">
                                    <?= htmlspecialchars($product["category_name"]) ?>
                                </span>
                                <h3 class="product-name">
                                    <?= htmlspecialchars($product["product_name"]) ?>
                                </h3>
                                <p class="product-price">
                                    RM <?= number_format((float)$product["price"], 2) ?>
                                </p>
                                <?php if ($is_out_of_stock): ?>
                                    <span class="badge bg-secondary mb-2">Out of Stock</span>
                                <?php endif; ?>
<<<<<<< Updated upstream

                                <a href="modules/catalog/product_detail.php?product_id=<?php echo (int)$product["product_id"]; ?>"
=======
                                <a href="<?= htmlspecialchars($base_url) ?>modules/catalog/product_detail.php?product_id=<?= (int)$product["product_id"] ?>"
>>>>>>> Stashed changes
                                   class="btn btn-brand w-100">
                                    View Product
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <nav aria-label="Product pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?= $page <= 1 ? "disabled" : "" ?>">
                            <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($page - 1)) ?>">Previous</a>
                        </li>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?= $i === $page ? "active" : "" ?>">
                                <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($i)) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= $page >= $total_pages ? "disabled" : "" ?>">
                            <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($page + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("catalogFilterForm");
    if (!form) return;

    let priceTimer = null;

    function submitFilterForm() {
        if (typeof form.requestSubmit === "function") {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

    const searchInput = document.getElementById("search");
    if (searchInput) {
        searchInput.addEventListener("change", function () {
            submitFilterForm();
        });
        searchInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                submitFilterForm();
            }
        });
    }

    form.querySelectorAll(".auto-submit-filter").forEach(function (selectEl) {
        selectEl.addEventListener("change", submitFilterForm);
    });

    const priceInputs = form.querySelectorAll(".auto-submit-price");
    priceInputs.forEach(function (inputEl) {
        inputEl.addEventListener("change", function () {
            clearTimeout(priceTimer);
            submitFilterForm();
        });
        inputEl.addEventListener("input", function () {
            clearTimeout(priceTimer);
            priceTimer = setTimeout(submitFilterForm, 600);
        });
    });
});
</script>

<?php
require_once __DIR__ . "/../../includes/footer.php";
<<<<<<< Updated upstream

=======
>>>>>>> Stashed changes
?>