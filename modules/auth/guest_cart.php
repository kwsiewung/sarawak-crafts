<?php

// The cart module stores guest items as [product_id => quantity].
function auth_merge_guest_cart(PDO $pdo, int $user_id, array $guest_cart): void
{
    $items = [];
    foreach ($guest_cart as $product_id => $quantity) {
        if (is_int($product_id) && $product_id > 0 && is_int($quantity) && $quantity > 0) {
            $items[$product_id] = $quantity;
        }
    }
    if (!$items) {
        return;
    }

    ksort($items, SORT_NUMERIC);
    $pdo->beginTransaction();
    try {
        $cart = $pdo->prepare(
            'INSERT INTO carts (user_id) VALUES (?) ON DUPLICATE KEY UPDATE cart_id = LAST_INSERT_ID(cart_id)'
        );
        $cart->execute([$user_id]);
        $cart_id = (int) $pdo->lastInsertId();

        $product = $pdo->prepare('SELECT stock_quantity, is_available FROM products WHERE product_id = ? FOR UPDATE');
        $cart_items = $pdo->prepare(
            'SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? ORDER BY cart_item_id FOR UPDATE'
        );
        $update = $pdo->prepare('UPDATE cart_items SET quantity = quantity + ? WHERE cart_item_id = ?');
        $insert = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');

        foreach ($items as $product_id => $quantity) {
            $product->execute([$product_id]);
            $stock = $product->fetch();
            if (!$stock || !(int) $stock['is_available'] || (int) $stock['stock_quantity'] <= 0) {
                continue;
            }
            $cart_items->execute([$cart_id, $product_id]);
            $existing = $cart_items->fetchAll();
            $remaining = (int) $stock['stock_quantity'] - array_sum(array_column($existing, 'quantity'));
            $to_add = min($remaining, $quantity);
            if ($to_add <= 0) {
                continue;
            }
            if ($existing) {
                $update->execute([$to_add, $existing[0]['cart_item_id']]);
            } else {
                $insert->execute([$cart_id, $product_id, $to_add]);
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
