<?php

const ADMIN_LOW_STOCK_THRESHOLD = 5;
const ADMIN_MAX_STOCK = 2147483647;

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
function admin_update_stock(PDO $pdo, int $admin_id, int $product_id, int $old, int $new): void
{
    if ($new === $old) {
        return;
    }

    $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE product_id = ?')
        ->execute([$new, $product_id]);
    $pdo->prepare("INSERT INTO audit_logs (admin_id, action_type, target_table, target_id, old_value, new_value)
        VALUES (?, 'STOCK_CHANGE', 'products', ?, ?, ?)")
        ->execute([$admin_id, $product_id, (string) $old, (string) $new]);
}
