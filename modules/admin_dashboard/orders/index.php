<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/order_workflow.php';

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: no-store');

$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = $page_title = 'Orders';
$url = $base_url . 'modules/admin_dashboard/orders/index.php';
$escape = static fn($value): string => auth_escape((string) $value);
$filters = [];
$errors = [];
foreach (['search', 'status', 'from', 'to'] as $key) {
    $filters[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
$valid_date = static function (string $date): bool {
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
        && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
};
foreach (['from', 'to'] as $key) {
    if ($filters[$key] !== '' && !$valid_date($filters[$key])) {
        $errors[] = 'Enter valid start and end dates.';
        break;
    }
}
if (!$errors && $filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
    $errors[] = 'The start date must be on or before the end date.';
}
if ($filters['status'] !== '' && !in_array($filters['status'], ADMIN_ORDER_STATUSES, true)) {
    $errors[] = 'Choose a valid order status.';
}

$orders = [];
if (!$errors) {
    $conditions = [];
    $bindings = [];
    if ($filters['search'] !== '') {
        $conditions[] = '(o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
        $bindings = array_fill(0, 3, '%' . $filters['search'] . '%');
    }
    if ($filters['status'] !== '') {
        $conditions[] = 'o.order_status = ?';
        $bindings[] = $filters['status'];
    }
    if ($filters['from'] !== '') {
        $conditions[] = 'o.created_at >= ?';
        $bindings[] = $filters['from'] . ' 00:00:00';
    }
    if ($filters['to'] !== '') {
        $conditions[] = 'o.created_at <= ?';
        $bindings[] = $filters['to'] . ' 23:59:59';
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $count = $pdo->prepare('SELECT COUNT(*) FROM orders o JOIN users u ON u.user_id = o.user_id' . $where);
    $count->execute($bindings);
    $total = (int) $count->fetchColumn();
    $limit = 15;
    $last_page = max(1, (int) ceil($total / $limit));
    $requested_page = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $page = min($requested_page ?: 1, $last_page);
    $offset = ($page - 1) * $limit;
    $query = $pdo->prepare("SELECT o.order_id, o.order_number, o.created_at, o.total_amount, o.order_status,
        u.full_name, py.payment_status FROM orders o JOIN users u ON u.user_id = o.user_id
        LEFT JOIN payments py ON py.order_id = o.order_id $where
        ORDER BY o.created_at DESC, o.order_id DESC LIMIT $limit OFFSET $offset");
    $query->execute($bindings);
    $orders = $query->fetchAll();
    $page_url = static fn(int $number): string => $escape($url . '?' . http_build_query([...$filters, 'page' => $number]));
}

require __DIR__ . '/../includes/layout_header.php';
?>
<h1 class="h2 mb-4">Orders</h1>
<?php foreach ($errors as $error): ?><p class="alert alert-danger" role="alert"><?= $escape($error) ?></p><?php endforeach; ?>
<form method="get" action="<?= $escape($url) ?>" class="site-card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-6 col-xl">
            <label for="order-search" class="form-label">Order number, name or email</label>
            <input type="search" name="search" id="order-search" class="form-control" value="<?= $escape($filters['search']) ?>">
        </div>
        <div class="col-md-6 col-xl">
            <label for="order-status" class="form-label">Order status</label>
            <select id="order-status" name="status" class="form-select">
                <option value="">All statuses</option>
                <?php foreach (ADMIN_ORDER_STATUSES as $status): ?>
                    <option value="<?= $escape($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= $escape($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-xl">
            <label for="order-from" class="form-label">Start date</label>
            <input id="order-from" type="date" name="from" class="form-control" value="<?= $escape($filters['from']) ?>">
        </div>
        <div class="col-sm-6 col-xl">
            <label for="order-to" class="form-label">End date</label>
            <input id="order-to" type="date" name="to" class="form-control" value="<?= $escape($filters['to']) ?>">
        </div>
        <div class="col-xl-auto d-flex gap-2">
            <button class="btn btn-brand">Apply</button>
            <a class="btn btn-outline-dark" href="<?= $escape($url) ?>">Reset</a>
        </div>
    </div>
</form>
<?php if (!$errors && !$orders): ?>
    <p class="site-card p-4 mb-0">No orders match these filters.</p>
<?php elseif ($orders): ?>
    <section class="site-card" aria-label="Order results">
        <p class="p-3 mb-0">Showing <?= $offset + 1 ?>–<?= $offset + count($orders) ?> of <?= $total ?> orders</p>
        <p class="d-lg-none small text-secondary px-3 mb-2">Scroll the table to see all columns and actions.</p>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Orders table">
            <table class="table align-middle admin-products-table mb-0">
                <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Order date</th>
                    <th scope="col">Total</th><th scope="col">Order status</th><th scope="col">Payment status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <th scope="row"><?= $escape($order['order_number']) ?></th>
                        <td class="text-break"><?= $escape($order['full_name']) ?></td>
                        <td class="text-nowrap"><?= $escape($order['created_at']) ?></td>
                        <td class="text-nowrap">RM <?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td><?= $escape($order['order_status']) ?></td>
                        <td><?= $escape($order['payment_status'] ?? 'No payment record') ?></td>
                        <td><a class="btn btn-sm btn-outline-dark text-nowrap" href="detail.php?id=<?= (int) $order['order_id'] ?>">View Order</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($last_page > 1): ?>
            <nav class="p-3 d-flex flex-wrap align-items-center gap-2" aria-label="Orders pagination">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page - 1) ?>">Previous</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $last_page ?></span>
                <?php if ($page < $last_page): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page + 1) ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
