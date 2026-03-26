<?php
declare(strict_types=1);

require_once __DIR__ . '/format.php';

/** Path under /admin/ (no leading/trailing slashes). */
function hof_admin_uri_path(): string
{
    $raw = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $raw = is_string($raw) && $raw !== '' ? $raw : '/';
    $uri = hof_request_path_normalize($raw);

    // Prefer REQUEST_URI: it includes any site subfolder; dirname(SCRIPT_NAME) alone can
    // disagree (e.g. URI /House-of-flo/admin/products but SCRIPT_NAME /admin/index.php),
    // yielding a bogus path like "House-of-flo/admin/products" and a 404 from index.php.
    if (preg_match('~/admin(?:/([^?#]*))?$~u', $uri, $m)) {
        return isset($m[1]) ? trim((string) $m[1], '/') : '';
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $baseRaw = dirname($script);
    if ($baseRaw === '.' || $baseRaw === '\\') {
        $baseRaw = '/';
    }
    $base = hof_request_path_normalize($baseRaw);

    if ($base !== '/' && str_starts_with($uri, $base)) {
        $suffix = substr($uri, strlen($base));
        $uri = ($suffix === '' || $suffix === false) ? '/' : $suffix;
    }

    return trim($uri, '/');
}

function hof_admin_web_root(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = dirname($script);

    return $dir === '/' || $dir === '\\' || $dir === '.' ? '' : rtrim($dir, '/');
}

/**
 * @param array<string, scalar|null> $params query params; use id for order / invoice_view
 */
function hof_admin_url(string $name, array $params = []): string
{
    $base = hof_admin_web_root();
    $prefix = $base === '' ? '' : $base . '/';

    $path = match ($name) {
        'dashboard' => '',
        'login' => 'login',
        'logout' => 'logout',
        'products' => 'products',
        'customers' => 'customers',
        'orders' => 'orders',
        'order' => 'order/' . (int) ($params['id'] ?? 0),
        'invoices' => 'invoices',
        'invoice_create' => 'invoice/create',
        'invoice_view' => 'invoice/' . (int) ($params['id'] ?? 0),
        'assets' => 'assets',
        'contact' => 'contact',
        'account' => 'account',
        default => $name,
    };

    $queryParams = $params;
    if ($name === 'order' || $name === 'invoice_view') {
        unset($queryParams['id']);
    }
    $url = $path === '' ? $prefix : $prefix . $path;
    if ($url === '') {
        $url = '/';
    }
    if ($queryParams !== []) {
        $url .= '?' . http_build_query($queryParams);
    }

    return $url;
}

function hof_admin_route_file(?string $path = null): ?string
{
    $p = $path ?? hof_admin_uri_path();
    $adminDir = dirname(__DIR__) . '/admin';

    if ($p === '' || $p === 'dashboard') {
        return $adminDir . '/dashboard.php';
    }

    $flat = ['login', 'logout', 'products', 'customers', 'orders', 'invoices', 'assets', 'contact', 'account'];
    if (in_array($p, $flat, true)) {
        return $adminDir . '/' . $p . '.php';
    }

    if (preg_match('#^order/(\d+)$#', $p, $m)) {
        $_GET['id'] = (int) $m[1];

        return $adminDir . '/order_view.php';
    }

    if ($p === 'invoice/create') {
        return $adminDir . '/invoice_create.php';
    }

    if (preg_match('#^invoice/(\d+)$#', $p, $m)) {
        $_GET['id'] = (int) $m[1];

        return $adminDir . '/invoice_view.php';
    }

    return null;
}
