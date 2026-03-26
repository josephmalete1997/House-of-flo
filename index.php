<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/routes.php';

$target = hof_public_route_resolve();
if ($target === null || !is_file($target)) {
    http_response_code(404);
    require __DIR__ . '/pages/404.php';
    exit;
}

require $target;
