<?php
if (!isset($admin_user, $base_url, $page_title, $admin_section)) {
    http_response_code(404);
    exit;
}

$admin_base_url = auth_escape($base_url);
$admin_home_url = $admin_base_url . 'modules/admin_dashboard/index.php';
$admin_navigation = [
    'Overview' => [
        'Dashboard' => ['speedometer2', $admin_home_url],
    ],
    'Store Management' => [
        'Products' => ['box-seam', $admin_base_url . 'modules/admin_dashboard/products/index.php'],
        'Categories' => ['tags', $admin_base_url . 'modules/admin_dashboard/categories/index.php'],
        'Inventory' => ['boxes', $admin_base_url . 'modules/admin_dashboard/inventory/index.php'],
        'Media' => ['images', $admin_base_url . 'modules/admin_dashboard/media/index.php'],
    ],
    'Business Management' => [
        'Orders' => ['receipt', $admin_base_url . 'modules/admin_dashboard/orders/index.php'],
        'Members' => ['people', $admin_base_url . 'modules/admin_dashboard/members/index.php'],
        'Reports' => ['bar-chart', $admin_base_url . 'modules/admin_dashboard/reports/index.php'],
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= auth_escape($page_title) ?> | SarawakMart</title>
    <link rel="icon" href="<?= $admin_base_url ?>assets/images/brand/hornbill.png">
    <link rel="stylesheet" href="<?= $admin_base_url ?>assets/vendor/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $admin_base_url ?>assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= $admin_base_url ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $admin_base_url ?>assets/css/modules/admin.css">
    <link rel="stylesheet" href="<?= $admin_base_url ?>assets/css/modules/dashboard.css">
</head>
<body class="admin-portal">
    <a href="#admin-main" class="admin-skip-link visually-hidden-focusable">Skip to main content</a>
    <div class="admin-shell">
        <aside class="offcanvas-lg offcanvas-start admin-sidebar" id="adminNavigation" tabindex="-1"
               aria-labelledby="adminNavigationLabel">
            <div class="offcanvas-header admin-sidebar-heading">
                <h2 class="h6 mb-0" id="adminNavigationLabel">Admin navigation</h2>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="offcanvas"
                        data-bs-target="#adminNavigation" aria-label="Close navigation"></button>
            </div>
            <div class="offcanvas-body admin-sidebar-body">
                <a href="<?= $admin_home_url ?>" class="admin-brand">
                    <img src="<?= $admin_base_url ?>assets/images/brand/logo-withoutSlogan.png" alt="SarawakMart" width="145">
                </a>
                <p class="admin-slogan">Local Products, Global Opportunities</p>
                <nav aria-label="Admin navigation">
                    <?php foreach ($admin_navigation as $admin_group => $admin_items): ?>
                        <p class="admin-nav-heading"><?= auth_escape($admin_group) ?></p>
                        <ul class="list-unstyled mb-4">
                            <?php foreach ($admin_items as $admin_label => [$admin_icon, $admin_nav_url]): ?>
                                <li>
                                    <?php if ($admin_nav_url !== null): ?>
                                        <a class="admin-nav-item" href="<?= $admin_nav_url ?>"
                                           <?= $admin_label === $admin_section ? 'aria-current="page"' : '' ?>>
                                            <i class="bi bi-<?= auth_escape($admin_icon) ?>" aria-hidden="true"></i>
                                            <?= auth_escape($admin_label) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="admin-nav-item admin-nav-pending">
                                            <i class="bi bi-<?= auth_escape($admin_icon) ?>" aria-hidden="true"></i>
                                            <?= auth_escape($admin_label) ?>
                                            <small>Coming soon</small>
                                        </span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </nav>
            </div>
        </aside>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <button class="btn btn-outline-dark d-lg-none" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#adminNavigation" aria-controls="adminNavigation" aria-label="Open navigation">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <span class="admin-portal-title">Admin Portal</span>
                <div class="admin-topbar-actions">
                    <a href="<?= $admin_base_url ?>" class="btn btn-outline-dark btn-sm text-nowrap">View Store</a>
                    <div class="dropdown">
                        <button class="btn btn-outline-dark btn-sm dropdown-toggle" type="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle" aria-hidden="true"></i> Account
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 py-2">
                                <strong class="d-block text-break"><?= auth_escape($admin_user['full_name']) ?></strong>
                                <span class="small text-secondary">Administrator</span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="<?= $admin_base_url ?>modules/auth/logout.php">
                                    <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
                                    <button class="dropdown-item" type="submit">Sign Out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>
            <main class="admin-content" id="admin-main" tabindex="-1">
                <nav aria-label="Breadcrumb">
                    <ol class="breadcrumb small mb-3">
                        <li class="breadcrumb-item">Admin Portal</li>
                        <li class="breadcrumb-item active" aria-current="page"><?= auth_escape($admin_section) ?></li>
                    </ol>
                </nav>
