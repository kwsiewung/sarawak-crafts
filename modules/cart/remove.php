<?php

require_once '../../config/db.php';
require_once __DIR__ . '/../auth/auth.php';

$user = auth_current_user();

if ($user === null)
{
    auth_redirect('modules/auth/login.php?next=checkout');
}

$cart_item_id = $_POST['cart_item_id'];

$stmt = $pdo->prepare("
    DELETE FROM cart_items
    WHERE cart_item_id = ?
");

$stmt->execute([$cart_item_id]);

header("Location: index.php");
exit();