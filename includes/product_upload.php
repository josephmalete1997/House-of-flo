<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

function hof_product_upload_rel_prefix(): string
{
    return 'assets/uploads/products';
}

function hof_product_upload_abs_dir(): string
{
    return HOF_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, hof_product_upload_rel_prefix());
}

function hof_product_ensure_upload_dir(): bool
{
    $dir = hof_product_upload_abs_dir();
    if (!is_dir($dir)) {
        return @mkdir($dir, 0755, true);
    }
    return true;
}

/** @return array{jpeg:string,png:string,webp:string,gif:string} */
function hof_product_upload_mime_map(): array
{
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
}

/** Returns error message, or null if OK / no file selected. */
function hof_product_validate_upload(array $file): ?string
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        return 'Upload failed.';
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return 'Invalid upload.';
    }
    $max = 5 * 1024 * 1024;
    if ((int) ($file['size'] ?? 0) > $max) {
        return 'Image must be 5 MB or smaller.';
    }
    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fi->file($tmp);
    $map = hof_product_upload_mime_map();
    if ($mime === false || !isset($map[$mime])) {
        return 'Use JPEG, PNG, WebP, or GIF.';
    }
    return null;
}

function hof_product_is_managed_upload(?string $relativePath): bool
{
    if ($relativePath === null || $relativePath === '') {
        return false;
    }
    $p = str_replace('\\', '/', $relativePath);
    $prefix = hof_product_upload_rel_prefix() . '/';
    return str_starts_with($p, $prefix);
}

/**
 * Local image paths we may delete from disk (product delete, replace, remove image).
 * Remote URLs and arbitrary paths (e.g. theme assets) are excluded.
 */
function hof_product_is_deletable_product_image(?string $relativePath): bool
{
    if ($relativePath === null || $relativePath === '') {
        return false;
    }
    $p = str_replace('\\', '/', trim($relativePath));
    if ($p === '' || preg_match('#^https?://#i', $p) || str_contains($p, '..')) {
        return false;
    }
    $p = ltrim($p, '/');
    return str_starts_with($p, 'assets/uploads/products/')
        || str_starts_with($p, 'assets/products/');
}

/**
 * Remove a product image file from disk when it lives under allowed asset folders.
 */
function hof_product_delete_uploaded_file(?string $relativePath): void
{
    if (!hof_product_is_deletable_product_image($relativePath)) {
        return;
    }
    $p = ltrim(str_replace('\\', '/', trim((string) $relativePath)), '/');
    $abs = HOF_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $p);
    $realRoot = realpath(HOF_ROOT);
    if ($realRoot === false) {
        return;
    }
    $realFile = realpath($abs);
    if ($realFile === false || !is_file($realFile)) {
        return;
    }
    $normFile = strtolower(str_replace('\\', '/', $realFile));
    $normRoot = strtolower(str_replace('\\', '/', $realRoot));
    if (!str_starts_with($normFile, $normRoot . '/') && $normFile !== $normRoot) {
        return;
    }
    @unlink($realFile);
}

/** Save validated upload; returns relative path or null on failure. */
function hof_product_save_uploaded_file(array $file, int $productId): ?string
{
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (hof_product_validate_upload($file) !== null) {
        return null;
    }
    if (!hof_product_ensure_upload_dir()) {
        return null;
    }
    $tmp = (string) $file['tmp_name'];
    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fi->file($tmp);
    $map = hof_product_upload_mime_map();
    if ($mime === false || !isset($map[$mime])) {
        return null;
    }
    $ext = $map[$mime];
    $name = $productId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $rel = hof_product_upload_rel_prefix() . '/' . $name;
    $dest = hof_product_upload_abs_dir() . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        return null;
    }
    return $rel;
}
