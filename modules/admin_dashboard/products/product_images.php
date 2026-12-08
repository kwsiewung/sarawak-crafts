<?php

function store_product_image(?array $file): ?string
{
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024
        || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Choose an image within the server upload limit (up to 5 MB).');
    }

    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $image = @getimagesize($file['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!$image || !isset($extensions[$mime]) || $image['mime'] !== $mime) {
        throw new DomainException('Choose a valid JPEG, PNG, or WebP image.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $relative = 'uploads/products/' . $name;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../../../assets/' . $relative)) {
        throw new DomainException('The image could not be saved. Check the upload directory permissions.');
    }
    return $relative;
}

function discard_new_product_image(?string $relative): void
{
    if ($relative !== null && !unlink(__DIR__ . '/../../../assets/' . $relative)) {
        error_log('Unable to clean up a new product image after a failed save.');
    }
}
