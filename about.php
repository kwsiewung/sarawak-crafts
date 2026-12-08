<?php

$page_title = "About Us";
$module_css = "catalog.css";

require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/header.php";

$about_url = $base_url . "about.php";
$shop_url = $base_url . "modules/catalog/index.php";

$featured_artisans = [
    [
        "name" => "Dayang Anyi Crafts",
        "district" => "Kapit & Kuching, Sarawak",
        "specialty" => "Handwoven Pua Kumbu & Traditional Textiles",
        "badge" => "Verified Local Artisan",
        "bio" => "Weaving traditional Sarawakian patterns with care while connecting heritage textiles directly to buyers."
    ],
    [
        "name" => "Borneo Clay & Timber Studio",
        "district" => "Serian & Kuching, Sarawak",
        "specialty" => "Handcrafted Pottery & Wood Carvings",
        "badge" => "Verified Local Artisan",
        "bio" => "Crafting functional ceramics and carved wood pieces shaped by local traditions and everyday living."
    ],
    [
        "name" => "Kenanga Beading Collective",
        "district" => "Miri, Sarawak",
        "specialty" => "Traditional Beadwork & Heritage Accessories",
        "badge" => "Verified Local Artisan",
        "bio" => "Preserving intricate beadwork techniques and supporting makers across northern Sarawak."
    ]
];
?>

<main class="container catalog-home my-4">

    <!-- ==================== MAIN OUR STORY HERO ==================== -->
    <section id="story" class="catalog-hero mb-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="d-inline-block fw-bold text-uppercase mb-2"
                      style="font-size: 1.35rem; letter-spacing: 0.08em; color: #F7D47A;">
                    Our Story
                </span>

                <h2 class="hero-title" style="font-size: clamp(1.85rem, 3.4vw, 2.75rem); line-height: 1.15;">
                    Connecting Culture<br>
                    and Commerce.
                </h2>

                <p class="hero-description">
                    SarawakMart is a dedicated online marketplace created to celebrate
                    Sarawak's rich cultural heritage, support local artisans, and bring
                    authentic handmade crafts to customers across Malaysia and beyond.
                </p>

                <!-- Highlighted Slogan -->
                <div class="my-3 ps-3 py-1"
                     style="border-left: 3px solid #F7D47A;">
                    <span class="d-block text-uppercase small"
                          style="letter-spacing: 0.1em; color: rgba(255, 248, 231, 0.75);">
                        Guiding Motto
                    </span>
                    <strong class="fs-5" style="color: #FFE08A;">
                        &ldquo;Local Products, Global Opportunities.&rdquo;
                    </strong>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="<?= htmlspecialchars($shop_url) ?>" class="btn btn-accent">
                        Explore Crafts
                        <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                    <a href="#artisans" class="btn btn-outline-light">
                        Meet Local Artisans
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="p-4 p-md-5 rounded-4"
                     style="
                         background: rgba(255, 248, 231, 0.1);
                         border: 1px solid rgba(255, 248, 231, 0.25);
                         backdrop-filter: blur(4px);
                     ">
                    <span class="d-inline-block text-uppercase fw-bold small mb-2"
                          style="letter-spacing: 0.1em; color: #F7D47A;">
                        Our Mission
                    </span>

                    <p class="mb-3" style="color: #FFF8E7; line-height: 1.65;">
                        Empowering Sarawakian makers and small businesses with a clear,
                        accessible digital storefront while keeping traditional artistry at
                        the heart of every listing.
                    </p>

                </div>
            </div>
        </div>
    </section>

    <!-- ==================== DELIVERY ==================== -->
    <section id="delivery" class="catalog-section">
        <div class="section-heading">
            <h2>Nationwide &amp; Sarawak Delivery</h2>
            <p>
                Thoughtful packaging and reliable shipping from Sarawak to your doorstep.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4">
                    <span class="badge bg-dark align-self-start mb-2">Kuching &amp; Samarahan</span>
                    <h3 class="h5">Local &amp; Nearby Delivery</h3>
                    <p class="text-muted small mb-2">Estimated arrival: 1–2 working days</p>
                    <p class="small mb-0">
                        Fast local dispatch and cushioned protective wrapping tailored for
                        ceramics, clayware, and delicate carved pieces.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4">
                    <span class="badge bg-dark align-self-start mb-2">Across Sarawak</span>
                    <h3 class="h5">Regional Division Shipping</h3>
                    <p class="text-muted small mb-2">Estimated arrival: 2–5 working days</p>
                    <p class="small mb-0">
                        Tracked parcel delivery connecting makers and buyers across Kuching,
                        Sibu, Bintulu, Miri, and neighboring communities.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm p-4">
                    <span class="badge bg-dark align-self-start mb-2">Sabah &amp; Semenanjung</span>
                    <h3 class="h5">Nationwide Malaysia Delivery</h3>
                    <p class="text-muted small mb-2">Estimated arrival: 4–7 working days</p>
                    <p class="small mb-0">
                        Secure multi-layer packing and tracked courier options bringing
                        authentic Sarawak crafts across the country.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== VERIFIED ARTISANS ==================== -->
    <section id="artisans" class="catalog-section">
        <div class="section-heading">
            <h2>Verified Local Artisans</h2>
            <p>
                Celebrating the makers, weavers, and craftspeople behind SarawakMart.
            </p>
        </div>

        <div class="row g-4">
            <?php foreach ($featured_artisans as $artisan): ?>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm p-4">
                        <span class="badge bg-success align-self-start mb-2">
                            <?= htmlspecialchars($artisan["badge"]) ?>
                        </span>
                        <h3 class="h5 mb-1"><?= htmlspecialchars($artisan["name"]) ?></h3>
                        <p class="small text-muted mb-2">
                            <i class="bi bi-geo-alt me-1"></i>
                            <?= htmlspecialchars($artisan["district"]) ?>
                        </p>
                        <p class="small fw-semibold mb-2">
                            <?= htmlspecialchars($artisan["specialty"]) ?>
                        </p>
                        <p class="small text-muted mb-0">
                            <?= htmlspecialchars($artisan["bio"]) ?>
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-4">
            <a href="<?= htmlspecialchars($shop_url) ?>" class="btn btn-brand">
                Browse All Products
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </section>

</main>

<?php
require_once __DIR__ . "/includes/footer.php";
?>