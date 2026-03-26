<?php
declare(strict_types=1);

require_once __DIR__ . '/format.php';

/** Path after site base (no leading/trailing slashes), e.g. "shop", "contact/submit". */
function hof_public_uri_path(): string
{
    $raw = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $raw = is_string($raw) && $raw !== '' ? $raw : '/';
    $uri = hof_request_path_normalize($raw);

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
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

/**
 * Map logical path to PHP file under project root, or null for 404.
 */
function hof_public_route_resolve(?string $path = null): ?string
{
    $p = $path ?? hof_public_uri_path();
    $root = dirname(__DIR__);

    return match ($p) {
        '', 'home' => $root . '/pages/home.php',
        'shop' => $root . '/store.php',
        'cart' => $root . '/cart.php',
        'checkout' => $root . '/checkout.php',
        'contact' => $root . '/contact.php',
        'contact/submit' => $root . '/contact_submit.php',
        'track-order' => $root . '/track_order.php',
        'privacy' => $root . '/privacy.php',
        'pos' => $root . '/pos/index.php',
        default => null,
    };
}

/**
 * Root-relative URL for a named public route.
 *
 * @param array<string, scalar|null> $query
 */
function hof_url(string $name, array $query = []): string
{
    static $paths = [
        'home' => '',
        'shop' => 'shop',
        'cart' => 'cart',
        'checkout' => 'checkout',
        'contact' => 'contact',
        'contact_submit' => 'contact/submit',
        'track_order' => 'track-order',
        'privacy' => 'privacy',
        'install' => 'install',
        'pos' => 'pos',
    ];

    $seg = array_key_exists($name, $paths) ? $paths[$name] : $name;
    $base = hof_site_web_root();
    if ($seg === '') {
        $path = $base === '' ? '/' : $base . '/';
    } else {
        $path = ($base === '' ? '' : $base . '/') . $seg;
    }
    if ($path === '') {
        $path = '/';
    }
    if ($query !== []) {
        $path .= '?' . http_build_query($query);
    }

    return $path;
}
