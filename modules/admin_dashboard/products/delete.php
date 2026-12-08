<?php if (!isset($product, $csrf, $escape)) { http_response_code(404); exit; } ?>
<h1 class="h2 mb-4">Delete Product</h1>
<form method="post" action="<?= $escape($products_url) ?>" class="site-card p-3 p-md-4 admin-product-form">
    <p><strong><?= $escape($product['product_name']) ?></strong></p>
    <p>Permanent deletion cannot be undone. Unpublish the product if you only need to hide it from the store.</p>
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= (int) $product['product_id'] ?>">
    <div class="form-check mb-3">
        <input class="form-check-input" id="confirm" name="confirm" type="checkbox" value="yes" required>
        <label class="form-check-label" for="confirm">I confirm permanent deletion.</label>
    </div>
    <button class="btn btn-danger" type="submit">Permanently Delete</button>
    <a class="btn btn-outline-dark" href="<?= $escape($products_url) ?>">Cancel</a>
</form>
