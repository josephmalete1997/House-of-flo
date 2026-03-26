<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/../includes/brand.php';
require_once dirname(__DIR__) . '/../includes/fontawesome.php';
require_once dirname(__DIR__) . '/../includes/routes.php';
require_once dirname(__DIR__) . '/../includes/admin_routes.php';

$pageTitle = $pageTitle ?? 'Admin';
$hofAdminShowSideNav = !($hofAdminHideNav ?? false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover, user-scalable=no">
<title><?= htmlspecialchars((string) $pageTitle) ?> — House of Flo</title>
<link rel="icon" href="<?= htmlspecialchars(hof_favicon_src()) ?>" type="image/png">
<link rel="shortcut icon" href="<?= htmlspecialchars(hof_favicon_src()) ?>" type="image/png">
<link rel="stylesheet" href="<?= htmlspecialchars(hof_site_web_root() . '/assets/css/theme.css') ?>">
<?php
if (!empty($hofAdminExtraStyles) && is_array($hofAdminExtraStyles)) {
    foreach ($hofAdminExtraStyles as $href) {
        if (is_string($href) && $href !== '') {
            echo '<link rel="stylesheet" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
    }
}
?>
<?php hof_fontawesome_link(); ?>
</head>
<body class="hof-admin<?= ($hofAdminHideNav ?? false) ? ' hof-admin-no-nav' : '' ?>">
<div class="hof-admin-wrap">
<?php if ($hofAdminShowSideNav): ?>
<input type="checkbox" id="hof-admin-nav-toggle" class="hof-admin-nav-toggle-input" hidden aria-hidden="true">
<label for="hof-admin-nav-toggle" class="hof-admin-sidebar-backdrop" aria-hidden="true"></label>
<?php endif; ?>
<div class="hof-admin-layout">
<aside class="hof-admin-sidebar" aria-label="Admin">
    <div class="hof-admin-sidebar-brand hof-admin-logo-row">
        <a href="<?= htmlspecialchars(hof_admin_url('dashboard')) ?>" class="hof-admin-logo-link hof-logo-with-mark">
            <img src="<?= htmlspecialchars(hof_logo_src()) ?>" alt="" class="hof-admin-logo-img" width="240" height="67" decoding="async">
            <span class="hof-logo-text hof-admin-logo-text">
                <span class="hof-logo-text-main">House of Flo</span>
                <span class="hof-logo-text-sub">Admin</span>
            </span>
        </a>
    </div>
<?php if ($hofAdminShowSideNav): ?>
    <nav class="hof-admin-nav" aria-label="Admin menu">
        <a href="<?= htmlspecialchars(hof_admin_url('dashboard')) ?>"><i class="fa-solid fa-gauge-high fa-fw" aria-hidden="true"></i>Dashboard</a>
        <a href="<?= htmlspecialchars(hof_admin_url('products')) ?>"><i class="fa-solid fa-box fa-fw" aria-hidden="true"></i>Products</a>
        <a href="<?= htmlspecialchars(hof_admin_url('customers')) ?>"><i class="fa-solid fa-users fa-fw" aria-hidden="true"></i>Customers</a>
        <a href="<?= htmlspecialchars(hof_url('pos')) ?>"><i class="fa-solid fa-cash-register fa-fw" aria-hidden="true"></i>POS</a>
        <a href="<?= htmlspecialchars(hof_admin_url('orders')) ?>"><i class="fa-solid fa-bag-shopping fa-fw" aria-hidden="true"></i>Sales</a>
        <a href="<?= htmlspecialchars(hof_admin_url('invoices')) ?>"><i class="fa-solid fa-file-invoice-dollar fa-fw" aria-hidden="true"></i>Invoices</a>
        <a href="<?= htmlspecialchars(hof_admin_url('assets')) ?>"><i class="fa-solid fa-warehouse fa-fw" aria-hidden="true"></i>Assets</a>
        <a href="<?= htmlspecialchars(hof_admin_url('contact')) ?>"><i class="fa-solid fa-address-book fa-fw" aria-hidden="true"></i>Contact</a>
        <span class="hof-admin-nav-spacer" aria-hidden="true"></span>
        <a href="<?= htmlspecialchars(hof_url('shop')) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square fa-fw" aria-hidden="true"></i>View store</a>
        <a href="<?= htmlspecialchars(hof_admin_url('account')) ?>"><i class="fa-solid fa-user-gear fa-fw" aria-hidden="true"></i>Account</a>
        <a href="<?= htmlspecialchars(hof_admin_url('logout')) ?>"><i class="fa-solid fa-right-from-bracket fa-fw" aria-hidden="true"></i>Log out</a>
    </nav>
<?php endif; ?>
</aside>
<div class="hof-admin-main">
<?php if ($hofAdminShowSideNav): ?>
<div class="hof-admin-mobile-bar">
    <label for="hof-admin-nav-toggle" class="hof-admin-menu-toggle">
        <i class="fa-solid fa-bars fa-fw" aria-hidden="true"></i>
        <span>Menu</span>
    </label>
</div>
<?php endif; ?>
<div class="hof-admin-panel">
