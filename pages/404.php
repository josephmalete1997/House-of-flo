<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/site_settings.php';
require_once dirname(__DIR__) . '/includes/public_layout.php';

hof_cart_bootstrap();
$cartCount = hof_cart_count();

$siteSettings = [];
try {
    $pdo = hof_db();
    $siteSettings = hof_site_settings_load($pdo);
} catch (Throwable $e) {
    $siteSettings = [];
}

hof_public_header('Not found', 'home', $cartCount);
?>
        <section class="hof-section">
            <h1 class="hof-section-title">Page not found</h1>
            <p class="hof-section-desc">That URL does not exist. <a href="<?= htmlspecialchars(hof_url('home')) ?>">Return home</a> or <a href="<?= htmlspecialchars(hof_url('shop')) ?>">open the shop</a>.</p>
        </section>
<?php
hof_public_footer($siteSettings);
