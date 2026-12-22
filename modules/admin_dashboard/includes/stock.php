<?php

require_once __DIR__ . '/audit.php';

const ADMIN_LOW_STOCK_THRESHOLD = 5;
const ADMIN_MAX_STOCK = 2147483647;

// Separate empty stock from low stock of one to five units.
function admin_stock_status(int $quantity): string
{
    return match (true) {
        $quantity < 0 => 'Invalid stock',
        $quantity === 0 => 'Out of stock',
        $quantity <= ADMIN_LOW_STOCK_THRESHOLD => 'Low stock',
        default => 'In stock',
    };
}

// Call inside the transaction that holds the product row lock.
// Save the stock change and record who made it.
function admin_update_stock(PDO $pdo, int $admin_id, int $product_id, int $old, int $new): void
{
    if ($new === $old) {
        return;
    }

    $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE product_id = ?')
        ->execute([$new, $product_id]);
    admin_audit($pdo, $admin_id, 'STOCK_CHANGE', 'products', $product_id, (string) $old, (string) $new);
}
