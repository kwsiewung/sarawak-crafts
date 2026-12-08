<?php

require_once __DIR__ . '/../../auth/auth.php';
auth_require_role('admin');
require_once __DIR__ . '/../products/product_images.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}
header('Cache-Control: no-store');

$relative = $_GET['file'] ?? '';
try {
    $image = is_string($relative) ? resolve_product_image($relative) : null;
} catch (DomainException $error) {
    $image = null;
}
$stream = $image ? @fopen($image['path'], 'rb') : false;
if (!$stream) {
    http_response_code(404);
    exit('Product image not found.');
}

header('Content-Type: ' . $image['mime']);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="' . $image['name'] . '"');
$stat = fstat($stream);
if ($stat !== false) {
    header('Content-Length: ' . $stat['size']);
}
fpassthru($stream);
fclose($stream);
