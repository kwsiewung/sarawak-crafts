<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/product_images.php';

$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = 'Products';
$products_path = 'modules/admin_dashboard/products/index.php';
$products_url = $base_url . $products_path;
$read = static fn(array $source, string $key): string => is_string($source[$key] ?? null) ? trim($source[$key]) : '';
$id_value = static fn($value) => filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_POST)
    && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    http_response_code(413);
    exit('The form exceeds the server upload limit. Go back and select a smaller image.');
}
$is_post = auth_form_is_post();
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$category_ids = array_map('intval', array_column($categories, 'category_id'));
$mode = $read($_GET, 'mode');
$product_id = $id_value($read($_GET, 'id'));
$values = [];
$errors = [];
$notice = $_SESSION['admin_product_notice'] ?? null;
unset($_SESSION['admin_product_notice']);

$find_product = static function ($id) use ($pdo): array {
    $query = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
    if ($id) {
        $query->execute([$id]);
        if ($product = $query->fetch()) {
            return $product;
        }
    }
    http_response_code(404);
    exit('Product not found.');
};

if ($is_post) {
    $action = $read($_POST, 'action');
    $posted_id = $id_value($read($_POST, 'id'));

    if ($action === 'save') {
        $mode = $read($_POST, 'id') === '' ? 'add' : 'edit';
        $original = $mode === 'edit' ? $find_product($posted_id) : [];
        foreach (['product_name', 'category_id', 'description', 'price', 'stock_quantity', 'is_available'] as $key) {
            $values[$key] = $read($_POST, $key);
        }
        $values['image_path'] = $original['image_path'] ?? '';
        if ($values['product_name'] === '' || mb_strlen($values['product_name'], 'UTF-8') > 100) {
            $errors[] = 'Enter a product name of 1 to 100 characters.';
        }
        if (!in_array($id_value($values['category_id']), $category_ids, true)) {
            $errors[] = 'Choose an existing category.';
        }
        if (mb_strlen($values['description'], 'UTF-8') > 1000) {
            $errors[] = 'Enter a description of up to 1,000 characters.';
        }
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $values['price'])) {
            $errors[] = 'Enter a price from RM 0.00 to RM 99,999,999.99 with up to two decimal places.';
        }
        if (filter_var($values['stock_quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]) === false) {
            $errors[] = 'Enter a non-negative whole number for stock.';
        }
        if (!in_array($values['is_available'], ['0', '1'], true)) {
            $errors[] = 'Choose a valid publication status.';
        }

        if (!$errors) {
            $new_image = null;
            try {
                $new_image = store_product_image($_FILES['image'] ?? null);
                $fields = [
                    $values['category_id'], $values['product_name'], $values['description'],
                    $values['price'], $values['stock_quantity'], $values['is_available'],
                ];
                if ($mode === 'add') {
                    $pdo->prepare('INSERT INTO products (category_id, product_name, description, price, stock_quantity, is_available, image_path)
                        VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([...$fields, $new_image ?? '']);
                } else {
                    $pdo->beginTransaction();
                    $lock = $pdo->prepare('SELECT product_id FROM products WHERE product_id = ? FOR UPDATE');
                    $lock->execute([$posted_id]);
                    if (!$lock->fetchColumn()) {
                        throw new DomainException('This product was deleted before the changes were saved.');
                    }
                    $statement = $pdo->prepare('UPDATE products SET category_id = ?, product_name = ?, description = ?,
                        price = ?, stock_quantity = ?, is_available = ?, image_path = COALESCE(?, image_path)
                        WHERE product_id = ?');
                    $statement->execute([...$fields, $new_image, $posted_id]);
                    $pdo->commit();
                }
                $_SESSION['admin_product_notice'] = $mode === 'add' ? 'Product added.' : 'Product updated.';
                auth_redirect($products_path);
            } catch (DomainException | PDOException $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                discard_new_product_image($new_image);
                if ($error instanceof PDOException) {
                    error_log('Admin product save failed: ' . $error->getCode());
                }
                $errors[] = $error instanceof DomainException
                    ? $error->getMessage()
                    : 'The product could not be saved. Check the category and try again.';
            }
        }
    } elseif ($action === 'publication') {
        $selection = $_POST['ids'] ?? [$posted_id];
        $status = $read($_POST, 'status');
        $ids = is_array($selection) && count($selection) <= 12 ? array_unique(array_map($id_value, $selection)) : [];
        if (!$ids || in_array(false, $ids, true) || !in_array($status, ['0', '1'], true)) {
            $errors[] = 'Select at least one valid product and choose a publication action.';
        } else {
            sort($ids);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            try {
                $pdo->beginTransaction();
                $query = $pdo->prepare("SELECT product_id FROM products WHERE product_id IN ($placeholders) ORDER BY product_id FOR UPDATE");
                $query->execute($ids);
                if (count($query->fetchAll()) !== count($ids)) {
                    throw new DomainException('A selected product no longer exists. No products were changed.');
                }
                $pdo->prepare("UPDATE products SET is_available = ? WHERE product_id IN ($placeholders)")
                    ->execute([$status, ...$ids]);
                $pdo->commit();
                $_SESSION['admin_product_notice'] = sprintf('%d product(s) %s.', count($ids), $status === '1' ? 'published' : 'unpublished');
                auth_redirect($products_path);
            } catch (DomainException | PDOException $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $error instanceof DomainException ? $error->getMessage() : 'Publication could not be updated. Try again.';
            }
        }
        $mode = '';
    } elseif ($action === 'delete') {
        $mode = 'delete';
        $product = $find_product($posted_id);
        if ($read($_POST, 'confirm') !== 'yes') {
            $errors[] = 'Confirm permanent deletion before continuing.';
        } else {
            try {
                $delete = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
                $delete->execute([$posted_id]);
                if ($delete->rowCount() === 1) {
                    $_SESSION['admin_product_notice'] = 'Product deleted.';
                    auth_redirect($products_path);
                }
                $errors[] = 'This product was already deleted.';
            } catch (PDOException $error) {
                $errors[] = $error->getCode() === '23000'
                    ? 'This product is referenced by a cart or order. Unpublish it instead.'
                    : 'The product could not be deleted. Try again.';
            }
        }
    } else {
        http_response_code(400);
        exit('Unknown product action.');
    }
} elseif ($mode === 'edit') {
    $values = $find_product($product_id);
} elseif ($mode === 'delete') {
    $product = $find_product($product_id);
} elseif ($mode === 'add') {
    $values = ['product_name' => '', 'category_id' => '', 'description' => '', 'price' => '', 'stock_quantity' => '0',
        'is_available' => '0', 'image_path' => ''];
}

$page_title = ['add' => 'Add Product', 'edit' => 'Edit Product', 'delete' => 'Delete Product'][$mode] ?? 'Products';
$csrf = auth_escape(auth_csrf_token());
$escape = static fn($value): string => auth_escape((string) $value);
require __DIR__ . '/../includes/layout_header.php';

if ($errors) {
    echo '<div class="alert alert-danger" role="alert"><ul class="mb-0">';
    foreach ($errors as $error) {
        echo '<li>' . auth_escape($error) . '</li>';
    }
    echo '</ul></div>';
}
if ($notice !== null) {
    echo '<p class="alert alert-success" role="status">' . auth_escape($notice) . '</p>';
}

if ($mode === 'add' || $mode === 'edit') {
    require __DIR__ . '/form.php';
} elseif ($mode === 'delete') {
    require __DIR__ . '/delete.php';
} else {
    require __DIR__ . '/list.php';
}
require __DIR__ . '/../includes/layout_footer.php';
