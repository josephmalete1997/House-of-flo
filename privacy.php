<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/public_layout.php';

hof_cart_bootstrap();
$cartCount = hof_cart_count();

$siteSettings = [];
try {
    $pdo = hof_db();
    $siteSettings = hof_site_settings_load($pdo);
} catch (Throwable $e) {
    $siteSettings = [];
}

$metaDesc = 'Privacy and cookies — how House of Flo uses data on this website.';

hof_public_header('Privacy', 'home', $cartCount, $metaDesc);
?>
        <div class="hof-page-intro">
            <p class="hof-section-kicker">Transparency</p>
            <h1 class="hof-section-title">Privacy &amp; cookies</h1>
            <p class="hof-section-desc">This page summarises how we handle information when you use our site. Adjust your choice any time via <strong>Cookie settings</strong> in the footer.</p>
        </div>

        <section class="hof-section" style="max-width:640px;">
            <h2 class="hof-section-title" style="font-size:1.35rem;margin-bottom:12px;">Cookies</h2>
            <p class="hof-section-desc" style="margin-top:0;">We use essential cookies so features like the shopping cart and admin sign-in work. If you click <strong>Accept</strong> on the cookie notice, you agree we may also use cookies or similar technology to measure site use and improve the experience. If you click <strong>Reject</strong>, we only use what is strictly necessary for the site to function.</p>

            <h2 class="hof-section-title" style="font-size:1.35rem;margin:28px 0 12px;">Contact &amp; orders</h2>
            <p class="hof-section-desc" style="margin-top:0;">When you send a message or place an order, we use the details you provide to respond and fulfil your request. We do not sell your personal information.</p>

            <h2 class="hof-section-title" style="font-size:1.35rem;margin:28px 0 12px;">Your choices</h2>
            <p class="hof-section-desc" style="margin-top:0;">Use the <strong>Cookie settings</strong> link in the site footer to reopen the consent dialog and change your preference.</p>
        </section>
<?php
hof_public_footer($siteSettings);
