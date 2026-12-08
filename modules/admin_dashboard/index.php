<?php
require_once __DIR__ . '/../auth/auth.php';

$admin_user = auth_require_role('admin');

$page_title = 'Admin Dashboard';
$admin_section = 'Dashboard';
$base_url = auth_base_url();

require __DIR__ . '/includes/layout_header.php';
?>

<div class="dashboard-page">
    <div class="dashboard-heading mb-4">
        <h1 class="h2 mb-0">Admin Dashboard</h1>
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
                    <option value="Pending Payment">Pending Payment</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Processing">Processing</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                    <option value="Failed">Failed</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-grow-1">Apply</button>
                <button type="button" id="resetFilters" class="btn btn-outline-dark">Reset</button>
            </div>
        </div>
    </form>

    <div id="dashboardError" class="alert alert-danger d-none" role="alert">
        <span id="dashboardErrorText">Unable to load dashboard data.</span>
        <button type="button" id="retryDashboard" class="btn btn-sm btn-outline-danger ms-2">Retry</button>
    </div>
    <div id="dashboardLoading" class="dashboard-loading mb-3" role="status">Loading dashboard data...</div>

    <section class="row row-cols-2 row-cols-md-3 row-cols-xxl-5 g-3 mb-4" aria-label="Dashboard summary">
        <div class="col">
            <article class="summary-card site-card h-100">
                <i class="bi bi-cash-stack summary-icon" aria-hidden="true"></i>
                <p>Total Sales</p><strong id="totalSales">--</strong>
            </article>
        </div>
        <div class="col">
            <article class="summary-card site-card h-100">
                <i class="bi bi-receipt summary-icon" aria-hidden="true"></i>
                <p>Total Transactions</p><strong id="totalTransactions">--</strong>
            </article>
        </div>
        <div class="col">
            <article class="summary-card site-card h-100">
                <i class="bi bi-person-check summary-icon" aria-hidden="true"></i>
                <p>Registered Members</p><strong id="totalMembers">--</strong>
            </article>
        </div>
        <div class="col">
            <article class="summary-card site-card h-100">
                <i class="bi bi-box-seam summary-icon" aria-hidden="true"></i>
                <p>Available Products</p><strong id="totalProducts">--</strong>
            </article>
        </div>
        <div class="col">
            <article class="summary-card site-card h-100">
                <i class="bi bi-exclamation-triangle summary-icon" aria-hidden="true"></i>
                <p>Low-Stock Products (10 or fewer)</p><strong id="lowStockProducts">--</strong>
            </article>
        </div>
    </section>

    <section class="row g-4">
        <div class="col-xl-6">
            <article class="chart-card site-card p-3 h-100">
                <h2 class="h5">Sales by Category</h2>
                <div class="chart-wrap">
                    <canvas id="categoryChart" aria-label="Sales by category chart"></canvas>
                    <p id="categoryEmpty" class="dashboard-empty d-none">No category sales for this selection.</p>
                </div>
            </article>
        </div>
        <div class="col-xl-6">
            <article class="chart-card site-card p-3 h-100">
                <h2 class="h5">Sales Over Time</h2>
                <div class="chart-wrap">
                    <canvas id="timeChart" aria-label="Sales over time chart"></canvas>
                    <p id="timeEmpty" class="dashboard-empty d-none">No sales for this selection.</p>
                </div>
            </article>
        </div>
        <div class="col-12">
            <article class="chart-card site-card p-3">
                <h2 class="h5">Order Status Distribution</h2>
                <div class="chart-wrap chart-wrap-wide">
                    <canvas id="statusChart" aria-label="Order status distribution chart"></canvas>
                    <p id="statusEmpty" class="dashboard-empty d-none">No orders for this selection.</p>
                </div>
            </article>
        </div>
    </section>
</div>

<script>
    window.dashboardDataEndpoint = <?php
        echo json_encode(
            $base_url . 'modules/admin_dashboard/data.php',
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    ?>;
</script>

<script src="<?= auth_escape($base_url) ?>assets/vendor/chart.js/dist/chart.umd.js" defer></script>
<script src="<?= auth_escape($base_url) ?>assets/js/dashboard.js" defer></script>
<?php require __DIR__ . '/includes/layout_footer.php'; ?>
