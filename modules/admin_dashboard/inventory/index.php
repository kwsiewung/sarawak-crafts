<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/stock.php';

$is_post = auth_form_is_post();
$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = 'Inventory';
$route = 'modules/admin_dashboard/inventory/index.php';
$url = auth_escape($base_url . $route);
$product_id = filter_var(($is_post ? $_POST : $_GET)['id'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => ADMIN_MAX_STOCK],
]);
$operations = ['set' => 'Set total stock', 'add' => 'Add stock', 'reduce' => 'Reduce stock'];
$operation = $is_post ? auth_post_string('operation') : 'set';
$raw_quantity = $is_post ? auth_post_string('quantity') : '';
$errors = [];
$product = null;

if ($is_post || array_key_exists('id', $_GET)) {
    $query = $pdo->prepare('SELECT product_id, product_name, stock_quantity FROM products WHERE product_id = ?');
    $query->execute([$product_id ?: 0]);
    $product = $query->fetch();
    if (!$product) {
        http_response_code(404);
        exit('Product not found.');
    }
}

if ($is_post) {
    $quantity = filter_var($raw_quantity, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $operation === 'set' ? 0 : 1, 'max_range' => ADMIN_MAX_STOCK],
    ]);
    $expected_stock = filter_var($_POST['expected_stock'] ?? '', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => -2147483648, 'max_range' => ADMIN_MAX_STOCK],
    ]);
    if (!isset($operations[$operation])) {
        $errors[] = 'Choose a valid stock operation.';
    } elseif ($quantity === false) {
        $errors[] = $operation === 'set'
            ? 'Enter a non-negative whole number within the stock limit.'
            : 'Enter a positive whole number within the stock limit.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT stock_quantity FROM products WHERE product_id = ? FOR UPDATE');
            $lock->execute([$product_id]);
            $stock = $lock->fetchColumn();
            if ($stock === false) {
                $pdo->rollBack();
                http_response_code(404);
                exit('Product not found.');
            }
            $stock = (int) $stock;
            $product['stock_quantity'] = $stock;

            if ($operation === 'set' && $stock !== $expected_stock) {
                throw new DomainException('Stock changed since this form was opened. Review the current quantity and try again.');
            }
            if ($operation !== 'set' && $stock < 0) {
                throw new DomainException('Set a valid total stock quantity before adjusting this product.');
            }
            if ($operation === 'reduce' && $quantity > $stock) {
                throw new DomainException('Cannot reduce stock below zero.');
            }
            if ($operation === 'add' && $quantity > ADMIN_MAX_STOCK - $stock) {
                throw new DomainException('Adding this quantity would exceed the stock limit.');
            }
            $new_stock = match ($operation) {
                'set' => $quantity,
                'add' => $stock + $quantity,
                'reduce' => $stock - $quantity,
            };

            admin_update_stock($pdo, (int) $admin_user['user_id'], $product_id, $stock, $new_stock);
            $pdo->commit();
            $_SESSION['admin_inventory_notice'] = $stock === $new_stock ? 'Stock is unchanged.' : "Stock updated to $new_stock.";
            auth_redirect($route);
        } catch (DomainException | PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($error instanceof PDOException) {
                error_log('Admin stock update failed: ' . $error->getCode());
            }
            $errors[] = $error instanceof DomainException ? $error->getMessage() : 'Stock could not be saved. Try again.';
        }
    }
}

$page_title = $product ? 'Adjust Stock' : 'Inventory';
$notice = $_SESSION['admin_inventory_notice'] ?? null;
unset($_SESSION['admin_inventory_notice']);
require __DIR__ . '/../includes/layout_header.php';
?>
<h1 class="h2 mb-4"><?= auth_escape($page_title) ?></h1>
<?php if ($notice !== null): ?>
    <p class="alert alert-success" role="status"><?= auth_escape($notice) ?></p>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
    <p class="alert alert-danger" role="alert"><?= auth_escape($error) ?></p>
<?php endforeach; ?>

<?php if ($product): ?>
    <form method="post" action="<?= $url ?>" class="site-card p-3 p-md-4 admin-category-form">
        <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $product_id ?>">
        <input type="hidden" name="expected_stock" value="<?= (int) $product['stock_quantity'] ?>">
        <h2 class="h5 text-break"><?= auth_escape($product['product_name']) ?></h2>
        <p>Current stock <strong><?= (int) $product['stock_quantity'] ?></strong></p>
        <div class="mb-3">
            <label for="operation" class="form-label">Operation</label>
            <select id="operation" name="operation" class="form-select">
                <?php foreach ($operations as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $operation === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity</label>
            <input id="quantity" name="quantity" type="number" step="1" min="0" max="<?= ADMIN_MAX_STOCK ?>" required
                   class="form-control" value="<?= auth_escape($raw_quantity) ?>" aria-describedby="stock-help">
            <div id="stock-help" class="form-text">Set uses the final quantity. Add and reduce use the number of units to change.</div>
        </div>
        <button type="submit" class="btn btn-brand">Save Stock</button>
        <a href="<?= $url ?>" class="btn btn-outline-dark">Cancel</a>
    </form>
<?php else: ?>
    <?php
    $filters = [
        'all' => ['All stock', '1 = 1'],
        'low' => ['Low stock', 'p.stock_quantity BETWEEN 1 AND ' . ADMIN_LOW_STOCK_THRESHOLD],
        'out' => ['Out of stock', 'p.stock_quantity = 0'],
    ];
    $filter = $_GET['stock'] ?? 'all';
    if (!is_string($filter) || !isset($filters[$filter])) {
        $filter = 'all';
    }
    $where = $filters[$filter][1];
    $products = $pdo->query("SELECT p.product_id, p.product_name, p.stock_quantity, p.is_available, c.category_name
        FROM products p JOIN categories c ON c.category_id = p.category_id
        WHERE $where ORDER BY p.stock_quantity, p.product_name, p.product_id")->fetchAll();
    ?>
    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Stock filters">
        <?php foreach ($filters as $value => [$label]): ?>
            <a class="btn btn-sm <?= $filter === $value ? 'btn-brand' : 'btn-outline-dark' ?>" href="<?= $url ?>?stock=<?= $value ?>"
               <?= $filter === $value ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <section class="site-card" aria-label="Inventory results">
        <p class="px-3 pt-3 mb-2 text-secondary">Low stock means 1–<?= ADMIN_LOW_STOCK_THRESHOLD ?> units.</p>
        <?php if (!$products): ?>
            <p class="px-3 pb-3 mb-0">No products match this stock filter.</p>
        <?php else: ?>
            <p class="d-md-none small text-secondary px-3 mb-2">Scroll the table to see all columns and actions.</p>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Inventory table">
                <table class="table align-middle admin-categories-table mb-0">
                    <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Publication</th>
                        <th scope="col">Stock</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($products as $row): ?>
                        <?php $quantity = (int) $row['stock_quantity']; ?>
                        <tr>
                            <th scope="row" class="text-break">
                                <?= auth_escape($row['product_name']) ?>
                                <small class="d-block text-secondary">#<?= (int) $row['product_id'] ?></small>
                            </th>
                            <td><?= auth_escape($row['category_name']) ?></td>
                            <td><?= (int) $row['is_available'] === 1 ? 'Published' : 'Unpublished' ?></td>
                            <td><?= $quantity ?><small class="d-block text-nowrap"><?= admin_stock_status($quantity) ?></small></td>
                            <td><a class="btn btn-sm btn-outline-dark text-nowrap" href="<?= $url ?>?id=<?= (int) $row['product_id'] ?>">Adjust Stock</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
