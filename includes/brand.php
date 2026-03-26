<?php
declare(strict_types=1);

require_once __DIR__ . '/format.php';

/** Root-relative URL to logo.png (works from any path, including nested admin routes like /admin/invoice/3). */
function hof_logo_src(): string
{
    $base = hof_site_web_root();
    if ($base === '') {
        return '/logo.png';
    }

    return $base . '/logo.png';
}

/** Shortcut / favicon URL (same asset as logo unless you add a dedicated favicon later). */
function hof_favicon_src(): string
{
    return hof_logo_src();
}
