<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/includes/analytics.php';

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

$user = auth_current_user();
if ($user === null) {
    dashboard_json_error(401, 'Please sign in to access dashboard data.');
}
if ($user['role'] !== 'admin') {
    dashboard_json_error(403, 'Administrator access is required.');
}
if (array_diff(array_keys($_GET), ['start_date', 'end_date', 'order_status'])) {
    dashboard_json_error(400, 'Unsupported filter parameter.');
}

try {
    $filters = admin_analytics_filters($_GET);
    $pdo = auth_db();
    $orders = admin_order_totals($pdo, $filters);
    $inventory = admin_inventory_totals($pdo);
    $alerts = admin_stock_alerts($pdo);

    echo json_encode([
        'success' => true,
        'data' => [
            'total_sales' => (float) $orders['revenue'],
            'total_transactions' => (int) $orders['completed'],
            'total_orders' => (int) $orders['orders'],
            'pending_orders' => (int) $orders['pending'],
            'total_members' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn(),
            'total_products' => (int) $inventory['products'],
            'total_categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'low_stock_products' => (int) $inventory['low'],
            'out_of_stock_products' => (int) $inventory['out_of_stock'],
            'low_stock_alerts' => $alerts['low'],
            'out_of_stock_alerts' => $alerts['out_of_stock'],
            'recent_orders' => admin_analytics_orders($pdo, $filters, 5),
            'best_sellers' => admin_item_sales($pdo, $filters, false, 5),
            'sales_by_category' => array_map(static fn(array $row): array => [
                'category' => $row['name'], 'sales' => (float) $row['revenue'],
            ], admin_item_sales($pdo, $filters, true)),
            'sales_over_time' => array_map(static fn(array $row): array => [
                'date' => $row['period'], 'sales' => (float) $row['revenue'],
            ], admin_period_sales($pdo, $filters)),
            'order_status_distribution' => admin_order_distribution($pdo, $filters),
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (DomainException $exception) {
    dashboard_json_error(422, $exception->getMessage());
} catch (PDOException $exception) {
    error_log('Dashboard data request failed: ' . $exception->getCode());
    dashboard_json_error(500, 'Dashboard data could not be loaded.');
}
