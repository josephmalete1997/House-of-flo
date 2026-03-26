<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/format.php';
require_once dirname(__DIR__) . '/includes/product_categories.php';
require_once dirname(__DIR__) . '/includes/site_settings.php';
require_once dirname(__DIR__) . '/includes/public_layout.php';

hof_cart_bootstrap();
$cartCount = hof_cart_count();

$page = [
    'title' => 'House of Flo',
    'body' => 'Premium furniture. Showroom and workshop.',
];

$siteSettings = [];
$dbReady = true;
$homeProductsByRoom = [];
foreach (hof_product_category_slugs() as $rcSlug) {
    $homeProductsByRoom[$rcSlug] = [];
}
try {
    $pdo = hof_db();
    $stmt = $pdo->prepare('SELECT title, body FROM site_pages WHERE slug = ? LIMIT 1');
    $stmt->execute(['home']);
    $row = $stmt->fetch();
    if ($row) {
        $page['title'] = $row['title'];
        $page['body'] = $row['body'] ?? $page['body'];
    }
    $siteSettings = hof_site_settings_load($pdo);
    $allProducts = $pdo->query('SELECT * FROM products WHERE active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allProducts as $pr) {
        $rc = hof_normalize_room_category($pr['room_category'] ?? null);
        if (isset($homeProductsByRoom[$rc])) {
            $homeProductsByRoom[$rc][] = $pr;
        }
    }
} catch (Throwable $e) {
    $dbReady = false;
    $page['body'] = 'Database not ready. Configure MariaDB in config.php, start MySQL in XAMPP, then open install.php once in your browser.';
}
$homeShopCount = 0;
foreach ($homeProductsByRoom as $list) {
    $homeShopCount += count($list);
}

$metaDesc = 'House of Flo — premium furniture by room: bedroom, living, sitting room, and kitchen. Shop the catalogue or visit our showroom.';

hof_public_header('Home', 'home', $cartCount, $metaDesc);
?>
        <section class="hof-hero" aria-labelledby="hero-title">
            <div class="hof-hero-bg" role="presentation"></div>
            <div class="hof-hero-inner">
                <p class="hof-eyebrow">Showroom · Workshop · Custom made</p>
                <h1 id="hero-title"><?= htmlspecialchars($page['title']) ?></h1>
                <?php if ($dbReady): ?>
                    <p class="hof-hero-lead"><?= nl2br(htmlspecialchars($page['body'])) ?></p>
                <?php else: ?>
                    <p class="hof-hero-lead"><?= $page['body'] ?></p>
                <?php endif; ?>
                <div class="hof-hero-cta">
                    <a class="hof-btn-primary" href="<?= htmlspecialchars(hof_url('shop')) ?>"><i class="fa-solid fa-store" aria-hidden="true"></i>Shop furniture</a>
                    <a class="hof-btn-ghost" href="<?= htmlspecialchars(hof_url('contact')) ?>"><i class="fa-solid fa-comments" aria-hidden="true"></i>Request a consultation</a>
                </div>
            </div>
        </section>

        <div class="hof-trust hof-reveal" aria-label="Highlights">
            <div class="hof-trust-item">
                <div class="hof-trust-num">Proudly South African</div>
                <div class="hof-trust-label">Designed &amp; made here</div>
            </div>
            <div class="hof-trust-item">
                <div class="hof-trust-num">Custom</div>
                <div class="hof-trust-label">Custom made</div>
            </div>
            <div class="hof-trust-item">
                <div class="hof-trust-num">Premium</div>
                <div class="hof-trust-label">Materials &amp; finishes</div>
            </div>
            <div class="hof-trust-item">
                <div class="hof-trust-num">Showroom</div>
                <div class="hof-trust-label">Modern designs</div>
            </div>
        </div>

        <section class="hof-section hof-home-shop" aria-labelledby="home-shop-title">
            <div class="hof-section-head hof-reveal">
                <p class="hof-section-kicker">Shop</p>
                <h2 id="home-shop-title" class="hof-section-title">Pieces by room</h2>
                <p class="hof-section-desc">A selection from our catalogue, grouped by space. Prices are starting points — we confirm details when you order.</p>
            </div>
            <?php if (!$dbReady): ?>
                <p class="hof-alert">Database not ready. Open <a href="<?= htmlspecialchars(hof_url('install')) ?>">install.php</a> once to set up products.</p>
            <?php elseif ($homeShopCount === 0): ?>
                <p class="hof-alert">No active products yet. Add items in <a href="<?= htmlspecialchars(hof_admin_url('products')) ?>">Admin → Products</a> and assign a room category.</p>
            <?php else: ?>
                <?php foreach (hof_product_categories() as $roomSlug => $roomMeta): ?>
                    <?php
                    $roomItems = $homeProductsByRoom[$roomSlug] ?? [];
                    if ($roomItems === []) {
                        continue;
                    }
                    ?>
                    <div class="hof-home-room hof-reveal" id="room-<?= htmlspecialchars($roomSlug) ?>">
                        <div class="hof-home-room-head">
                            <h3 class="hof-home-room-title">
                                <i class="<?= htmlspecialchars($roomMeta['icon']) ?>" aria-hidden="true"></i>
                                <?= htmlspecialchars($roomMeta['label']) ?>
                            </h3>
                            <a class="hof-home-room-all" href="<?= htmlspecialchars(hof_url('shop', ['category' => $roomSlug])) ?>">View all <span class="hof-visually-hidden"><?= htmlspecialchars($roomMeta['label']) ?></span></a>
                        </div>
                        <div class="hof-home-shop-grid">
                            <?php foreach ($roomItems as $hp): ?>
                                <?php
                                $hpid = (int) $hp['id'];
                                $hImg = (string) ($hp['image_path'] ?? '');
                                $hImgUrl = hof_product_image_src($hImg) ?? '';
                                ?>
                                <a class="hof-home-shop-card" href="<?= htmlspecialchars(hof_url('shop', ['category' => $roomSlug])) ?>#product-<?= $hpid ?>">
                                    <div class="hof-home-shop-card-img">
                                        <?php if ($hImgUrl !== ''): ?>
                                            <img src="<?= htmlspecialchars($hImgUrl) ?>" alt="" width="320" height="360" loading="lazy" decoding="async">
                                        <?php else: ?>
                                            <span class="hof-home-shop-card-ph">No image</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="hof-home-shop-card-body">
                                        <span class="hof-home-shop-card-name"><?= htmlspecialchars((string) $hp['name']) ?></span>
                                        <span class="hof-home-shop-card-price"><?= htmlspecialchars(hof_format_rand_from((int) $hp['price_cents'])) ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <p class="hof-home-shop-foot hof-reveal">
                    <a class="hof-btn-primary" href="<?= htmlspecialchars(hof_url('shop')) ?>"><i class="fa-solid fa-store" aria-hidden="true"></i>Full catalogue</a>
                </p>
            <?php endif; ?>
        </section>
<?php
hof_public_footer($siteSettings);
