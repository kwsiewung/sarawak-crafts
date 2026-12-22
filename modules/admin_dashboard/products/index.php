<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/audit.php';
$actor = (int) $admin_user['user_id'];
require_once __DIR__ . '/product_images.php';
require_once __DIR__ . '/../includes/stock.php';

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
        $initial_stock = filter_var($_POST['initial_stock'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => -2147483648, 'max_range' => ADMIN_MAX_STOCK],
        ]);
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
        $requested_stock = filter_var($values['stock_quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => ADMIN_MAX_STOCK]]);
        if ($requested_stock === false) {
            $errors[] = 'Enter a non-negative whole number for stock.';
        }
        if ($mode === 'edit' && $initial_stock === false) {
            $errors[] = 'Reopen the product editor to load the current stock before saving.';
        }
        if (!in_array($values['is_available'], ['0', '1'], true)) {
            $errors[] = 'Choose a valid publication status.';
        }

        if (!$errors) {
            $new_image = null;
            $image_lock = null;
            try {
                if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $image_lock = lock_product_images();
                }
                $new_image = store_product_image($_FILES['image'] ?? null);
                $fields = [
                    $values['category_id'], $values['product_name'], $values['description'],
                    $values['price'], $values['is_available'],
                ];
                $pdo->beginTransaction();
                if ($mode === 'add') {
                    // Create a product when the form has no existing product to update.
                    $pdo->prepare('INSERT INTO products (category_id, product_name, description, price, is_available, stock_quantity, image_path)
                        VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([...$fields, $requested_stock, $new_image ?? '']);
                    $createdId = (int) $pdo->lastInsertId();
                    admin_audit($pdo, $actor, 'PRODUCT_CREATE', 'products', $createdId, null, $fields[1]);
                    if ($new_image !== null) {
                        admin_audit($pdo, $actor, 'IMAGE_CHANGE', 'products', $createdId, null, $new_image);
                    }
                    $pdo->commit();
                } else {
                    // Lock the existing row before applying edits.
                    $lock = $pdo->prepare('SELECT * FROM products WHERE product_id = ? FOR UPDATE');
                    $lock->execute([$posted_id]);
                    $before = $lock->fetch();
                    if (!$before) {
                        throw new DomainException('This product was deleted before the changes were saved.');
                    }
                    $current_stock = (int) $before['stock_quantity'];
                    if ($requested_stock !== $initial_stock) {
                        if ($current_stock !== $initial_stock) {
                            throw new DomainException('Stock changed after you opened this product. Reopen the editor or adjust stock from Inventory.');
                        }
                        admin_update_stock($pdo, (int) $admin_user['user_id'], $posted_id, $current_stock, $requested_stock);
                    }
                    $statement = $pdo->prepare('UPDATE products SET category_id = ?, product_name = ?, description = ?,
                        price = ?, is_available = ?, image_path = COALESCE(?, image_path)
                        WHERE product_id = ?');
                    $statement->execute([...$fields, $new_image, $posted_id]);
                    // Compare the stored decimal values so 25 and 25.00 are the same price.
                    $lock->execute([$posted_id]);
                    $after = $lock->fetch();
                    if ($before['price'] !== $after['price']) {
                        admin_audit($pdo, $actor, 'PRICE_CHANGE', 'products', $posted_id, $before['price'], $after['price']);
                    }
                    admin_audit_fields($pdo, $actor, 'PRODUCT_UPDATE', 'products', $posted_id, $before,
                        array_intersect_key($after, array_flip(['product_name', 'category_id', 'description'])));
                    if ($before['is_available'] !== $after['is_available']) {
                        admin_audit($pdo, $actor, 'PUBLICATION_CHANGE', 'products', $posted_id,
                            (string) $before['is_available'], (string) $after['is_available']);
                    }
                    if ($new_image !== null) {
                        admin_audit($pdo, $actor, 'IMAGE_CHANGE', 'products', $posted_id, $before['image_path'], $new_image);
                    }
                    $pdo->commit();
                }
                $_SESSION['admin_product_notice'] = $mode === 'add' ? 'Product added.' : 'Product updated.';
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
            } finally {
                if ($image_lock !== null) {
                    fclose($image_lock);
                }
            }
            if (!$errors) {
                auth_redirect($products_path);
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
                $query = $pdo->prepare("SELECT product_id, is_available FROM products WHERE product_id IN ($placeholders) ORDER BY product_id FOR UPDATE");
                $query->execute($ids);
                $selected = $query->fetchAll();
                if (count($selected) !== count($ids)) {
                    throw new DomainException('A selected product no longer exists. No products were changed.');
                }
                $pdo->prepare("UPDATE products SET is_available = ? WHERE product_id IN ($placeholders)")
                    ->execute([$status, ...$ids]);
                foreach ($selected as $row) {
                    if ((string) $row['is_available'] !== $status) {
                        admin_audit($pdo, $actor, 'PUBLICATION_CHANGE', 'products', (int) $row['product_id'],
                            (string) $row['is_available'], $status);
                    }
                }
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
                $pdo->beginTransaction();
                $lock = $pdo->prepare('SELECT product_name FROM products WHERE product_id = ? FOR UPDATE');
                $lock->execute([$posted_id]);
                $oldName = $lock->fetchColumn();
                $delete = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
                $delete->execute([$posted_id]);
                $deleted = $delete->rowCount();
                if ($deleted) {
                    admin_audit($pdo, $actor, 'PRODUCT_DELETE', 'products', $posted_id, $oldName, 'Deleted');
                }
                $pdo->commit();
                if ($deleted) {
                    $_SESSION['admin_product_notice'] = 'Product deleted.';
                    auth_redirect($products_path);
                }
                $errors[] = 'This product was already deleted.';
            } catch (PDOException $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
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
    $initial_stock = (int) $values['stock_quantity'];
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
