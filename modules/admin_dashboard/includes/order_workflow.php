<?php

require_once __DIR__ . '/stock.php';

const ADMIN_ORDER_STATUSES = [
    'Pending Payment', 'Confirmed', 'Processing', 'Shipped', 'Completed', 'Cancelled', 'Failed',
];

function admin_next_order_status(string $current, ?string $payment): ?string
{
    return match ($current) {
        'Pending Payment' => $payment === 'Paid' ? 'Processing' : null,
        'Confirmed' => 'Processing',
        'Processing' => 'Shipped',
        'Shipped' => 'Completed',
        default => null,
    };
}

function admin_order_cancel_reason(array $order, ?string $payment): ?string
{
    if (!in_array($order['order_status'], ['Pending Payment', 'Confirmed', 'Processing'], true)) {
        return 'Only orders awaiting payment or fulfilment can be cancelled.';
    }
    if ($payment === 'Paid') {
        return 'Paid orders cannot be cancelled here because refunds are not supported.';
    }
    if (!in_array($order['inventory_state'] ?? null, ['not_deducted', 'deducted'], true)) {
        return 'Inventory history is unverified for this order. Cancellation requires a verified stock record.';
    }
    return null;
}

// The caller must hold the order row lock and commit the status with stock.
function admin_restore_order_stock(PDO $pdo, int $admin_id, int $order_id): void
{
    $items = $pdo->prepare('SELECT product_id, quantity FROM order_items
        WHERE order_id = ? ORDER BY product_id, order_item_id FOR UPDATE');
    $items->execute([$order_id]);
    $quantities = [];
    foreach ($items->fetchAll() as $item) {
        $id = (int) $item['product_id'];
        $quantity = (int) $item['quantity'];
        $previous = $quantities[$id] ?? 0;
        if ($quantity < 1 || $quantity > ADMIN_MAX_STOCK - $previous) {
            throw new DomainException('The order contains an invalid quantity. No stock was restored.');
        }
        $quantities[$id] = $previous + $quantity;
    }
    if (!$quantities) {
        throw new DomainException('This order has no items to restore.');
    }

    $product = $pdo->prepare('SELECT stock_quantity FROM products WHERE product_id = ? FOR UPDATE');
    foreach ($quantities as $id => $quantity) {
        $product->execute([$id]);
        $stock = $product->fetchColumn();
        if ($stock === false || (int) $stock < 0 || $quantity > ADMIN_MAX_STOCK - (int) $stock) {
            throw new DomainException('The stock adjustment would be invalid. No stock was restored.');
        }
        admin_update_stock($pdo, $admin_id, $id, (int) $stock, (int) $stock + $quantity);
    }
}
