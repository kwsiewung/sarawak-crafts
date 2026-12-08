<?php

require_once __DIR__ . '/order_workflow.php';

function admin_analytics_filters(array $input): array
{
    $filters = [];
    foreach (['start_date', 'end_date', 'order_status'] as $field) {
        $value = $input[$field] ?? '';
        if (!is_string($value)) {
            throw new DomainException('Invalid filter value.');
        }
        $filters[$field] = $value;
    }
    foreach (['start_date', 'end_date'] as $field) {
        $date = $filters[$field];
        if ($date !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            || (int) $parts[1] < 1000 || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]))) {
            throw new DomainException('Enter valid start and end dates.');
        }
    }
    if ($filters['start_date'] !== '' && $filters['end_date'] !== '' && $filters['start_date'] > $filters['end_date']) {
        throw new DomainException('Start date cannot be after end date.');
    }
    if ($filters['order_status'] !== '' && !in_array($filters['order_status'], ADMIN_ORDER_STATUSES, true)) {
        throw new DomainException('Invalid order status.');
    }
    return $filters;
}

function admin_order_scope(array $filters, bool $completed = false): array
{
    $conditions = $completed ? ["o.order_status = 'Completed'"] : [];
    $values = [];
    if ($filters['start_date'] !== '') {
        $conditions[] = 'o.created_at >= ?';
        $values[] = $filters['start_date'] . ' 00:00:00';
    }
    if ($filters['end_date'] !== '') {
        $conditions[] = 'o.created_at <= ?';
        $values[] = $filters['end_date'] . ' 23:59:59';
    }
    if ($filters['order_status'] !== '') {
        $conditions[] = 'o.order_status = ?';
        $values[] = $filters['order_status'];
    }
    return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $values];
}

function admin_analytics_rows(PDO $pdo, string $sql, array $values = []): array
{
    $query = $pdo->prepare($sql);
    $query->execute($values);
    return $query->fetchAll();
}

function admin_order_totals(PDO $pdo, array $filters): array
{
    [$where, $values] = admin_order_scope($filters);
    return admin_analytics_rows($pdo, "SELECT COUNT(*) AS orders,
        COALESCE(SUM(o.total_amount), 0) AS order_value,
        COUNT(CASE WHEN o.order_status = 'Pending Payment' THEN 1 END) AS pending,
        COUNT(CASE WHEN o.order_status = 'Completed' THEN 1 END) AS completed,
        COALESCE(SUM(CASE WHEN o.order_status = 'Completed' THEN o.total_amount ELSE 0 END), 0) AS revenue
        FROM orders o $where", $values)[0];
}

function admin_period_sales(PDO $pdo, array $filters, bool $monthly = false): array
{
    [$where, $values] = admin_order_scope($filters, true);
    $period = $monthly ? "DATE_FORMAT(o.created_at, '%Y-%m')" : 'DATE(o.created_at)';
    return admin_analytics_rows($pdo, "SELECT $period AS period, COUNT(*) AS orders, SUM(o.total_amount) AS revenue
        FROM orders o $where GROUP BY $period ORDER BY period", $values);
}

function admin_item_sales(PDO $pdo, array $filters, bool $by_category = false, ?int $limit = null): array
{
    [$where, $values] = admin_order_scope($filters, true);
    $id = $by_category ? 'c.category_id' : 'p.product_id';
    $name = $by_category ? 'c.category_name' : 'p.product_name';
    $category_join = $by_category ? 'JOIN categories c ON c.category_id = p.category_id' : '';
    $order_by = $by_category ? 'revenue DESC, name, id' : 'units DESC, revenue DESC, name, id';
    $limit_sql = $limit === null ? '' : ' LIMIT ' . $limit;
    return admin_analytics_rows($pdo, "SELECT $id AS id, $name AS name,
        SUM(oi.quantity) AS units, SUM(oi.line_total) AS revenue
        FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
        JOIN products p ON p.product_id = oi.product_id $category_join $where
        GROUP BY $id, $name ORDER BY $order_by $limit_sql", $values);
}

function admin_order_distribution(PDO $pdo, array $filters): array
{
    [$where, $values] = admin_order_scope($filters);
    return admin_analytics_rows($pdo, "SELECT o.order_status AS status, COUNT(*) AS count, SUM(o.total_amount) AS value
        FROM orders o $where GROUP BY o.order_status ORDER BY o.order_status", $values);
}

function admin_analytics_orders(PDO $pdo, array $filters, ?int $limit = null): array
{
    [$where, $values] = admin_order_scope($filters);
    $limit_sql = $limit === null ? '' : ' LIMIT ' . $limit;
    return admin_analytics_rows($pdo, "SELECT o.order_id, o.order_number, o.order_status, o.created_at, o.total_amount
        FROM orders o $where ORDER BY o.created_at DESC, o.order_id DESC $limit_sql", $values);
}

function admin_inventory_totals(PDO $pdo): array
{
    return admin_analytics_rows($pdo, 'SELECT COUNT(*) AS products,
        COUNT(CASE WHEN stock_quantity BETWEEN 1 AND ' . ADMIN_LOW_STOCK_THRESHOLD . ' THEN 1 END) AS low,
        COUNT(CASE WHEN stock_quantity = 0 THEN 1 END) AS out_of_stock
        FROM products')[0];
}

function admin_stock_alerts(PDO $pdo): array
{
    $threshold = ADMIN_LOW_STOCK_THRESHOLD;
    $base = 'SELECT product_id, product_name, stock_quantity FROM products';
    return [
        'low' => admin_analytics_rows($pdo, "$base WHERE stock_quantity BETWEEN 1 AND $threshold
            ORDER BY stock_quantity, product_name, product_id LIMIT 5"),
        'out_of_stock' => admin_analytics_rows($pdo, "$base WHERE stock_quantity = 0 ORDER BY product_name, product_id LIMIT 5"),
    ];
}
