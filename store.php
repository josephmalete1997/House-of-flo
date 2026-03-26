<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/product_categories.php';
require_once __DIR__ . '/includes/shop.php';
require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/public_layout.php';

hof_cart_bootstrap();

$pdo = hof_db();
$products = [];
$categoryFilter = isset($_GET['category']) ? hof_normalize_room_category((string) $_GET['category']) : null;
try {
    if ($categoryFilter !== null) {
        $st = $pdo->prepare('SELECT * FROM products WHERE active = 1 AND room_category = ? ORDER BY sort_order ASC, id ASC');
        $st->execute([$categoryFilter]);
        $products = $st->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $products = $pdo->query('SELECT * FROM products WHERE active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $products = [];
}
$categoryFilterLabel = null;
if ($categoryFilter !== null && isset(hof_product_categories()[$categoryFilter])) {
    $categoryFilterLabel = hof_product_categories()[$categoryFilter]['label'];
}

$cartCount = hof_cart_count();
$siteSettings = [];
try {
    $siteSettings = hof_site_settings_load($pdo);
} catch (Throwable $e) {
    $siteSettings = [];
}

$metaDesc = 'Shop House of Flo — add furniture to your cart and check out. We confirm by phone, WhatsApp, or email.';

hof_public_header('Shop', 'shop', $cartCount, $metaDesc);
?>
        <div class="hof-store-main">
        <div class="hof-section-head" style="margin-top:8px;margin-bottom:32px;">
            <p class="hof-section-kicker">Catalogue</p>
            <h1 class="hof-section-title">Shop furniture</h1>
            <?php if ($categoryFilterLabel !== null): ?>
                <p class="hof-section-desc">Showing <strong><?= htmlspecialchars($categoryFilterLabel) ?></strong>. <a href="<?= htmlspecialchars(hof_url('shop')) ?>">View all categories</a></p>
            <?php else: ?>
                <p class="hof-section-desc">Add items to your cart and check out — we will confirm your order by phone, WhatsApp, or email.</p>
            <?php endif; ?>
        </div>

        <?php if ($products === []): ?>
            <p class="hof-alert">No products yet. Run <a href="<?= htmlspecialchars(hof_url('install')) ?>">install.php</a> and add products in Admin.</p>
        <?php else: ?>
            <div class="hof-store-grid">
                <?php foreach ($products as $p): ?>
                    <?php
                    $pid = (int) $p['id'];
                    $img = (string) ($p['image_path'] ?? '');
                    $imgUrl = hof_product_image_src($img) ?? '';
                    ?>
                    <?php $inStore = isset($p['available_in_store']) ? (int) $p['available_in_store'] : 1; ?>
                    <article class="hof-store-card" id="product-<?= $pid ?>">
                        <div class="hof-store-card-img">
                            <?php if ($imgUrl !== ''): ?>
                                <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars((string) $p['name']) ?>" loading="lazy" width="400" height="500">
                            <?php else: ?>
                                <div class="hof-store-card-placeholder">No image</div>
                            <?php endif; ?>
                            <?php if ($inStore): ?>
                                <span class="hof-store-badge hof-store-badge--instore">In store</span>
                            <?php else: ?>
                                <span class="hof-store-badge hof-store-badge--custom">Custom</span>
                            <?php endif; ?>
                        </div>
                        <div class="hof-store-card-body">
                            <h2 class="hof-store-card-title"><?= htmlspecialchars((string) $p['name']) ?></h2>
                            <?php if (($p['description'] ?? '') !== ''): ?>
                                <p class="hof-store-card-desc"><?= htmlspecialchars(mb_substr((string) $p['description'], 0, 160)) ?></p>
                            <?php endif; ?>
                            <p class="hof-store-price"><?= htmlspecialchars(hof_format_rand_from((int) $p['price_cents'])) ?></p>
                            <form method="post" action="<?= htmlspecialchars(hof_url('cart')) ?>" class="hof-store-form">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                <input type="hidden" name="redirect" value="<?= htmlspecialchars($categoryFilter !== null ? hof_url('shop', ['category' => $categoryFilter]) : hof_url('shop')) ?>">
                                <label class="hof-store-qty-label" for="qty-<?= $pid ?>">Qty</label>
                                <input class="hof-store-qty" type="number" id="qty-<?= $pid ?>" name="qty" value="1" min="1" max="99">
                                <button type="submit" class="hof-btn-primary hof-store-add"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i>Order Now</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
<?php
hof_public_footer($siteSettings);
