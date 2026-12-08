<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/analytics.php';

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: no-store');

$base_url = auth_base_url();
$admin_section = 'Reports';
$url = $base_url . 'modules/admin_dashboard/reports/index.php';
$report_names = ['sales' => 'Sales', 'orders' => 'Orders', 'inventory' => 'Inventory'];
$report = $_GET['report'] ?? 'sales';
if (!is_string($report) || !isset($report_names[$report])) {
    http_response_code(404);
    exit('Report not found.');
}
$page_title = $report_names[$report] . ' Report';
$inventory_filters = [
    'all' => ['All stock', '1 = 1'],
    'low' => ['Low stock', 'p.stock_quantity BETWEEN 1 AND ' . ADMIN_LOW_STOCK_THRESHOLD],
    'out' => ['Out of stock', 'p.stock_quantity = 0'],
    'in' => ['In stock', 'p.stock_quantity > ' . ADMIN_LOW_STOCK_THRESHOLD],
    'invalid' => ['Invalid stock', 'p.stock_quantity < 0'],
];
$stock = $_GET['stock'] ?? 'all';
$escape = static fn($value): string => auth_escape((string) $value);
$money = static fn($value): string => 'RM ' . number_format((float) $value, 2);
$errors = [];
$sections = [];
$summary = [];
$export_rows = [];
$report_filters = ['start_date' => '', 'end_date' => '', 'order_status' => ''];

try {
    if ($report !== 'inventory') {
        $report_filters = admin_analytics_filters([
            'start_date' => $_GET['start_date'] ?? '',
            'end_date' => $_GET['end_date'] ?? '',
            'order_status' => $report === 'orders' ? ($_GET['order_status'] ?? '') : '',
        ]);
    } elseif (!is_string($stock) || !isset($inventory_filters[$stock])) {
        $stock = 'all';
        throw new DomainException('Choose a valid inventory status.');
    }

    $pdo = auth_db();
    if ($report === 'sales') {
        $totals = admin_order_totals($pdo, $report_filters);
        $daily = admin_period_sales($pdo, $report_filters);
        $monthly = admin_period_sales($pdo, $report_filters, true);
        $best = admin_item_sales($pdo, $report_filters);
        $categories = admin_item_sales($pdo, $report_filters, true);
        $units = array_sum(array_column($best, 'units'));
        $summary = [
            'Completed Revenue' => $money($totals['revenue']),
            'Completed Orders' => (int) $totals['completed'],
            'Items Sold' => $units,
        ];
        $export_headers = ['Section', 'Period or item', 'Completed orders', 'Units', 'Amount (RM)'];
        $export_rows[] = ['Summary', 'Completed orders', $totals['completed'], $units, $totals['revenue']];
        foreach (['Daily Sales' => $daily, 'Monthly Sales' => $monthly] as $title => $group) {
            $rows = [];
            foreach ($group as $row) {
                $rows[] = [$row['period'], $row['orders'], $money($row['revenue'])];
                $export_rows[] = [$title, $row['period'], $row['orders'], '', $row['revenue']];
            }
            $sections[] = [$title, ['Period', 'Completed orders', 'Revenue'], $rows];
        }
        foreach (['Best Selling Products' => $best, 'Sales by Current Category' => $categories] as $title => $group) {
            $rows = [];
            foreach ($group as $row) {
                $rows[] = [$row['name'], $row['units'], $money($row['revenue'])];
                $export_rows[] = [$title, $row['name'], '', $row['units'], $row['revenue']];
            }
            $sections[] = [$title, ['Name', 'Units sold', 'Item sales'], $rows];
        }
    } elseif ($report === 'orders') {
        $totals = admin_order_totals($pdo, $report_filters);
        $summary = [
            'Total Orders' => (int) $totals['orders'],
            'Order Value (All Selected Statuses)' => $money($totals['order_value']),
            'Completed Revenue' => $money($totals['revenue']),
        ];
        $export_headers = ['Section', 'Order number', 'Order date', 'Status', 'Orders', 'Amount (RM)'];
        $export_rows[] = ['Summary', '', '', 'All selected statuses', $totals['orders'], $totals['order_value']];
        $export_rows[] = ['Summary', '', '', 'Completed', $totals['completed'], $totals['revenue']];
        $by_status = [];
        foreach (admin_order_distribution($pdo, $report_filters) as $row) {
            $by_status[] = [$row['status'], $row['count'], $money($row['value'])];
            $export_rows[] = ['Status', '', '', $row['status'], $row['count'], $row['value']];
        }
        $orders = [];
        foreach (admin_analytics_orders($pdo, $report_filters) as $row) {
            $orders[] = [$row['order_number'], $row['created_at'], $row['order_status'], $money($row['total_amount'])];
            $export_rows[] = ['Order', $row['order_number'], $row['created_at'], $row['order_status'], 1, $row['total_amount']];
        }
        $sections = [
            ['Orders by Status', ['Status', 'Orders', 'Order value'], $by_status],
            ['Order Totals', ['Order', 'Date placed', 'Status', 'Total'], $orders],
        ];
    } else {
        $totals = admin_inventory_totals($pdo);
        $summary = [
            'Total Products' => (int) $totals['products'],
            'Low Stock' => (int) $totals['low'],
            'Out of Stock' => (int) $totals['out_of_stock'],
        ];
        $export_headers = ['Product ID', 'Product', 'Category', 'Publication', 'Stock', 'Inventory status'];
        $where = $inventory_filters[$stock][1];
        $products = admin_analytics_rows($pdo, "SELECT p.product_id, p.product_name, c.category_name, p.is_available, p.stock_quantity
            FROM products p JOIN categories c ON c.category_id = p.category_id
            WHERE $where ORDER BY p.stock_quantity, p.product_name, p.product_id");
        foreach ($products as $row) {
            $quantity = (int) $row['stock_quantity'];
            $export_rows[] = [$row['product_id'], $row['product_name'], $row['category_name'],
                (int) $row['is_available'] === 1 ? 'Published' : 'Unpublished', $quantity, admin_stock_status($quantity)];
        }
        $sections[] = ['Current Inventory', $export_headers, $export_rows];
    }
} catch (DomainException $error) {
    http_response_code(422);
    $errors[] = $error->getMessage();
} catch (PDOException $error) {
    http_response_code(500);
    error_log('Admin reports query failed: ' . $error->getCode());
    $errors[] = 'The report could not be loaded. Please try again.';
}

if (($_GET['export'] ?? '') === 'csv' && !$errors) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="sarawakmart-' . $report . '-report.csv"');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') {
        exit;
    }
    $stream = fopen('php://output', 'wb');
    fwrite($stream, "\xEF\xBB\xBF");
    fputcsv($stream, $export_headers, ',', '"', '');
    foreach ($export_rows as $row) {
        $safe = array_map(static function ($value) {
            if (is_string($value) && preg_match('/^(?:[\t\r\n]|[\s\x{FEFF}\p{Z}]*[=+@\-＝＋＠－])/u', $value)) {
                return "'" . $value;
            }
            return $value;
        }, $row);
        fputcsv($stream, $safe, ',', '"', '');
    }
    fclose($stream);
    exit;
}

