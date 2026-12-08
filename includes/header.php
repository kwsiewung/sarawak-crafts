<?php
=======
require_once __DIR__ . "/../modules/auth/auth.php";

$website_name = "SarawakMart";
$base_url = rtrim(auth_base_url(), "/") . "/";
$page_title = $page_title ?? "Home";
=======
$account_user = auth_current_user();
<<<<<<< Updated upstream
=======

// Routes matching current project structure
$home_url = $base_url . "index.php";
$shop_url = $base_url . "modules/catalog/index.php";
$categories_url = $base_url . "modules/catalog/categories.php";
$about_url = $base_url . "about.php";

// Default cart quantity
$cart_count = 0;

// Get total cart quantity for the logged-in user
if ($account_user !== null) {
    $cart_stmt = auth_db()->prepare("
        SELECT COALESCE(SUM(cart_items.quantity), 0)
        FROM cart_items
        JOIN carts
            ON cart_items.cart_id = carts.cart_id
        WHERE carts.user_id = ?
    ");

    $cart_stmt->execute([
        $account_user['user_id']
    ]);

    $cart_count = (int) $cart_stmt->fetchColumn();
}
>>>>>>> Stashed changes
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

<<<<<<< Updated upstream
    <title><?php echo htmlspecialchars($page_title); ?> | <?php echo $website_name; ?></title>
    <!-- SarawakMart Favicon -->
    <link rel="icon" type="image/png" href="<?php echo $base_url; ?>assets/images/brand/hornbill.png">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- SarawakMart Global CSS -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css">
=======
    <title>
        <?= htmlspecialchars($page_title) ?> | <?= htmlspecialchars($website_name) ?>
    </title>

    <!-- SarawakMart Favicon -->
    <link rel="icon"
          type="image/png"
          href="<?= htmlspecialchars($base_url) ?>assets/images/brand/hornbill.png">

    <!-- Bootstrap 5 CSS -->
    <link href="<?= htmlspecialchars($base_url) ?>assets/vendor/bootstrap/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="<?= htmlspecialchars($base_url) ?>assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- SarawakMart Global CSS -->
    <link rel="stylesheet"
          href="<?= htmlspecialchars($base_url) ?>assets/css/style.css">
>>>>>>> Stashed changes

    <!-- Module Specific CSS -->
    <?php if (!empty($module_css)): ?>
        <link rel="stylesheet"
<<<<<<< Updated upstream
            href="<?php echo $base_url; ?>assets/css/modules/<?php echo htmlspecialchars($module_css); ?>">

=======
              href="<?= htmlspecialchars($base_url) ?>assets/css/modules/<?= htmlspecialchars($module_css) ?>">
>>>>>>> Stashed changes
    <?php endif; ?>
</head>

<body class="d-flex flex-column min-vh-100">

    <!-- Top Announcement Bar -->
    <div class="site-announcement">
        <small>Local Products, Global Opportunities</small>
    </div>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg site-navbar">
        <div class="container">

            <!-- Website Brand -->
            <a class="navbar-brand d-flex align-items-center gap-2"
<<<<<<< Updated upstream
                href="<?php echo $base_url; ?>">

                <!-- SarawakMart Logo Icon -->
                <img
                    src="<?php echo $base_url; ?>assets/images/brand/logo-icon.png"
=======
               href="<?= htmlspecialchars($home_url) ?>">
                <img
                    src="<?= htmlspecialchars($base_url) ?>assets/images/brand/logo-icon.png"
>>>>>>> Stashed changes
                    alt=""
                    style="width: 48px; height: 48px; object-fit: contain;"
                >
                <img
<<<<<<< Updated upstream
                    src="<?php echo $base_url; ?>assets/images/brand/logo-withoutSlogan.png"
=======
                    src="<?= htmlspecialchars($base_url) ?>assets/images/brand/logo-withoutSlogan.png"
>>>>>>> Stashed changes
                    alt="SarawakMart"
                    style="width: 165px; height: auto; object-fit: contain;"
                >
            </a>

            <!-- Mobile Menu Button -->
            <button class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar"
                    aria-expanded="false"
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Content -->
            <div class="collapse navbar-collapse" id="mainNavbar">

                <!-- Primary Navigation Links -->
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
<<<<<<< Updated upstream
                        <a class="nav-link" href="<?php echo $base_url; ?>">
=======
                        <a class="nav-link" href="<?= htmlspecialchars($home_url) ?>">
>>>>>>> Stashed changes
                            Home
                        </a>
                    </li>
                    <li class="nav-item">
<<<<<<< Updated upstream
                        <a class="nav-link" href="<?php echo $base_url; ?>#featured-products">
                            Shop
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $base_url; ?>#categories">
=======
                        <a class="nav-link" href="<?= htmlspecialchars($categories_url) ?>">
>>>>>>> Stashed changes
                            Categories
                        </a>
                    </li>
                    <li class="nav-item">
<<<<<<< Updated upstream
                        <a class="nav-link" href="<?php echo $base_url; ?>#about">
=======
                        <a class="nav-link" href="<?= htmlspecialchars($shop_url) ?>">
                            Shop
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($about_url) ?>">
>>>>>>> Stashed changes
                            About Us
                        </a>
                    </li>
                </ul>

<<<<<<< Updated upstream
                <!-- Search Bar -->

                <form id="catalogSearchForm" class="d-flex me-lg-3 my-2 my-lg-0" role="search" action="<?php echo $base_url; ?>">

                    <input id="catalogSearch" class="form-control me-2" type="search" name="search" placeholder="Search products..." aria-label="Search products" autocomplete="off"
                        <?php echo empty($module_js) ? "disabled" : ""; ?>>

                    <button class="btn btn-outline-dark d-flex align-items-center justify-content-center"
                        type="submit"
                        aria-label="Search"
                        style="min-width: 42px;"
                        <?php echo empty($module_js) ? "disabled" : ""; ?>>
                        <i class="bi bi-search"></i>
                    </button>

                </form>
=======
                <?php if (!empty($enable_catalog_search)): ?>
                    <!-- Search Bar (Only shown on Catalog / Shop pages) -->
                    <form id="catalogSearchForm"
                          class="d-flex me-lg-3 my-2 my-lg-0"
                          role="search"
                          method="get"
                          action="<?= htmlspecialchars($shop_url) ?>">

                        <input
                            id="catalogSearch"
                            class="form-control me-2"
                            type="search"
                            name="search"
                            placeholder="Search products..."
                            aria-label="Search products"
                            autocomplete="off"
                            value="<?= htmlspecialchars($_GET["search"] ?? "") ?>"
                        >

                        <button
                            class="btn btn-outline-dark d-flex align-items-center justify-content-center"
                            type="submit"
                            aria-label="Search"
                            style="min-width: 42px;"
                        >
                            <i class="bi bi-search"></i>
                        </button>

                    </form>
                <?php endif; ?>
>>>>>>> Stashed changes

                <!-- User and Cart -->
                <div class="d-flex align-items-center gap-3">

                    <div class="dropdown">
<<<<<<< Updated upstream
                        <button class="btn btn-outline-dark dropdown-toggle text-nowrap" type="button"
                                id="accountMenu" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person" aria-hidden="true"></i>
                            Account
                        </button>
                        <ul class="dropdown-menu dropdown-menu-lg-end" aria-labelledby="accountMenu">
                            <?php if ($account_user === null): ?>
                                <li><a class="dropdown-item" href="<?= $base_url ?>modules/auth/login.php">Sign In</a></li>
                                <li><a class="dropdown-item" href="<?= $base_url ?>modules/auth/register.php">Register</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= $base_url ?>modules/auth/profile.php">Profile</a></li>
                                <?php if (($account_user['role'] ?? '') === 'admin'): ?>
                                    <li><a class="dropdown-item" href="<?= $base_url ?>modules/admin_dashboard/index.php">Admin Dashboard</a></li>
=======
                        <button
                            class="btn btn-outline-dark dropdown-toggle text-nowrap"
                            type="button"
                            id="accountMenu"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <i class="bi bi-person" aria-hidden="true"></i>
                            Account
                        </button>

                        <ul class="dropdown-menu dropdown-menu-lg-end"
                            aria-labelledby="accountMenu">
                            <?php if ($account_user === null): ?>
                                <li>
                                    <a class="dropdown-item"
                                       href="<?= htmlspecialchars($base_url) ?>modules/auth/login.php">
                                        Sign In
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item"
                                       href="<?= htmlspecialchars($base_url) ?>modules/auth/register.php">
                                        Register
                                    </a>
                                </li>
                            <?php else: ?>
                                <li>
                                    <a class="dropdown-item"
                                       href="<?= htmlspecialchars($base_url) ?>modules/auth/profile.php">
                                        Profile
                                    </a>
                                </li>

                                <?php if (($account_user['role'] ?? '') === 'admin'): ?>
                                    <li>
                                        <a class="dropdown-item"
                                           href="<?= htmlspecialchars($base_url) ?>modules/admin_dashboard/index.php">
                                            Admin Dashboard
                                        </a>
                                    </li>
>>>>>>> Stashed changes
                                <?php endif; ?>
                                <li>
<<<<<<< Updated upstream
                                    <form method="post" action="<?= $base_url ?>modules/auth/logout.php">
                                        <input type="hidden" name="csrf_token" value="<?= auth_csrf_token() ?>">
                                        <button class="dropdown-item" type="submit">Sign Out</button>
=======
                                    <form method="post"
                                          action="<?= htmlspecialchars($base_url) ?>modules/auth/logout.php">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(auth_csrf_token()) ?>"
                                        >
                                        <button class="dropdown-item" type="submit">
                                            Sign Out
                                        </button>
>>>>>>> Stashed changes
                                    </form>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- Shopping Cart Button -->
<<<<<<< Updated upstream
                    <a href="<?= $base_url ?>modules/cart/index.php"
                    class="btn btn-outline-dark text-nowrap"
                    id="navbarCartButton">

=======
                    <a href="<?= htmlspecialchars($base_url) ?>modules/cart/index.php"
                       class="btn btn-outline-dark text-nowrap"
                       id="navbarCartButton">
>>>>>>> Stashed changes
                        <i class="bi bi-cart3"></i>
                        Cart (<span id="navbarCartCount"><?= $cart_count ?></span>)
                    </a>

                </div>

            </div>

        </div>
<<<<<<< Updated upstream

    </nav>
=======
    </nav>
>>>>>>> Stashed changes
