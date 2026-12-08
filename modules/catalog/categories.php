<?php

$page_title = "Categories";
$module_css = "catalog.css";
$enable_catalog_search = false;

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../includes/header.php";

if (!function_exists("renderCategorySvg")) {
    function renderCategorySvg(string $category_name): string {
        $name = strtolower(trim($category_name));

        if (str_contains($name, 'bead')) {
            return <<<'SVG'
<svg viewBox="0 0 64 64" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M10 18c8 12 16 16 22 16s14-4 22-16" />
    <circle cx="16" cy="24" r="3.5" fill="currentColor" fill-opacity="0.18" />
    <circle cx="25" cy="30" r="3.8" fill="currentColor" fill-opacity="0.18" />
    <circle cx="32" cy="34" r="4.2" fill="currentColor" fill-opacity="0.28" />
    <circle cx="39" cy="30" r="3.8" fill="currentColor" fill-opacity="0.18" />
    <circle cx="48" cy="24" r="3.5" fill="currentColor" fill-opacity="0.18" />
    <path d="M32 38l5 8-5 8-5-8 5-8z" fill="currentColor" fill-opacity="0.15" />
</svg>
SVG;
        }

        if (str_contains($name, 'pottery') || str_contains($name, 'clay') || str_contains($name, 'ceramic')) {
            return <<<'SVG'
<svg viewBox="0 0 64 64" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M22 14h20" />
    <path d="M24 14c0 5-10 10-10 21 0 11 7 17 18 17s18-6 18-17c0-11-10-16-10-21" />
    <path d="M15 31h34" />
    <path d="M24 31l4 4 4-4 4 4 4-4" />
</svg>
SVG;
        }

        if (str_contains($name, 'pua') || str_contains($name, 'kumbu') || str_contains($name, 'weav') || str_contains($name, 'textile')) {
            return <<<'SVG'
<svg viewBox="0 0 64 64" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <rect x="12" y="12" width="40" height="40" rx="4" />
    <path d="M32 16L48 32L32 48L16 32Z" />
    <path d="M32 24L40 32L32 40L24 32Z" fill="currentColor" fill-opacity="0.2" />
    <circle cx="32" cy="32" r="2.2" fill="currentColor" />
</svg>
SVG;
        }

        if (str_contains($name, 'wood') || str_contains($name, 'carv')) {
            return <<<'SVG'
<svg viewBox="0 0 64 64" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M32 10l16 8v16c0 11-7 17-16 21-9-4-16-10-16-21V18l16-8z" />
    <path d="M32 17v31" />
    <path d="M23 26c4 0 7 3 9 6 2-3 5-6 9-6" />
    <path d="M24 38c3 0 6 2 8 5 2-3 5-5 8-5" />
</svg>
SVG;
        }

        return <<<'SVG'
<svg viewBox="0 0 64 64" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M32 12l20 10v20L32 52 12 42V22l20-10z" />
    <circle cx="32" cy="32" r="5" />
</svg>
SVG;
    }
}

function getCategoryNotes(string $category_name): array {
    $name = strtolower(trim($category_name));

    if (str_contains($name, 'bead')) {
        return [
            "origin" => "Beaded ornaments & accessories",
            "summary" => "Intricate patterned beadwork inspired by Sarawak cultural motifs for jewelry, accents, and keepsakes."
        ];
    }
    if (str_contains($name, 'pottery') || str_contains($name, 'clay') || str_contains($name, 'ceramic')) {
        return [
            "origin" => "Shaped clay & vessels",
            "summary" => "Earthy bowls, planters, and decorative vessels crafted with traditional form and textured finishes."
        ];
    }
    if (str_contains($name, 'pua') || str_contains($name, 'kumbu') || str_contains($name, 'weav') || str_contains($name, 'textile')) {
        return [
            "origin" => "Handwoven ceremonial textiles",
            "summary" => "Symbolic geometric weaves rooted in Iban heritage, celebrating pattern, color, and storytelling."
        ];
    }
    if (str_contains($name, 'wood') || str_contains($name, 'carv')) {
        return [
            "origin" => "Carved timber & natural motifs",
            "summary" => "Hand-carved masks, reliefs, bamboo accents, and functional pieces shaped from wood and natural materials."
        ];
    }

    return [
        "origin" => "Local Sarawak craft",
        "summary" => "Authentic handmade pieces created by local artisans across Sarawak."
    ];
}

$cat_stmt = $pdo->prepare("
    SELECT c.category_id,
           c.category_name,
           COUNT(p.product_id) AS available_count,
           MIN(p.price) AS min_price
    FROM categories c
    LEFT JOIN products p
        ON p.category_id = c.category_id
       AND p.is_available = 1
    GROUP BY c.category_id, c.category_name
    ORDER BY c.category_name ASC
");
$cat_stmt->execute();
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

$shop_url = $base_url . "modules/catalog/index.php";
?>

<main class="container catalog-home my-4">

    <section class="catalog-section pt-2">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="h2 mb-1">Craft Categories</h1>
                <p class="text-muted small mb-0">
                    Learn about Sarawak's core craft traditions and jump straight into each collection.
                </p>
            </div>
            <a href="<?= htmlspecialchars($shop_url) ?>" class="btn btn-outline-dark btn-sm">
                View All Products <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($categories as $category): ?>
                <?php
                    $count = (int)$category["available_count"];
                    $min_p = $category["min_price"] !== null ? (float)$category["min_price"] : null;
                    $notes = getCategoryNotes($category["category_name"]);
                ?>
                <div class="col-12 col-md-6">
                    <div class="card h-100 border-0 shadow-sm p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="category-icon d-inline-flex align-items-center justify-content-center flex-shrink-0 mb-0"
                                     style="color: #7A1C1C;">
                                    <?= renderCategorySvg($category["category_name"]) ?>
                                </div>
                                <div>
                                    <h2 class="h5 mb-0"><?= htmlspecialchars($category["category_name"]) ?></h2>
                                    <span class="small text-muted"><?= htmlspecialchars($notes["origin"]) ?></span>
                                </div>
                            </div>

                            <p class="small text-muted mb-3">
                                <?= htmlspecialchars($notes["summary"]) ?>
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
                            <div class="small">
                                <strong><?= $count ?></strong> <?= $count === 1 ? "item" : "items" ?>
                                <?php if ($min_p !== null): ?>
                                    <span class="text-muted">&middot; From RM <?= number_format($min_p, 2) ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="<?= htmlspecialchars($shop_url) ?>?category=<?= (int)$category["category_id"] ?>#shop-catalog"
                               class="btn btn-brand btn-sm">
                                Browse <?= htmlspecialchars($category["category_name"]) ?>
                                <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<?php
require_once __DIR__ . "/../../includes/footer.php";
?>