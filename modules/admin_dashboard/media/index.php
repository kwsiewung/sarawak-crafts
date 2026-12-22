<?php

require_once __DIR__ . '/../../auth/auth.php';
$admin_user = auth_require_role('admin');
require_once __DIR__ . '/../includes/audit.php';
$actor = (int) $admin_user['user_id'];
require_once __DIR__ . '/../products/product_images.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_POST)
    && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    http_response_code(413);
    exit('The form exceeds the server upload limit. Choose a smaller image.');
}
// Separate file changes from normal browsing.
$is_post = auth_form_is_post();
$pdo = auth_db();
$base_url = auth_base_url();
$admin_section = 'Media';
$route = 'modules/admin_dashboard/media/index.php';
$url = $base_url . $route;
$escape = static fn($value): string => auth_escape((string) $value);
$product_id = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
$errors = [];
$delete_image = null;

if ($is_post) {
    $lock = null;
    $new_image = null;
    try {
        $action = auth_post_string('action');
        if ($action === 'upload') {
            if (!$product_id) {
                throw new DomainException('Choose a product for the image.');
            }
            $lock = lock_product_images();
            $new_image = store_product_image($_FILES['image'] ?? null);
            if ($new_image === null) {
                throw new DomainException('Choose an image to upload.');
            }
            $pdo->beginTransaction();
            $product = $pdo->prepare('SELECT image_path FROM products WHERE product_id = ? FOR UPDATE');
            $product->execute([$product_id]);
            $previous = $product->fetchColumn();
            if ($previous === false) {
                throw new DomainException('This product no longer exists. Choose another product.');
            }
            $pdo->prepare('UPDATE products SET image_path = ? WHERE product_id = ?')->execute([$new_image, $product_id]);
            admin_audit($pdo, $actor, 'IMAGE_CHANGE', 'products', $product_id, $previous, $new_image);
            $pdo->commit();
            $_SESSION['admin_media_notice'] = $previous === '' ? 'Product image uploaded.' : 'Product image replaced.';
        } elseif ($action === 'delete') {
            $lock = lock_product_images();
            $delete_image = resolve_product_image(auth_post_string('file'));
            if ($delete_image === null) {
                throw new DomainException('Product image not found.');
            }
            $reference = $pdo->prepare('SELECT 1 FROM products WHERE image_path = ? LIMIT 1');
            $reference->execute([$delete_image['relative']]);
            if ($reference->fetchColumn()) {
                throw new DomainException('This image is still assigned to a product and cannot be deleted.');
            }
            if (auth_post_string('confirm') !== 'yes') {
                throw new DomainException('Confirm permanent deletion before continuing.');
            }
            // Unassigned files have no product ID. Keep the relative path as the identifier.
            $pdo->beginTransaction();
            admin_audit($pdo, $actor, 'IMAGE_DELETE', 'media', 0, $delete_image['relative'], 'Deleted');
            $pending = $delete_image['path'] . '.pending-' . bin2hex(random_bytes(8));
            if (!@rename($delete_image['path'], $pending)) {
                throw new DomainException('The image could not be deleted. Check storage permissions and try again.');
            }
            try {
                $pdo->commit();
            } catch (PDOException $failure) {
                if (!@rename($pending, $delete_image['path'])) {
                    error_log('Failed to restore staged media file: ' . basename($pending));
                }
                throw $failure;
            }
            if (!@unlink($pending)) {
                error_log('Failed to remove staged media file: ' . basename($pending));
            }
            $_SESSION['admin_media_notice'] = 'Unused image deleted.';
        } else {
            http_response_code(400);
            exit('Unknown media action.');
        }
    } catch (DomainException | PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        discard_new_product_image($new_image);
        if ($error instanceof PDOException) {
            error_log('Admin media action failed: ' . $error->getCode());
        }
        $errors[] = $error instanceof DomainException ? $error->getMessage() : 'The media action could not be saved. Try again.';
    } finally {
        if ($lock !== null) {
            fclose($lock);
        }
    }
    if (!$errors) {
        auth_redirect($route);
    }
} elseif (isset($_GET['delete'])) {
    try {
        $delete_image = is_string($_GET['delete']) ? resolve_product_image($_GET['delete']) : null;
    } catch (DomainException $error) {
        $delete_image = null;
    }
    if ($delete_image === null) {
        http_response_code(404);
        exit('Product image not found.');
    }
}