$actual_filters = $report === 'inventory' ? ['stock' => $stock] : $report_filters;
$export_url = $url . '?' . http_build_query(['report' => $report, ...$actual_filters, 'export' => 'csv']);
$start = $report_filters['start_date'] === '' ? 'Earliest order' : $report_filters['start_date'];
$end = $report_filters['end_date'] === '' ? 'Latest order' : $report_filters['end_date'];
require __DIR__ . '/../includes/layout_header.php';
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <h1 class="h2 mb-0"><?= $escape($page_title) ?></h1>
    <?php if (!$errors): ?>
        <div class="d-flex gap-2 flex-wrap d-print-none">
            <a class="btn btn-brand" href="<?= $escape($export_url) ?>">Export CSV</a>
            <button class="btn btn-outline-dark" id="print-report" type="button">Print Report</button>
        </div>
    <?php endif; ?>
</div>
<nav class="d-flex flex-wrap gap-2 mb-3 d-print-none" aria-label="Report type">
    <?php foreach ($report_names as $key => $label): ?>
        <?php $link = $url . '?' . http_build_query(['report' => $key, ...($key === 'inventory' ? [] : [
            'start_date' => $report_filters['start_date'], 'end_date' => $report_filters['end_date'],
        ])]); ?>
        <a href="<?= $escape($link) ?>" class="btn btn-sm <?= $key === $report ? 'btn-brand' : 'btn-outline-dark' ?>"
           <?= $key === $report ? 'aria-current="page"' : '' ?>><?= $escape($label) ?></a>
    <?php endforeach; ?>
