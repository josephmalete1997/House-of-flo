<?php
declare(strict_types=1);

require_once __DIR__ . '/brand.php';
require_once __DIR__ . '/fontawesome.php';
require_once __DIR__ . '/site_settings.php';
require_once __DIR__ . '/routes.php';
require_once __DIR__ . '/admin_routes.php';

/**
 * Shared public site chrome. Call after hof_cart_bootstrap() and loading $siteSettings if needed for footer.
 *
 * @param string $pageTitle Browser title suffix (e.g. "Shop")
 * @param string $navActive home|contact|shop|cart|checkout|track
 */
function hof_public_header(string $pageTitle, string $navActive, int $cartCount, ?string $metaDescription = null): void
{
    $titleEsc = htmlspecialchars($pageTitle . ' — House of Flo');
    $metaTag = $metaDescription !== null && $metaDescription !== ''
        ? '<meta name="description" content="' . htmlspecialchars($metaDescription) . '">' . "\n"
        : '';
    $nav = function (string $key, string $href, string $label, bool $cta = false, string $fa = '') use ($navActive): void {
        $cur = $navActive === $key ? ' aria-current="page"' : '';
        $cls = $cta ? ' class="hof-nav-cta"' : '';
        $icon = $fa !== ''
            ? '<i class="' . htmlspecialchars($fa, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true"></i>'
            : '';
        echo '<a href="' . htmlspecialchars($href) . '"' . $cls . $cur . '>' . $icon . htmlspecialchars($label) . '</a>';
    };
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover, user-scalable=no">
<title><?= $titleEsc ?></title>
<?= $metaTag ?>
<meta name="theme-color" content="#0a0a0a">
<script>
(function(){try{if(localStorage.getItem('hof_cookie_consent'))document.documentElement.classList.add('hof-cookie-dismissed');}catch(e){}})();
</script>
<link rel="stylesheet" href="<?= htmlspecialchars(hof_site_web_root() . '/assets/css/theme.css') ?>">
<?php hof_fontawesome_link(); ?>
<link rel="icon" href="<?= htmlspecialchars(hof_site_web_root() . '/logo.png') ?>" type="image/png">
</head>
<body class="hof-site">
<a class="hof-skip" href="#main">Skip to content</a>
<div class="hof-wrap">
    <header class="hof-header hof-header--dark" role="banner">
        <a class="hof-logo hof-logo-with-mark" href="<?= htmlspecialchars(hof_url('home')) ?>">
            <img src="<?= htmlspecialchars(hof_logo_src()) ?>" alt="" class="hof-logo-img" width="160" height="48" decoding="async">
            <span class="hof-logo-text">
                <span class="hof-logo-text-main">House of Flo</span>
                <span class="hof-logo-text-sub">Premium furniture</span>
            </span>
        </a>
        <div class="hof-header-trailing">
            <?php
            $cartLabel = $cartCount > 0
                ? 'Cart, ' . $cartCount . ' ' . ($cartCount === 1 ? 'item' : 'items')
                : 'Shopping cart';
            ?>
            <a class="hof-header-cart" href="<?= htmlspecialchars(hof_url('cart')) ?>"<?= $navActive === 'cart' ? ' aria-current="page"' : '' ?> aria-label="<?= htmlspecialchars($cartLabel) ?>">
                <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                <?php if ($cartCount > 0): ?><span class="hof-header-cart-badge" aria-hidden="true"><?= $cartCount ?></span><?php endif; ?>
            </a>
            <button type="button" class="hof-nav-toggle" aria-expanded="false" aria-controls="hof-nav-main" aria-label="Open menu">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
        </div>
        <nav id="hof-nav-main" class="hof-nav" aria-label="Primary">
            <?php $nav('home', hof_url('home'), 'Home', false, 'fa-solid fa-house fa-fw'); ?>
            <?php $nav('shop', hof_url('shop'), 'Shop', false, 'fa-solid fa-store fa-fw'); ?>
            <?php $nav('track', hof_url('track_order'), 'Track order', false, 'fa-solid fa-truck fa-fw'); ?>
            <div class="hof-nav-actions">
            <?php $nav('contact', hof_url('contact'), 'Contact', true, 'fa-solid fa-envelope fa-fw'); ?>
            <a class="hof-nav-cart" href="<?= htmlspecialchars(hof_url('cart')) ?>"<?= $navActive === 'cart' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-cart-shopping fa-fw" aria-hidden="true"></i>Cart<?= $cartCount > 0 ? ' (' . $cartCount . ')' : '' ?></a>
            </div>
        </nav>
    </header>
    <main id="main" class="hof-page-main">
    <?php
}

/**
 * @param array<string, string> $siteSettings from hof_site_settings_load
 */
function hof_public_footer(array $siteSettings): void
{
    $contactAddress = hof_site_setting($siteSettings, 'contact_address');
    $contactPhones = hof_site_setting($siteSettings, 'contact_phones');
    $contactEmail = hof_site_setting($siteSettings, 'contact_email');
    $facebookUrl = hof_site_setting($siteSettings, 'facebook_url');
    ?>
    </main>
    <footer class="hof-footer" role="contentinfo">
        <div class="hof-footer-grid">
            <div>
                <p class="hof-footer-brand">House of Flo</p>
                <p>Premium furniture for spaces that feel considered, calm, and enduring.</p>
            </div>
            <div class="hof-footer-col">
                <h3>Explore</h3>
                <a href="<?= htmlspecialchars(hof_url('shop')) ?>"><i class="fa-solid fa-store fa-fw hof-footer-ic" aria-hidden="true"></i>Shop</a>
                <a href="<?= htmlspecialchars(hof_url('home')) ?>#home-shop-title"><i class="fa-solid fa-couch fa-fw hof-footer-ic" aria-hidden="true"></i>Shop by room</a>
                <a href="<?= htmlspecialchars(hof_url('contact')) ?>"><i class="fa-solid fa-envelope fa-fw hof-footer-ic" aria-hidden="true"></i>Contact</a>
                <a href="<?= htmlspecialchars(hof_url('track_order')) ?>"><i class="fa-solid fa-truck fa-fw hof-footer-ic" aria-hidden="true"></i>Track order</a>
            </div>
            <div class="hof-footer-col">
                <h3>House of Flo</h3>
                <a href="<?= htmlspecialchars(hof_admin_url('login')) ?>"><i class="fa-solid fa-lock fa-fw hof-footer-ic" aria-hidden="true"></i>Admin</a>
            </div>
            <?php if ($contactAddress !== '' || $contactPhones !== '' || $contactEmail !== '' || $facebookUrl !== ''): ?>
            <div class="hof-footer-col">
                <h3>Visit</h3>
                <?php if ($contactAddress !== ''): ?>
                    <p class="hof-footer-contact"><i class="fa-solid fa-location-dot hof-footer-ic" aria-hidden="true"></i><span><?= nl2br(htmlspecialchars($contactAddress)) ?></span></p>
                <?php endif; ?>
                <?php if ($contactPhones !== ''): ?>
                    <p class="hof-footer-contact"><i class="fa-solid fa-phone hof-footer-ic" aria-hidden="true"></i><span><?= hof_phone_links_html($contactPhones) ?></span></p>
                <?php endif; ?>
                <?php if ($contactEmail !== ''): ?>
                    <p class="hof-footer-contact"><i class="fa-solid fa-envelope hof-footer-ic" aria-hidden="true"></i><span><a href="mailto:<?= htmlspecialchars($contactEmail) ?>"><?= htmlspecialchars($contactEmail) ?></a></span></p>
                <?php endif; ?>
                <?php if ($facebookUrl !== ''): ?>
                    <p class="hof-footer-contact"><i class="fa-brands fa-facebook-f hof-footer-ic" aria-hidden="true"></i><span><a href="<?= htmlspecialchars($facebookUrl) ?>" target="_blank" rel="noopener noreferrer">Facebook</a></span></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="hof-footer-bottom">
            <span>© <span id="hof-year"></span> House of Flo. All rights reserved.</span>
            <span class="hof-footer-bottom-links">
                <a href="<?= htmlspecialchars(hof_url('home')) ?>"><i class="fa-solid fa-house fa-fw hof-footer-ic" aria-hidden="true"></i>Home</a>
                <a href="<?= htmlspecialchars(hof_url('privacy')) ?>">Privacy</a>
                <button type="button" class="hof-footer-settings-btn" id="hof-cookie-settings">Cookie settings</button>
            </span>
        </div>
    </footer>
</div>
<div id="hof-consent" class="hof-consent" role="dialog" aria-modal="false" aria-labelledby="hof-consent-title" aria-describedby="hof-consent-desc">
    <div class="hof-consent-panel">
        <div class="hof-consent-copy">
            <h2 id="hof-consent-title" class="hof-consent-title">Cookies &amp; privacy</h2>
            <p id="hof-consent-desc" class="hof-consent-text">We use essential cookies so the shopping cart and checkout work. With your consent we may also use cookies to understand how the site is used. See our <a href="<?= htmlspecialchars(hof_url('privacy')) ?>">privacy page</a> for details.</p>
        </div>
        <div class="hof-consent-actions">
            <button type="button" class="hof-consent-btn hof-consent-btn--reject" id="hof-consent-reject"><i class="fa-solid fa-xmark" aria-hidden="true"></i>Reject</button>
            <button type="button" class="hof-consent-btn hof-consent-btn--accept" id="hof-consent-accept"><i class="fa-solid fa-check" aria-hidden="true"></i>Accept</button>
        </div>
    </div>
</div>
<script src="<?= htmlspecialchars(hof_site_web_root() . '/assets/js/main.js') ?>" defer></script>
</body>
</html>
    <?php
}
