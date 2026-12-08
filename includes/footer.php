<?php
// Detect subfolder automatically if $base_url is missing or just "/"
$script_dir = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/"));
$project_prefix = preg_replace("#/(modules|admin|auth|cart|catalog|checkout|includes|config|database).*$#", "", $script_dir);
$project_prefix = ($project_prefix === "" || $project_prefix === "/") ? "/" : rtrim($project_prefix, "/") . "/";

if (!empty($base_url) && rtrim($base_url, "/") !== "") {
    $footer_base_url = rtrim($base_url, "/") . "/";
    if ($footer_base_url === "/" && $project_prefix !== "/") {
        $footer_base_url = $project_prefix;
    }
} else {
    $footer_base_url = $project_prefix;
}

$footer_home_url = $home_url ?? ($footer_base_url . "index.php");
$footer_shop_url = $shop_url ?? ($footer_base_url . "modules/catalog/index.php");
$footer_categories_url = $categories_url ?? ($footer_base_url . "modules/catalog/index.php#categories");
$footer_about_url = $about_url ?? ($footer_base_url . "about.php");
?>

<!-- Footer -->
<footer class="site-footer mt-auto pt-5 pb-3">

    <div class="container">

        <div class="row g-4">

            <!-- Brand Information -->
            <div class="col-lg-4 col-md-6">

                <h4 class="site-footer-brand">
                    SarawakMart
                </h4>

                <p class="small">
                    Local Products, Global Opportunities.
                </p>

                <p class="text-white-50 small">
                    Discover the beauty of Sarawak through
                    local craftsmanship, cultural heritage
                    and unique handmade products.
                </p>

            </div>

            <!-- Marketplace Links -->
            <div class="col-lg-2 col-md-6">

                <h6 class="fw-bold mb-3">Marketplace</h6>

                <ul class="list-unstyled small">

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_home_url) ?>"
                           class="text-white-50 text-decoration-none">
                            Home
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_categories_url) ?>"
                           class="text-white-50 text-decoration-none">
                            Categories
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_shop_url) ?>"
                           class="text-white-50 text-decoration-none">
                            Shop All
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_about_url) ?>"
                           class="text-white-50 text-decoration-none">
                            About Us
                        </a>
                    </li>

                </ul>

            </div>

            <!-- Customer & Seller Support -->
            <div class="col-lg-3 col-md-6">

                <h6 class="fw-bold mb-3">Support &amp; Accounts</h6>

                <ul class="list-unstyled small">

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_base_url) ?>modules/auth/profile.php"
                           class="text-white-50 text-decoration-none">
                            My Account
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_base_url) ?>modules/cart/index.php"
                           class="text-white-50 text-decoration-none">
                            Shopping Cart
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_about_url) ?>#delivery"
                           class="text-white-50 text-decoration-none">
                            Nationwide &amp; Sarawak Delivery
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="<?= htmlspecialchars($footer_about_url) ?>#artisans"
                           class="text-white-50 text-decoration-none">
                            Verified Local Artisans
                        </a>
                    </li>

                </ul>

            </div>

            <!-- Contact Information -->
            <div class="col-lg-3 col-md-6">

                <h6 class="fw-bold mb-3">Contact Us</h6>

                <p class="small text-white-50 mb-2">
                    <i class="bi bi-geo-alt me-2"></i>
                    Kuching, Sarawak, Malaysia
                </p>

                <p class="small text-white-50 mb-2">
                    <i class="bi bi-envelope me-2"></i>
                    support@sarawakmart.my
                </p>

                <p class="small text-white-50 mb-0">
                    <i class="bi bi-clock me-2"></i>
                    Mon–Fri, 9:00 AM – 6:00 PM (MYT)
                </p>

            </div>

        </div>

        <hr class="border-secondary mt-4">

        <!-- Copyright -->
        <div class="text-center small text-white-50">

            <p class="mb-1">
                &copy; <?= date("Y") ?> SarawakMart.
                All Rights Reserved.
            </p>

            <p class="mb-0">
                Made with pride in Sarawak, Malaysia.
            </p>

        </div>

    </div>

</footer>

<!-- Bootstrap JavaScript -->
<<<<<<< Updated upstream

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
=======
<script src="<?= htmlspecialchars($footer_base_url) ?>assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
>>>>>>> Stashed changes

<?php if (!empty($module_js) && $module_js === 'dashboard.js'): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<?php endif; ?>

<!-- Module Specific JavaScript -->
<?php if (!empty($module_js)): ?>
    <script src="<?= htmlspecialchars($footer_base_url) ?>assets/js/<?= htmlspecialchars($module_js) ?>"></script>
<?php endif; ?>

</body>
</html>