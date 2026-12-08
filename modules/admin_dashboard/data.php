<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/includes/stock.php';
require_once __DIR__ . '/includes/order_workflow.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function dashboard_json_error(int $status, string $message): never
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    dashboard_json_error(405, 'Method not allowed.');
}

auth_start_session();
$user = auth_current_user();
if ($user === null) {
    dashboard_json_error(401, 'Please sign in to access dashboard data.');
}
if (($user['role'] ?? '') !== 'admin') {
    dashboard_json_error(403, 'Administrator access is required.');
}

$allowedParameters = ['start_date', 'end_date', 'order_status'];
if (array_diff(array_keys($_GET), $allowedParameters)) {
    dashboard_json_error(400, 'Unsupported filter parameter.');
}

$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';
$orderStatus = $_GET['order_status'] ?? '';
if (!is_string($startDate) || !is_string($endDate) || !is_string($orderStatus)) {
    dashboard_json_error(422, 'Invalid filter value.');
}

$isValidDate = static function (string $date): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
        return false;
    }

    return checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
};

if (($startDate !== '' && !$isValidDate($startDate)) || ($endDate !== '' && !$isValidDate($endDate))) {
    dashboard_json_error(422, 'Enter valid start and end dates.');
}
if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    dashboard_json_error(422, 'Start date cannot be after end date.');
}

$validStatuses = ADMIN_ORDER_STATUSES;
if ($orderStatus !== '' && !in_array($orderStatus, $validStatuses, true)) {
    dashboard_json_error(422, 'Invalid order status.');
}

try {
    $pdo = auth_db();

    $salesConditions = ["py.payment_status = 'Paid'", 'py.paid_at IS NOT NULL'];
    $salesParameters = [];
    if ($startDate !== '') {
        $salesConditions[] = 'py.paid_at >= :sales_start';
        $salesParameters['sales_start'] = $startDate . ' 00:00:00';
    }
    if ($endDate !== '') {
        $salesConditions[] = 'py.paid_at < :sales_end';
        $salesParameters['sales_end'] = date('Y-m-d', strtotime($endDate . ' +1 day')) . ' 00:00:00';
    }
    if ($orderStatus !== '') {
        $salesConditions[] = 'o.order_status = :sales_status';
        $salesParameters['sales_status'] = $orderStatus;
    }
    $salesWhere = implode(' AND ', $salesConditions);

    $salesStatement = $pdo->prepare("
        SELECT COALESCE(SUM(o.total_amount), 0)
        FROM payments py
        JOIN orders o ON o.order_id = py.order_id
        WHERE $salesWhere
    ");
    $salesStatement->execute($salesParameters);
    $totalSales = (float) $salesStatement->fetchColumn();

    $transactionsStatement = $pdo->prepare("
        SELECT COUNT(*)
        FROM payments py
        JOIN orders o ON o.order_id = py.order_id
        WHERE $salesWhere
    ");
    $transactionsStatement->execute($salesParameters);
    $totalTransactions = (int) $transactionsStatement->fetchColumn();

    $totalMembers = (int) $pdo->query("
        SELECT COUNT(*) FROM users WHERE role = 'member'
    ")->fetchColumn();

    $totalProducts = (int) $pdo->query("
        SELECT COUNT(*) FROM products WHERE is_available = 1
    ")->fetchColumn();

    $lowStockProducts = (int) $pdo->query("
        SELECT COUNT(*) FROM products
        WHERE is_available = 1 AND stock_quantity BETWEEN 1 AND " . ADMIN_LOW_STOCK_THRESHOLD . "
    ")->fetchColumn();

    $categoryStatement = $pdo->prepare("
        SELECT c.category_name, SUM(oi.line_total) AS sales
        FROM order_items oi
        JOIN orders o ON o.order_id = oi.order_id
        JOIN payments py ON py.order_id = o.order_id
        JOIN products p ON p.product_id = oi.product_id
        JOIN categories c ON c.category_id = p.category_id
        WHERE $salesWhere
        GROUP BY c.category_id, c.category_name
        ORDER BY sales DESC, c.category_name ASC
    ");
    $categoryStatement->execute($salesParameters);
    $salesByCategory = array_map(
        static fn(array $row): array => [
            'category' => (string) $row['category_name'],
            'sales' => (float) $row['sales'],
        ],
        $categoryStatement->fetchAll()
    );

    $timeStatement = $pdo->prepare("
        SELECT DATE(py.paid_at) AS sales_date, SUM(o.total_amount) AS sales
        FROM payments py
        JOIN orders o ON o.order_id = py.order_id
        WHERE $salesWhere
        GROUP BY DATE(py.paid_at)
        ORDER BY sales_date ASC
    ");
    $timeStatement->execute($salesParameters);
    $salesOverTime = array_map(
        static fn(array $row): array => [
            'date' => (string) $row['sales_date'],
            'sales' => (float) $row['sales'],
        ],
        $timeStatement->fetchAll()
    );

    $statusConditions = [];
    $statusParameters = [];
    if ($startDate !== '') {
        $statusConditions[] = 'o.created_at >= :status_start';
        $statusParameters['status_start'] = $startDate . ' 00:00:00';
    }
    if ($endDate !== '') {
        $statusConditions[] = 'o.created_at < :status_end';
        $statusParameters['status_end'] = date('Y-m-d', strtotime($endDate . ' +1 day')) . ' 00:00:00';
    }
    if ($orderStatus !== '') {
        $statusConditions[] = 'o.order_status = :status_filter';
        $statusParameters['status_filter'] = $orderStatus;
    }
    $statusWhere = $statusConditions ? 'WHERE ' . implode(' AND ', $statusConditions) : '';

    $statusStatement = $pdo->prepare("
        SELECT o.order_status, COUNT(*) AS order_count
        FROM orders o
        $statusWhere
        GROUP BY o.order_status
        ORDER BY FIELD(o.order_status,
            'Pending Payment', 'Confirmed', 'Processing', 'Shipped', 'Completed', 'Cancelled', 'Failed')
    ");
    $statusStatement->execute($statusParameters);
    $orderStatusDistribution = array_map(
        static fn(array $row): array => [
            'status' => (string) $row['order_status'],
            'count' => (int) $row['order_count'],
        ],
        $statusStatement->fetchAll()
    );

    echo json_encode([
        'success' => true,
        'data' => [
            'total_sales' => round($totalSales, 2),
            'total_transactions' => $totalTransactions,
            'total_members' => $totalMembers,
            'total_products' => $totalProducts,
            'low_stock_products' => $lowStockProducts,
            'sales_by_category' => $salesByCategory,
            'sales_over_time' => $salesOverTime,
            'order_status_distribution' => $orderStatusDistribution,
        ],
    ], JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    error_log('Dashboard data request failed: ' . $exception->getMessage());
    dashboard_json_error(500, 'Dashboard data could not be loaded.');
}
