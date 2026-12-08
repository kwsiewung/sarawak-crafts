<?php
if (!isset($products_url, $csrf, $escape)) { http_response_code(404); exit; }

$filters = [
    'search' => $read($_GET, 'search'),
    'category' => $read($_GET, 'category'),
    'status' => $read($_GET, 'status'),
    'sort' => $read($_GET, 'sort'),
];
$sort_options = [
    'newest' => ['Newest first', 'p.created_at DESC, p.product_id DESC'],
    'name' => ['Name A–Z', 'p.product_name ASC, p.product_id ASC'],
    'price_asc' => ['Price: low to high', 'p.price ASC, p.product_id ASC'],
    'price_desc' => ['Price: high to low', 'p.price DESC, p.product_id ASC'],
    'stock' => ['Lowest stock first', 'p.stock_quantity ASC, p.product_id ASC'],
];
$conditions = [];
$bindings = [];
if ($filters['search'] !== '') {
    $conditions[] = 'p.product_name LIKE ?';
    $bindings[] = '%' . $filters['search'] . '%';
}
if (in_array($id_value($filters['category']), $category_ids, true)) {
    $conditions[] = 'p.category_id = ?';
    $bindings[] = $filters['category'];
}
if (in_array($filters['status'], ['0', '1'], true)) {
    $conditions[] = 'p.is_available = ?';
    $bindings[] = $filters['status'];
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$sort = ($sort_options[$filters['sort']] ?? $sort_options['newest'])[1];
$count = $pdo->prepare('SELECT COUNT(*) FROM products p' . $where);
$count->execute($bindings);
$total = (int) $count->fetchColumn();
$per_page = 12;
$last_page = max(1, (int) ceil($total / $per_page));
$page = min($id_value($read($_GET, 'page')) ?: 1, $last_page);
$offset = ($page - 1) * $per_page;
$query = $pdo->prepare("SELECT p.*, c.category_name FROM products p JOIN categories c ON c.category_id = p.category_id
    $where ORDER BY $sort LIMIT $per_page OFFSET $offset");
$query->execute($bindings);
$products = $query->fetchAll();
$page_url = static fn(int $number): string => $escape($products_url . '?' . http_build_query([...$filters, 'page' => $number]));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <h1 class="h2 mb-0">Products</h1>
    <a class="btn btn-brand" href="<?= $escape($products_url) ?>?mode=add"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Product</a>
</div>
<form method="get" action="<?= $escape($products_url) ?>" class="site-card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md">
            <label for="search" class="form-label">Search products</label>
            <input id="search" name="search" class="form-control" type="search" value="<?= $escape($filters['search']) ?>">
        </div>
        <div class="col-sm-6 col-md">
            <label for="category" class="form-label">Category</label>
            <select id="category" name="category" class="form-select">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['category_id'] ?>" <?= $filters['category'] === (string) $category['category_id'] ? 'selected' : '' ?>>
                        <?= $escape($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-md">
            <label for="status" class="form-label">Publication</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="1" <?= $filters['status'] === '1' ? 'selected' : '' ?>>Published</option>
                <option value="0" <?= $filters['status'] === '0' ? 'selected' : '' ?>>Unpublished</option>
            </select>
        </div>
        <div class="col-sm-6 col-md">
            <label for="sort" class="form-label">Sort</label>
            <select id="sort" name="sort" class="form-select">
                <?php foreach ($sort_options as $key => [$label]): ?>
                    <option value="<?= $escape($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= $escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-xl-auto d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-brand">Apply</button>
            <a href="<?= $escape($products_url) ?>" class="btn btn-outline-dark">Reset</a>
        </div>
    </div>
</form>
<?php if (!$products): ?>
    <p class="site-card p-4 mb-0">No products match these filters.</p>
<?php else: ?>
    <section class="site-card" aria-label="Product results">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between p-3">
            <p class="mb-0">Showing <?= $offset + 1 ?>–<?= $offset + count($products) ?> of <?= $total ?> products</p>
            <form id="bulk-products" method="post" class="d-flex gap-2 flex-wrap">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="publication">
                <button class="btn btn-sm btn-outline-dark" name="status" value="1">Publish selected</button>
                <button class="btn btn-sm btn-outline-dark" name="status" value="0">Unpublish selected</button>
            </form>
        </div>
        <p class="d-xl-none small text-secondary px-3 mb-2">Scroll the table to see all columns and actions.</p>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Products table, scroll horizontally when needed">
            <table class="table align-middle admin-products-table mb-0">
                <thead>
                    <tr><th scope="col">Select</th><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Price</th>
                        <th scope="col">Stock</th><th scope="col">Publication</th><th scope="col">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <?php $id = (int) $product['product_id']; $published = (bool) $product['is_available']; $stock = (int) $product['stock_quantity']; ?>
                    <tr>
                        <td><input type="checkbox" class="form-check-input" name="ids[]" value="<?= $id ?>" form="bulk-products"
                                   aria-label="Select product <?= $id ?>: <?= $escape($product['product_name']) ?>"></td>
                        <th scope="row">
                            <div class="d-flex gap-2 align-items-center">
                                <?php if ($product['image_path'] !== ''): ?>
                                    <img class="admin-product-thumb" src="<?= $escape($base_url . 'assets/' . $product['image_path']) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="admin-product-thumb admin-product-placeholder" aria-hidden="true"><i class="bi bi-image"></i></span>
                                <?php endif; ?>
                                <div class="text-break"><?= $escape($product['product_name']) ?><small class="d-block text-secondary">#<?= $id ?></small></div>
                            </div>
                        </th>
                        <td><?= $escape($product['category_name']) ?></td>
                        <td class="text-nowrap">RM <?= number_format((float) $product['price'], 2) ?></td>
                        <td><?= $stock ?><small class="d-block text-nowrap"><?= $stock === 0 ? 'Out of stock' : ($stock <= 5 ? 'Low stock' : 'In stock') ?></small></td>
                        <td><span class="badge <?= $published ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $published ? 'Published' : 'Unpublished' ?></span></td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <a class="btn btn-sm btn-outline-dark" href="preview.php?id=<?= $id ?>">Preview</a>
                                <a class="btn btn-sm btn-outline-dark" href="<?= $escape($products_url) ?>?mode=edit&amp;id=<?= $id ?>">Edit</a>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="action" value="publication">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button class="btn btn-sm btn-outline-dark" name="status" value="<?= $published ? '0' : '1' ?>"><?= $published ? 'Unpublish' : 'Publish' ?></button>
                                </form>
                                <a class="btn btn-sm btn-outline-danger" href="<?= $escape($products_url) ?>?mode=delete&amp;id=<?= $id ?>">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($last_page > 1): ?>
            <nav class="p-3 d-flex flex-wrap align-items-center gap-2" aria-label="Products pagination">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page - 1) ?>">Previous</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $last_page ?></span>
                <?php if ($page < $last_page): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page + 1) ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
