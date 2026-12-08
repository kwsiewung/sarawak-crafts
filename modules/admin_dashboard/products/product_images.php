<?php

const PRODUCT_IMAGE_PREFIX = 'uploads/products/';
const PRODUCT_IMAGE_RUNTIME = 'runtime/';
const PRODUCT_IMAGE_TYPES = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];

function product_image_upload_limit(): int
{
    $configured = filter_var(getenv('SARAWAK_PRODUCT_IMAGE_MAX_BYTES'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $limit = $configured ?: 5 * 1024 * 1024;
    foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
        if (preg_match('/^(\d+)\s*([KMG]?)$/i', trim((string) ini_get($setting)), $parts) && (int) $parts[1] > 0) {
            $power = ['' => 0, 'K' => 1, 'M' => 2, 'G' => 3][strtoupper($parts[2])];
            $limit = (int) min($limit, (float) $parts[1] * (1024 ** $power));
        }
    }
    return $limit;
}

function product_image_directory(): string
{
    $directory = realpath(__DIR__ . '/../../../assets/uploads/products');
    if ($directory === false || !is_dir($directory)) {
        throw new DomainException('The product image directory is unavailable.');
    }
    return $directory;
}

function product_image_runtime_directory(): string
{
    $directory = product_image_directory() . DIRECTORY_SEPARATOR . rtrim(PRODUCT_IMAGE_RUNTIME, '/');
    if (!is_dir($directory)) {
        @mkdir($directory, 0755);
    }
    if (is_link($directory) || realpath($directory) !== $directory || !is_dir($directory)) {
        throw new DomainException('The runtime image directory is unavailable.');
    }
    return $directory;
}

// Hold this lock from file creation through the product write or rollback.
function lock_product_images()
{
    $path = product_image_runtime_directory() . DIRECTORY_SEPARATOR . '.product-images.lock';
    $lock = is_link($path) ? false : @fopen($path, 'c+b');
    if (!$lock || !flock($lock, LOCK_EX)) {
        if ($lock) {
            fclose($lock);
        }
        throw new DomainException('Product image storage is unavailable. Please try again.');
    }
    return $lock;
}

function product_image_type(string $path): ?string
{
    $image = @getimagesize($path);
    if (!$image) {
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    return isset(PRODUCT_IMAGE_TYPES[$mime]) && $image['mime'] === $mime ? $mime : null;
}

function resolve_product_image(string $relative): ?array
{
    if (!preg_match('~^uploads/products/(runtime/)?([a-z0-9][a-z0-9._-]{0,199}\.(?:jpg|jpeg|png|webp))$~iD', $relative, $parts)
        || !str_starts_with($relative, PRODUCT_IMAGE_PREFIX)
        || ($parts[1] !== '' && $parts[1] !== PRODUCT_IMAGE_RUNTIME)) {
        return null;
    }

    $directory = product_image_directory();
    if ($parts[1] !== '') {
        $directory .= DIRECTORY_SEPARATOR . rtrim(PRODUCT_IMAGE_RUNTIME, '/');
        if (realpath($directory) !== $directory || is_link($directory)) {
            return null;
        }
    }
    $path = $directory . DIRECTORY_SEPARATOR . $parts[2];
    if (is_link($path) || !is_file($path) || !is_readable($path) || realpath($path) !== $path) {
        return null;
    }
    $mime = product_image_type($path);
    if ($mime === null || !in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), PRODUCT_IMAGE_TYPES[$mime], true)) {
        return null;
    }
    return ['path' => $path, 'relative' => $relative, 'name' => $parts[2], 'mime' => $mime];
}

function store_product_image(?array $file): ?string
{
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > product_image_upload_limit()
        || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Choose an image within the displayed server upload limit.');
    }

    $mime = product_image_type($file['tmp_name']);
    if ($mime === null) {
        throw new DomainException('Choose a valid JPEG, PNG, or WebP image.');
    }

    $directory = product_image_runtime_directory();
    do {
        $name = bin2hex(random_bytes(16)) . '.' . PRODUCT_IMAGE_TYPES[$mime][0];
        $path = $directory . DIRECTORY_SEPARATOR . $name;
    } while (file_exists($path) || is_link($path));
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new DomainException('The image could not be saved. Check the upload directory permissions.');
    }
    return PRODUCT_IMAGE_PREFIX . PRODUCT_IMAGE_RUNTIME . $name;
}

function discard_new_product_image(?string $relative): void
{
    if ($relative !== null && str_starts_with($relative, PRODUCT_IMAGE_PREFIX . PRODUCT_IMAGE_RUNTIME)) {
        try {
            $image = resolve_product_image($relative);
            if ($image !== null && !unlink($image['path'])) {
                error_log('Unable to clean up a new product image after a failed save.');
            }
        } catch (DomainException $error) {
            error_log('Product image storage was unavailable during cleanup.');
        }
    }
}
