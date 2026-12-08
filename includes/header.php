<?php

require_once __DIR__ . "/../modules/auth/auth.php";

$website_name = "SarawakMart";
$base_url = rtrim(auth_base_url(), "/") . "/";
$page_title = $page_title ?? "Home";
$account_user = auth_current_user();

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
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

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

    <!-- Module Specific CSS -->
    <?php if (!empty($module_css)): ?>
        <link rel="stylesheet"
              href="<?= htmlspecialchars($base_url) ?>assets/css/modules/<?= htmlspecialchars($module_css) ?>">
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
               href="<?= htmlspecialchars($home_url) ?>">

                <!-- SarawakMart Logo Icon -->
                <img
                    src="<?= htmlspecialchars($base_url) ?>assets/images/brand/logo-icon.png"
                    alt=""
                    style="width: 48px; height: 48px; object-fit: contain;"
                >
                <img
                    src="<?= htmlspecialchars($base_url) ?>assets/images/brand/logo-withoutSlogan.png"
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
                        <a class="nav-link" href="<?= htmlspecialchars($home_url) ?>">
                            Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($categories_url) ?>">
                            Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($shop_url) ?>">
                            Shop
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($about_url) ?>">
                            About Us
                        </a>
                    </li>
                </ul>

                <?php if (!empty($enable_catalog_search)): ?>
                    <!-- Search Bar -->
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

                <!-- User and Cart -->
                <div class="d-flex align-items-center gap-3">

                    <!-- Account Dropdown -->
                    <div class="dropdown">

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
                                <?php endif; ?>

                                <li>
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
                                    </form>
                                </li>
                            <?php endif; ?>
                        </ul>

                    </div>

                    <!-- Shopping Cart Button -->
                    <a href="<?= htmlspecialchars($base_url) ?>modules/cart/index.php"
                       class="btn btn-outline-dark text-nowrap"
                       id="navbarCartButton">
                        <i class="bi bi-cart3"></i>
                        Cart (<span id="navbarCartCount"><?= $cart_count ?></span>)
                    </a>

                </div>

            </div>

        </div>
    </nav>
  