</nav>
<form method="get" action="<?= $escape($url) ?>" class="site-card p-3 mb-3 d-print-none">
    <input type="hidden" name="report" value="<?= $escape($report) ?>">
    <div class="row g-3 align-items-end">
        <?php if ($report === 'inventory'): ?>
            <div class="col-sm">
                <label class="form-label" for="report-stock">Inventory status</label>
                <select id="report-stock" name="stock" class="form-select">
                    <?php foreach ($inventory_filters as $value => [$label]): ?>
                        <option value="<?= $value ?>" <?= $stock === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php else: ?>
            <div class="col-sm">
                <label class="form-label" for="report-from">Start date</label>
                <input id="report-from" name="start_date" type="date" class="form-control"
                       value="<?= $escape(is_string($_GET['start_date'] ?? null) ? $_GET['start_date'] : '') ?>">
            </div>
            <div class="col-sm">
                <label class="form-label" for="report-to">End date</label>
                <input id="report-to" name="end_date" type="date" class="form-control"
                       value="<?= $escape(is_string($_GET['end_date'] ?? null) ? $_GET['end_date'] : '') ?>">
            </div>
            <?php if ($report === 'orders'): ?>
                <div class="col-md">
                    <label class="form-label" for="report-status">Order status</label>
                    <select id="report-status" name="order_status" class="form-select">
                        <option value="">All statuses</option>
                        <?php foreach (ADMIN_ORDER_STATUSES as $status): ?>
                            <option value="<?= $escape($status) ?>" <?= ($_GET['order_status'] ?? '') === $status ? 'selected' : '' ?>>
                                <?= $escape($status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <div class="col-sm-auto d-flex gap-2">
            <button type="submit" class="btn btn-brand">Apply</button>
            <a href="<?= $escape($url . '?report=' . $report) ?>" class="btn btn-outline-dark">Reset</a>
        </div>
    </div>
</form>
<?php foreach ($errors as $error): ?><p class="alert alert-danger" role="alert"><?= $escape($error) ?></p><?php endforeach; ?>

<?php if (!$errors): ?>
    <?php if ($report === 'inventory'): ?>
        <p class="text-secondary">Current inventory · <?= $escape($inventory_filters[$stock][0]) ?>. Summary counts include all products. Low stock means 1–<?= ADMIN_LOW_STOCK_THRESHOLD ?> units.</p>
    <?php else: ?>
        <p class="text-secondary mb-1">Order dates · <?= $escape($start) ?> to <?= $escape($end) ?>
            <?php if ($report_filters['order_status'] !== ''): ?> · <?= $escape($report_filters['order_status']) ?><?php endif; ?>
        </p>
        <?php if ($report === 'sales'): ?>
            <p class="text-secondary">Completed revenue includes shipping. Item sales exclude shipping and use stored order line totals. Categories reflect current product assignments.</p>
        <?php else: ?>
            <p class="text-secondary">Order value includes all selected statuses. Completed revenue only includes completed orders.</p>
        <?php endif; ?>
    <?php endif; ?>
    <dl class="row g-3 mb-4">
        <?php foreach ($summary as $label => $value): ?>
            <div class="col-sm-4"><div class="site-card p-3 h-100">
                <dt class="small text-secondary"><?= $escape($label) ?></dt>
                <dd class="h4 mb-0 mt-1 text-break"><?= $escape($value) ?></dd>
            </div></div>
        <?php endforeach; ?>
    </dl>
    <?php foreach ($sections as $index => [$title, $headers, $rows]): ?>
        <section class="site-card mb-3" aria-labelledby="report-table-<?= $index ?>">
            <h2 class="h5 p-3 mb-0" id="report-table-<?= $index ?>"><?= $escape($title) ?></h2>
            <?php if (!$rows): ?>
                <p class="px-3 pb-3 mb-0 text-secondary">No matching records.</p>
            <?php else: ?>
                <div class="table-responsive" tabindex="0" role="region" aria-labelledby="report-table-<?= $index ?>">
                    <table class="table align-middle mb-0">
                        <thead><tr><?php foreach ($headers as $column): ?><th scope="col"><?= $escape($column) ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <th scope="row" class="text-break"><?= $escape($row[0]) ?></th>
                                <?php foreach (array_slice($row, 1) as $value): ?><td class="text-break"><?= $escape($value) ?></td><?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    <script>document.getElementById('print-report').addEventListener('click', () => window.print());</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
