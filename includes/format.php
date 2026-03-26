<?php
declare(strict_types=1);

/** Display ZAR from integer cents (e.g. 650000 → R 6 500). */
function hof_format_rand(int $cents): string
{
    if ($cents < 0) {
        $cents = 0;
    }
    $r = $cents / 100;
    return 'R ' . number_format($r, 0, '.', ' ');
}

/** Catalogue / list price (starting from). */
function hof_format_rand_from(int $cents): string
{
    return 'From ' . hof_format_rand($cents);
}

/** Parse "R6 500", "6500", "R17 500" → cents. */
function hof_parse_rand_to_cents(string $s): int
{
    $digits = preg_replace('/\D/', '', $s);
    if ($digits === '' || $digits === '0') {
        return 0;
    }
    return (int) $digits * 100;
}

function hof_slug(string $name): string
{
    $s = strtolower(trim($name));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim((string) $s, '-');
    return $s !== '' ? $s : 'item';
}

/** Encode each path segment for use in HTML src/href. */
function hof_public_path_url(string $relative): string
{
    $relative = str_replace('\\', '/', trim($relative));
    $parts = explode('/', $relative);
    $out = [];
    foreach ($parts as $p) {
        if ($p !== '') {
            $out[] = rawurlencode($p);
        }
    }
    return implode('/', $out);
}

/**
 * Normalize a URL path for prefix matching: unify slashes and decode %XX
 * (fixes subfolders with spaces when REQUEST_URI stays encoded and SCRIPT_NAME does not).
 */
function hof_request_path_normalize(string $path): string
{
    $path = str_replace('\\', '/', $path);
    if ($path === '' || $path === '/') {
        return '/';
    }
    $path = rawurldecode($path);

    return '/' . trim($path, '/');
}

/** e.g. https://example.com — for absolute links in emails (requires web request context). */
function hof_site_request_origin(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
    $proto = $https ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    return $proto . '://' . $host;
}

/**
 * URL path to the site document root (e.g. "/house of flo" or "" at server root).
 * Ensures asset URLs resolve correctly from both public pages and /admin/.
 */
function hof_site_web_root(): string
{
    static $done = false;
    static $root = '';
    if ($done) {
        return $root;
    }
    $done = true;
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = dirname($script);

    // Any script under /admin/... → site root is parent of /admin
    if (preg_match('#^(.+)/admin(?:/.*)?$#', $dir, $m)) {
        $prefix = rtrim($m[1], '/');
        $root = $prefix === '' ? '' : $prefix;
    } elseif (preg_match('#^(.+)/pos$#', $dir, $m)) {
        // Point of sale lives at /pos/ (sibling of /admin/), not inside admin
        $prefix = rtrim($m[1], '/');
        $root = $prefix === '' ? '' : $prefix;
    } elseif ($dir === '/pos') {
        $root = '';
    } elseif (preg_match('#^/admin(?:/.*)?$#', $dir)) {
        $root = '';
    } elseif ($dir === '/' || $dir === '\\' || $dir === '.') {
        $root = '';
    } else {
        $root = rtrim($dir, '/');
    }

    return $root;
}

/**
 * Root-relative URL for a product image, or null if missing (local path) or empty.
 * Remote http(s) URLs are returned unchanged (no filesystem check).
 */
function hof_product_image_src(string $relative): ?string
{
    $relative = str_replace('\\', '/', trim($relative));
    if ($relative === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $relative)) {
        return $relative;
    }
    require_once __DIR__ . '/../config.php';
    $full = HOF_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (!is_file($full)) {
        return null;
    }
    $enc = hof_public_path_url($relative);
    $base = hof_site_web_root();

    return ($base === '' ? '' : $base) . '/' . $enc;
}
