<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/shop.php';
require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/public_layout.php';

hof_cart_bootstrap();
$pdo = hof_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $redirect = (string) ($_POST['redirect'] ?? hof_url('cart'));
    $allowed = [hof_url('shop'), hof_url('cart'), hof_url('checkout'), hof_url('home')];
    if (!in_array($redirect, $allowed, true)) {
        $redirect = hof_url('cart');
    }

    if ($action === 'add') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        hof_cart_add($pid, $qty);
    } elseif ($action === 'update' && isset($_POST['qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $k => $v) {
            hof_cart_set((int) $k, (int) $v);
        }
    } elseif ($action === 'remove') {
        hof_cart_set((int) ($_POST['product_id'] ?? 0), 0);
    } elseif ($action === 'clear') {
        hof_cart_clear();
    }

    header('Location: ' . $redirect);
    exit;
}

$lines = hof_cart_lines($pdo);
$subtotal = hof_cart_subtotal_cents($pdo);
$cartCount = hof_cart_count();

$siteSettings = [];
try {
    $siteSettings = hof_site_settings_load($pdo);
} catch (Throwable $e) {
    $siteSettings = [];
}

hof_public_header('Cart', 'cart', $cartCount);
?>
        <div class="hof-store-main">
        <h1 class="hof-section-title" style="margin-top:8px;margin-bottom:24px;">Shopping cart</h1>

        <?php if ($lines === []): ?>
            <p class="hof-section-desc">Your cart is empty.</p>
            <p><a class="hof-btn-primary" href="<?= htmlspecialchars(hof_url('shop')) ?>"><i class="fa-solid fa-store" aria-hidden="true"></i>Browse the shop</a></p>
        <?php else: ?>
            <form id="hof-cart-update" method="post" action="<?= htmlspecialchars(hof_url('cart')) ?>" class="hof-cart-form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars(hof_url('cart')) ?>">
            </form>
                <table class="hof-table hof-cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Line</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line): ?>
                            <?php $pr = $line['product']; $pid = (int) $pr['id']; ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $pr['name']) ?></td>
                                <td><?= htmlspecialchars(hof_format_rand((int) $pr['price_cents'])) ?></td>
                                <td>
                                    <input class="hof-store-qty" form="hof-cart-update" type="number" name="qty[<?= $pid ?>]" value="<?= (int) $line['qty'] ?>" min="0" max="999">
                                </td>
                                <td><?= htmlspecialchars(hof_format_rand($line['line_total_cents'])) ?></td>
                                <td>
                                    <form method="post" action="<?= htmlspecialchars(hof_url('cart')) ?>" style="display:inline;">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                                        <input type="hidden" name="redirect" value="<?= htmlspecialchars(hof_url('cart')) ?>">
                                        <button type="submit" class="hof-btn-ghost" style="padding:8px 14px;font-size:0.7rem;"><i class="fa-solid fa-trash" aria-hidden="true"></i>Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="margin-top:16px;">
                    <button type="submit" form="hof-cart-update" class="hof-btn-primary"><i class="fa-solid fa-rotate" aria-hidden="true"></i>Update cart</button>
                </p>

            <p class="hof-cart-total"><strong>Subtotal:</strong> <?= htmlspecialchars(hof_format_rand($subtotal)) ?></p>
            <p style="margin-top:20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                <a class="hof-btn-primary" href="<?= htmlspecialchars(hof_url('checkout')) ?>"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i>Proceed to order</a>
                <form method="post" action="<?= htmlspecialchars(hof_url('cart')) ?>" style="display:inline;">
                    <input type="hidden" name="action" value="clear">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars(hof_url('cart')) ?>">
                    <button type="submit" class="hof-btn-ghost"><i class="fa-solid fa-cart-arrow-down" aria-hidden="true"></i>Clear cart</button>
                </form>
            </p>
        <?php endif; ?>
        </div>
<?php
hof_public_footer($siteSettings);
