<?php

require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/includes/analytics.php';

$admin_user = auth_require_role('admin');
$page_title = 'Admin Dashboard';
$admin_section = 'Dashboard';
$base_url = auth_base_url();
$admin_url = $base_url . 'modules/admin_dashboard/';
$metrics = [
    ['totalSales', 'Completed Revenue', 'cash-stack', 'reports/index.php?report=sales', 'sales'],
    ['totalTransactions', 'Completed Orders', 'check2-circle', 'orders/index.php?status=Completed', 'completed'],
    ['totalOrders', 'Total Orders', 'receipt', 'orders/index.php', 'orders'],
    ['pendingOrders', 'Pending Payment', 'hourglass-split', 'orders/index.php?status=Pending%20Payment', 'pending'],
    ['totalProducts', 'Total Products', 'box-seam', 'products/index.php', null],
    ['totalCategories', 'Total Categories', 'tags', 'categories/index.php', null],
    ['totalMembers', 'Total Members', 'people', 'members/index.php', null],
    ['lowStockProducts', 'Low Stock', 'exclamation-triangle', 'inventory/index.php?stock=low', null],
    ['outOfStockProducts', 'Out of Stock', 'box', 'inventory/index.php?stock=out', null],
];
$panels = [
    ['recent-orders', 'Recent Orders', ['Order', 'Date', 'Status', 'Total'], 'No orders match the selection.'],
    ['best-sellers', 'Best Selling Products', ['Product', 'Units', 'Item sales'], 'No completed-order items match the selection.'],
    ['low-stock', 'Low Stock Alerts', ['Product', 'Units'], 'No low-stock products.'],
    ['out-of-stock', 'Out of Stock Alerts', ['Product', 'Units'], 'No out-of-stock products.'],
];

require __DIR__ . '/includes/layout_header.php';
?>
<div class="dashboard-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h2 mb-0">Admin Dashboard</h1>
        <div class="d-flex gap-2 flex-wrap" aria-label="Quick actions">
            <a class="btn btn-brand" href="<?= auth_escape($admin_url) ?>products/index.php?mode=add">Add Product</a>
            <a class="btn btn-outline-dark" href="<?= auth_escape($admin_url) ?>orders/index.php">Manage Orders</a>
        </div>
    </div>

    <form id="dashboardFilters" class="dashboard-filter site-card p-3 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="startDate">Start date</label>
                <input class="form-control" type="date" id="startDate" name="start_date">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="endDate">End date</label>
                <input class="form-control" type="date" id="endDate" name="end_date">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="orderStatus">Order status</label>
                <select class="form-select" id="orderStatus" name="order_status">
                    <option value="">All</option>
                    <?php foreach (ADMIN_ORDER_STATUSES as $status): ?>
                        <option value="<?= auth_escape($status) ?>"><?= auth_escape($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-grow-1">Apply</button>
                <button type="button" id="resetFilters" class="btn btn-outline-dark">Reset</button>
            </div>
        </div>
        <p class="form-text mb-0 mt-2">Order metrics use the date the order was placed. Product, category, member and stock counts show current totals.</p>
    </form>

    <div id="dashboardError" class="alert alert-danger d-none" role="alert">
        <span id="dashboardErrorText">Unable to load dashboard data.</span>
        <button type="button" id="retryDashboard" class="btn btn-sm btn-outline-danger ms-2">Retry</button>
    </div>
    <div id="dashboardLoading" class="dashboard-loading mb-3" role="status">Loading dashboard data...</div>

    <section class="row row-cols-2 row-cols-md-3 g-3 mb-4" aria-label="Dashboard summary">
        <?php foreach ($metrics as [$key, $label, $icon, $path, $filter_link]): ?>
            <div class="col">
                <article class="summary-card site-card position-relative h-100">
                    <i class="bi bi-<?= auth_escape($icon) ?> summary-icon" aria-hidden="true"></i>
                    <p><a class="stretched-link" href="<?= auth_escape($admin_url . $path) ?>"
                        <?php if ($filter_link !== null): ?>data-dashboard-link="<?= $filter_link ?>"<?php endif; ?>><?= auth_escape($label) ?></a></p>
                    <strong id="<?= $key ?>">--</strong>
                </article>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="row g-3 mb-4" aria-label="Dashboard charts">
        <div class="col-xl-6">
            <article class="chart-card site-card p-3 h-100">
                <h2 class="h5">Daily Completed-Order Revenue</h2>
                <div class="chart-wrap">
                    <canvas id="timeChart" aria-label="Completed-order revenue by order date" role="img"></canvas>
                    <p id="timeEmpty" class="dashboard-empty d-none">No completed orders match the selection.</p>
                </div>
            </article>
        </div>
        <div class="col-xl-6">
            <article class="chart-card site-card p-3 h-100">
                <h2 class="h5">Item Sales by Current Category</h2>
                <div class="chart-wrap">
                    <canvas id="categoryChart" aria-label="Completed-order item sales grouped by current product category" role="img"></canvas>
                    <p id="categoryEmpty" class="dashboard-empty d-none">No category sales match the selection.</p>
                </div>
            </article>
        </div>
        <div class="col-12">
            <article class="chart-card site-card p-3">
                <h2 class="h5">Order Status Distribution</h2>
                <div class="chart-wrap chart-wrap-wide">
                    <canvas id="statusChart" aria-label="Order counts by status" role="img"></canvas>
                    <p id="statusEmpty" class="dashboard-empty d-none">No orders match the selection.</p>
                </div>
            </article>
        </div>
    </section>

    <div class="row g-3">
        <?php foreach ($panels as [$panel_id, $title, $headers, $empty]): ?>
            <section class="col-xl-6" aria-labelledby="<?= $panel_id ?>-heading">
                <div class="site-card h-100">
                    <h2 id="<?= $panel_id ?>-heading" class="h5 px-3 pt-3"><?= auth_escape($title) ?></h2>
                    <p id="<?= $panel_id ?>-empty" class="px-3 pb-3 mb-0 text-secondary" hidden><?= auth_escape($empty) ?></p>
                    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="<?= $panel_id ?>-heading" hidden>
                        <table class="table align-middle mb-0">
                            <thead><tr>
                                <?php foreach ($headers as $column): ?><th scope="col"><?= auth_escape($column) ?></th><?php endforeach; ?>
                            </tr></thead>
                            <tbody id="<?= $panel_id ?>"></tbody>
                        </table>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</div>

<script>
    window.dashboardDataEndpoint = <?= json_encode($admin_url . 'data.php', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= auth_escape($base_url) ?>assets/vendor/chart.js/dist/chart.umd.js" defer></script>
<script src="<?= auth_escape($base_url) ?>assets/js/dashboard.js" defer></script>
<?php require __DIR__ . '/includes/layout_footer.php'; ?>
