<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/audit.php';
$actor = (int) $admin_user['user_id'];
$is_post = auth_form_is_post();
$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = 'Categories';
$route = 'modules/admin_dashboard/categories/index.php';
$url = auth_escape($base_url . $route);
$mode = $is_post ? ($_POST['action'] ?? '') : ($_GET['mode'] ?? '');
$mode = is_string($mode) ? $mode : '';
$id = filter_var(($is_post ? $_POST : $_GET)['id'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
$errors = [];
$category = ['category_name' => '', 'description' => '', 'product_count' => 0];

if (in_array($mode, ['edit', 'delete'], true)) {
    $query = $pdo->prepare('SELECT c.category_name, c.description,
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) AS product_count
        FROM categories c WHERE c.category_id = ?');
    $query->execute([$id ?: 0]);
    $category = $query->fetch();
    if (!$category) {
        http_response_code(404);
        exit('Category not found.');
    }
}

if ($is_post) {
    // Check the category before removing it.
    if ($mode === 'delete') {
        if ((int) $category['product_count'] > 0) {
            $errors[] = 'This category still has products. Move them to another category before deleting it.';
        } elseif (($_POST['confirm'] ?? '') !== 'yes') {
            $errors[] = 'Confirm permanent deletion before continuing.';
        } else {
            try {
                $pdo->beginTransaction();
                $lock = $pdo->prepare('SELECT category_name FROM categories WHERE category_id = ? FOR UPDATE');
                $lock->execute([$id]);
                $oldName = $lock->fetchColumn();
                // The foreign key also covers products assigned after the count was read.
                $delete = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
                $delete->execute([$id]);
                $deleted = $delete->rowCount();
                if ($deleted) {
                    admin_audit($pdo, $actor, 'CATEGORY_DELETE', 'categories', $id, $oldName, 'Deleted');
                }
                $pdo->commit();
                $_SESSION['admin_category_notice'] = $deleted ? 'Category deleted.' : 'Category was already removed.';
                auth_redirect($route);
            } catch (PDOException $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ((int) ($error->errorInfo[1] ?? 0) === 1451) {
                    $errors[] = 'This category still has products. Move them to another category before deleting it.';
                } else {
                    error_log('Admin category delete failed: ' . $error->getCode());
                    $errors[] = 'Unable to delete the category. Please try again.';
                }
            }
        }
    } elseif ($mode === 'add' || $mode === 'edit') {
        $category['category_name'] = trim(auth_post_string('category_name'));
        $category['description'] = auth_post_string('description');
        if ($category['category_name'] === '' || mb_strlen($category['category_name'], 'UTF-8') > 100) {
            $errors[] = 'Enter a category name of 1 to 100 characters.';
        }
        if (strlen($category['description']) > 65535) {
            $errors[] = 'The description exceeds the database text limit.';
        }
        if (!$errors) {
            $fields = [$category['category_name'], $category['description'] === '' ? null : $category['description']];
            try {
                $pdo->beginTransaction();
                if ($mode === 'add') {
                    $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)')->execute($fields);
                    admin_audit($pdo, $actor, 'CATEGORY_CREATE', 'categories', (int) $pdo->lastInsertId(), null, $fields[0]);
                } else {
                    $lock = $pdo->prepare('SELECT category_name, description FROM categories WHERE category_id = ? FOR UPDATE');
                    $lock->execute([$id]);
                    $before = $lock->fetch();
                    if (!$before) {
                        $pdo->rollBack();
                        http_response_code(404);
                        exit('Category not found.');
                    }
                    $update = $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?');
                    $update->execute([...$fields, $id]);
                    admin_audit_fields($pdo, $actor, 'CATEGORY_UPDATE', 'categories', $id, $before,
                        ['category_name' => $fields[0], 'description' => $fields[1]]);
                }
                $pdo->commit();
                $_SESSION['admin_category_notice'] = $mode === 'add' ? 'Category added.' : 'Category updated.';
                auth_redirect($route);
            } catch (PDOException $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (auth_is_duplicate($error)) {
                    $errors[] = 'A category with this name already exists.';
                } else {
                    error_log('Admin category save failed: ' . $error->getCode());
                    $errors[] = 'Unable to save the category. Please try again.';
                }
            }
        }
    } else {
        http_response_code(400);
        exit('Unknown category action.');
    }
}

$page_title = ['add' => 'Add Category', 'edit' => 'Edit Category', 'delete' => 'Delete Category'][$mode] ?? 'Categories';
$csrf = auth_escape(auth_csrf_token());
$notice = $_SESSION['admin_category_notice'] ?? null;
unset($_SESSION['admin_category_notice']);
require __DIR__ . '/../includes/layout_header.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <h1 class="h2 mb-0"><?= auth_escape($page_title) ?></h1>
    <?php if ($page_title === 'Categories'): ?>
        <a class="btn btn-brand" href="<?= $url ?>?mode=add"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Category</a>
    <?php endif; ?>
</div>

<?php if ($notice !== null): ?>
    <p class="alert alert-success" role="status"><?= auth_escape($notice) ?></p>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= auth_escape($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($mode === 'add' || $mode === 'edit' || $mode === 'delete'): ?>
    <form method="post" action="<?= $url ?>" class="site-card p-3 p-md-4 admin-category-form">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="<?= auth_escape($mode) ?>">
        <?php if ($mode !== 'add'): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
        <?php if ($mode === 'delete'): ?>
            <p class="text-break"><strong><?= auth_escape($category['category_name']) ?></strong></p>
            <?php if ((int) $category['product_count'] > 0): ?>
                <?php if (!$errors): ?><p>This category still has products. Move them to another category before deleting it.</p><?php endif; ?>
            <?php else: ?>
                <p>Permanent deletion cannot be undone.</p>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="confirm" name="confirm" value="yes" required>
                    <label class="form-check-label" for="confirm">I confirm permanent deletion.</label>
                </div>
                <button type="submit" class="btn btn-danger">Permanently Delete</button>
            <?php endif; ?>
        <?php else: ?>
            <div class="mb-3">
                <label class="form-label" for="category_name">Category name</label>
                <input class="form-control" id="category_name" name="category_name" required maxlength="100"
                       value="<?= auth_escape($category['category_name']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="4"><?= auth_escape($category['description'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-brand">Save Category</button>
        <?php endif; ?>
        <a class="btn btn-outline-dark" href="<?= $url ?>">Cancel</a>
    </form>
<?php else: ?>
    <?php
    $categories = $pdo->query('SELECT c.category_id, c.category_name, c.description,
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) AS product_count
        FROM categories c ORDER BY c.category_name, c.category_id')->fetchAll();
    ?>
    <?php if (!$categories): ?>
        <p class="site-card p-4 mb-0">No categories yet. Add a category to organize your products.</p>
    <?php else: ?>
        <section class="site-card" aria-label="Category results">
            <p class="px-3 pt-3 mb-2 text-secondary">Product counts include published and unpublished products.</p>
            <p class="d-lg-none small text-secondary px-3 mb-2">Scroll the table to see all columns and actions.</p>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Categories table">
                <table class="table align-middle admin-categories-table mb-0">
                    <thead>
                        <tr><th scope="col">ID</th><th scope="col">Category</th><th scope="col">Description</th>
                            <th scope="col">Products</th><th scope="col">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $item): ?>
                        <?php $category_id = (int) $item['category_id']; ?>
                        <tr>
                            <td>#<?= $category_id ?></td>
                            <th scope="row" class="text-break"><?= auth_escape($item['category_name']) ?></th>
                            <td class="text-break"><?= auth_escape($item['description'] ?? '') ?></td>
                            <td><?= (int) $item['product_count'] ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-dark" href="<?= $url ?>?mode=edit&amp;id=<?= $category_id ?>">Edit</a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= $url ?>?mode=delete&amp;id=<?= $category_id ?>">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