$products = $pdo->query('SELECT product_id, product_name, image_path FROM products ORDER BY product_name, product_id')->fetchAll();
$references = [];
foreach ($products as $product) {
    $references[strtolower($product['image_path'])][] = $product;
}
$delete_referenced = $delete_image !== null && isset($references[strtolower($delete_image['relative'])]);
$unused_only = ($_GET['view'] ?? '') === 'unused';
$images = [];
if ($delete_image === null) {
    try {
        $root = product_image_directory();
        foreach (['', PRODUCT_IMAGE_RUNTIME] as $subfolder) {
            $directory = $subfolder === '' ? $root : $root . DIRECTORY_SEPARATOR . rtrim($subfolder, '/');
            if (!is_dir($directory) || is_link($directory) || realpath($directory) !== $directory) {
                continue;
            }
            foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $entry) {
                $relative = PRODUCT_IMAGE_PREFIX . $subfolder . $entry->getFilename();
                $assigned = $references[strtolower($relative)] ?? [];
                if ($unused_only && $assigned) {
                    continue;
                }
                $image = resolve_product_image($relative);
                if ($image !== null) {
                    $images[$relative] = $image + ['products' => $assigned];
                }
            }
        }
        ksort($images, SORT_NATURAL | SORT_FLAG_CASE);
    } catch (DomainException | UnexpectedValueException $error) {
        $errors[] = 'Product image storage could not be listed.';
    }
}

$notice = $_SESSION['admin_media_notice'] ?? null;
unset($_SESSION['admin_media_notice']);
$csrf = auth_escape(auth_csrf_token());
$page_title = $delete_image !== null ? 'Delete Product Image' : 'Product Media';
$total = count($images);
$per_page = 12;
$last_page = max(1, (int) ceil($total / $per_page));
$requested_page = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = min($requested_page ?: 1, $last_page);
$page_url = static fn(int $number): string => $escape($url . '?' . http_build_query([
    'view' => $unused_only ? 'unused' : 'all', 'page' => $number,
]));
require __DIR__ . '/../includes/layout_header.php';
?>
<h1 class="h2 mb-4"><?= $escape($page_title) ?></h1>
<?php if ($notice !== null): ?><p class="alert alert-success" role="status"><?= $escape($notice) ?></p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="alert alert-danger" role="alert"><?= $escape($error) ?></p><?php endforeach; ?>

<?php if ($delete_image !== null): ?>
    <form method="post" action="<?= $escape($url) ?>" class="site-card p-3 p-md-4 admin-category-form">
        <img class="admin-media-preview mb-3" src="<?= $escape($base_url . 'assets/' . $delete_image['relative']) ?>" alt="Product image to delete">
        <p class="text-break"><strong><?= $escape($delete_image['name']) ?></strong></p>
        <?php if ($delete_referenced): ?>
            <p>This image is still assigned to a product and cannot be deleted.</p>
        <?php else: ?>
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="file" value="<?= $escape($delete_image['relative']) ?>">
            <div class="form-check mb-3">
                <input class="form-check-input" id="confirm-image-delete" type="checkbox" name="confirm" value="yes" required>
                <label class="form-check-label" for="confirm-image-delete">I confirm permanent deletion.</label>
            </div>
            <button type="submit" class="btn btn-danger">Permanently Delete Image</button>
        <?php endif; ?>
        <a class="btn btn-outline-dark" href="<?= $escape($url) ?>">Back to Media</a>
    </form>
