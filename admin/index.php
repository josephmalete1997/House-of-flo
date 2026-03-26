<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_routes.php';

$target = hof_admin_route_file();
if ($target === null || !is_file($target)) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

require $target;
