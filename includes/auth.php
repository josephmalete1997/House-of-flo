<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/admin_routes.php';

function hof_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(HOF_SESSION_NAME);
        session_start();
    }
}

function hof_is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function hof_require_admin(): void
{
    if (!hof_is_admin()) {
        header('Location: ' . hof_admin_url('login'));
        exit;
    }
}