<?php else: ?>
    <section class="site-card p-3 p-md-4 mb-4">
        <h2 class="h5">Upload or Replace an Image</h2>
        <?php if (!$products): ?>
            <p class="mb-0">Add a product before uploading an image.</p>
        <?php else: ?>
            <form method="post" action="<?= $escape($url) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="upload">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" for="media-product">Product</label>
                        <select id="media-product" name="product_id" class="form-select" required>
                            <option value="">Choose a product</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['product_id'] ?>" <?= $product_id === (int) $product['product_id'] ? 'selected' : '' ?>>
                                    <?= $escape($product['product_name']) ?> (#<?= (int) $product['product_id'] ?>)
                                    <?= $product['image_path'] !== '' ? ' – replace image' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="media-image">Product image</label>
                        <input id="media-image" name="image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp"
                               aria-describedby="media-upload-limit" data-product-image-input required>
                    </div>
                    <div class="col-md-auto"><button type="submit" class="btn btn-brand">Save Image</button></div>
                </div>
                <p class="form-text mb-0" id="media-upload-limit">JPEG, PNG, or WebP. Maximum <?= number_format(product_image_upload_limit()) ?> bytes.</p>
                <figure class="mt-3 mb-0" data-product-image-preview hidden>
                    <img class="admin-media-preview" alt="Selected image">
                    <figcaption class="form-text">Preview of the selected image</figcaption>
                </figure>
            </form>
        <?php endif; ?>
    </section>
    <section aria-label="Product images">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h5 mb-0">Product Images (<?= $total ?>)</h2>
            <nav class="d-flex gap-2" aria-label="Image filters">
                <a class="btn btn-sm <?= $unused_only ? 'btn-outline-dark' : 'btn-brand' ?>"
                   href="<?= $escape($url) ?>" <?= $unused_only ? '' : 'aria-current="page"' ?>>All Images</a>
                <a class="btn btn-sm <?= $unused_only ? 'btn-brand' : 'btn-outline-dark' ?>"
                   href="<?= $escape($url) ?>?view=unused" <?= $unused_only ? 'aria-current="page"' : '' ?>>Unused Images</a>
            </nav>
        </div>
        <?php if (!$images): ?>
            <p class="site-card p-3 mb-0"><?= $unused_only ? 'No unused product images.' : 'No product images found.' ?></p>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
                <?php foreach (array_slice($images, ($page - 1) * $per_page, $per_page) as $image): ?>
                    <div class="col">
                        <article class="site-card h-100 p-3 d-flex flex-column" aria-label="<?= $escape($image['name']) ?>">
                            <img class="admin-media-thumb mb-2" src="<?= $escape($base_url . 'assets/' . $image['relative']) ?>" alt="" loading="lazy">
                            <h3 class="h6 text-break mb-2"><?= $escape($image['name']) ?></h3>
                            <?php if ($image['products']): ?>
                                <ul class="list-unstyled small mb-3">
                                    <?php foreach ($image['products'] as $product): ?>
                                        <li><a href="<?= $escape($base_url) ?>modules/admin_dashboard/products/index.php?mode=edit&amp;id=<?= (int) $product['product_id'] ?>">
                                            <?= $escape($product['product_name']) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="small text-secondary mb-3">Unused</p>
                            <?php endif; ?>
                            <div class="d-flex flex-wrap gap-2 mt-auto">
                                <a class="btn btn-sm btn-outline-dark" href="download.php?file=<?= rawurlencode($image['relative']) ?>">Download</a>
                                <?php if (!$image['products']): ?>
                                    <a class="btn btn-sm btn-outline-danger" href="<?= $escape($url) ?>?delete=<?= rawurlencode($image['relative']) ?>">Delete</a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($last_page > 1): ?>
                <nav class="mt-3 d-flex flex-wrap align-items-center gap-2" aria-label="Images pagination">
                    <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page - 1) ?>">Previous</a><?php endif; ?>
                    <span>Page <?= $page ?> of <?= $last_page ?></span>
                    <?php if ($page < $last_page): ?><a class="btn btn-sm btn-outline-dark" href="<?= $page_url($page + 1) ?>">Next</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <script src="<?= $escape($base_url) ?>assets/js/product-image-preview.js" defer></script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
