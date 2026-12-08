<?php if (!isset($values, $csrf, $escape)) { http_response_code(404); exit; } ?>
<h1 class="h2 mb-4"><?= $escape($page_title) ?></h1>
<form method="post" action="<?= $escape($products_url) ?>" enctype="multipart/form-data" class="site-card p-3 p-md-4 admin-product-form">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <?php if ($mode === 'edit'): ?>
        <input type="hidden" name="id" value="<?= (int) ($posted_id ?? $product_id) ?>">
        <input type="hidden" name="initial_stock" value="<?= $initial_stock === false ? '' : (int) $initial_stock ?>">
    <?php endif; ?>
    <div class="row g-3">
        <div class="col-md-7">
            <label class="form-label" for="product_name">Product name</label>
            <input class="form-control" id="product_name" name="product_name" value="<?= $escape($values['product_name']) ?>" required maxlength="100">
        </div>
        <div class="col-md-5">
            <label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id" required>
                <option value="">Choose a category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['category_id'] ?>" <?= (string) $values['category_id'] === (string) $category['category_id'] ? 'selected' : '' ?>>
                        <?= $escape($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4" maxlength="1000"><?= $escape($values['description']) ?></textarea>
        </div>
        <div class="col-sm-4">
            <label class="form-label" for="price">Price (RM)</label>
            <input class="form-control" id="price" name="price" type="number" min="0" max="99999999.99" step="0.01" value="<?= $escape($values['price']) ?>" required>
        </div>
        <div class="col-sm-4">
            <label class="form-label" for="stock_quantity">Stock quantity</label>
            <input class="form-control" id="stock_quantity" name="stock_quantity" type="number" min="0" max="<?= ADMIN_MAX_STOCK ?>" step="1" value="<?= $escape($values['stock_quantity']) ?>" required>
        </div>
        <div class="col-sm-4">
            <label class="form-label" for="is_available">Publication</label>
            <select class="form-select" id="is_available" name="is_available">
                <option value="0" <?= (string) $values['is_available'] === '0' ? 'selected' : '' ?>>Unpublished</option>
                <option value="1" <?= (string) $values['is_available'] === '1' ? 'selected' : '' ?>>Published</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="image"><?= $values['image_path'] !== '' ? 'Replace product image' : 'Product image' ?></label>
            <?php if ($values['image_path'] !== ''): ?>
                <img class="admin-product-thumb d-block mb-2" src="<?= $escape($base_url . 'assets/' . $values['image_path']) ?>" alt="Current product image">
            <?php endif; ?>
            <input class="form-control" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="product-image-help" data-product-image-input>
            <p class="form-text mb-0" id="product-image-help">Optional. JPEG, PNG, or WebP, up to <?= number_format(product_image_upload_limit()) ?> bytes.</p>
            <figure class="mt-3 mb-0" data-product-image-preview hidden>
                <img class="admin-media-preview" alt="Selected image">
                <figcaption class="form-text">Preview of the selected image</figcaption>
            </figure>
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-brand" type="submit">Save Product</button>
            <a class="btn btn-outline-dark" href="<?= $escape($products_url) ?>">Cancel</a>
        </div>
    </div>
</form>
<script src="<?= $escape($base_url) ?>assets/js/product-image-preview.js" defer></script>
