<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/order_tracking.php';
require_once __DIR__ . '/includes/invoice_lib.php';
require_once __DIR__ . '/includes/shop.php';
require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/order_whatsapp.php';
require_once __DIR__ . '/includes/order_customer_mail.php';
require_once __DIR__ . '/includes/public_layout.php';

hof_cart_bootstrap();
$pdo = hof_db();

$lines = hof_cart_lines($pdo);
$subtotal = hof_cart_subtotal_cents($pdo);
$cartCount = hof_cart_count();

$error = '';
$successView = isset($_GET['order']) && $_GET['order'] === 'ok';
$doneId = $successView ? (int) ($_GET['id'] ?? 0) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($lines === []) {
        header('Location: ' . hof_url('cart'));
        exit;
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address_line'] ?? ''));
    $city = trim((string) ($_POST['city'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));

    if ($name === '' || $phone === '') {
        $error = 'Please enter your name and phone number.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email or leave it blank.';
    } else {
        try {
            hof_db_ensure_orders_schema($pdo);
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO customers (name, email, phone, address_line, city, notes) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                mb_substr($name, 0, 200),
                $email !== '' ? mb_substr($email, 0, 180) : null,
                mb_substr($phone, 0, 40),
                $address !== '' ? mb_substr($address, 0, 500) : null,
                $city !== '' ? mb_substr($city, 0, 120) : null,
                $notes !== '' ? mb_substr($notes, 0, 4000) : null,
            ]);
            $customerId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO orders (customer_id, status, subtotal_cents, total_cents, notes) VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $customerId,
                'pending',
                $subtotal,
                $subtotal,
                null,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            $orderNumber = hof_order_number_from_id($orderId);
            $pdo->prepare('UPDATE orders SET order_number = ? WHERE id = ?')->execute([$orderNumber, $orderId]);

            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, qty, unit_price_cents, line_total_cents) VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($lines as $line) {
                $pr = $line['product'];
                $insItem->execute([
                    $orderId,
                    (int) $pr['id'],
                    (string) $pr['name'],
                    $line['qty'],
                    (int) $pr['price_cents'],
                    $line['line_total_cents'],
                ]);
            }

            $pdo->commit();
            hof_cart_clear();
            try {
                hof_create_invoice_from_order($pdo, $orderId);
            } catch (Throwable $e) {
                // Order already placed; invoice is best-effort
            }
            try {
                $siteSettings = hof_site_settings_load($pdo);
                if ($email !== '') {
                    hof_order_notify_customer_by_email($pdo, $orderId, $siteSettings, 'placed');
                }
                hof_order_notify_store_new_order($pdo, $orderId, $siteSettings);
            } catch (Throwable $e) {
                error_log('House of Flo order email: ' . $e->getMessage());
            }
            header('Location: ' . hof_url('checkout', ['order' => 'ok', 'id' => $orderId]));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('House of Flo checkout: ' . $e->getMessage());
            $msg = $e->getMessage();
            if (stripos($msg, 'order_number') !== false || stripos($msg, 'Unknown column') !== false) {
                $error = 'The database needs a quick update. Open install.php in your browser once, then try again.';
            } elseif (stripos($msg, 'Integrity constraint') !== false || stripos($msg, 'foreign key') !== false) {
                $error = 'Could not place order — a product may no longer be available. Return to the shop and refresh your cart.';
            } else {
                $error = 'Could not place order. Please try again.';
            }
        }
    }
}

if (!$successView && $lines === []) {
    header('Location: ' . hof_url('cart'));
    exit;
}

$siteSettings = [];
try {
    $siteSettings = hof_site_settings_load($pdo);
} catch (Throwable $e) {
    $siteSettings = [];
}

$doneOrderNumber = '';
if ($successView && $doneId > 0) {
    try {
        $stn = $pdo->prepare('SELECT order_number FROM orders WHERE id = ?');
        $stn->execute([$doneId]);
        $nr = $stn->fetch(PDO::FETCH_ASSOC);
        if ($nr && ($nr['order_number'] ?? '') !== '') {
            $doneOrderNumber = (string) $nr['order_number'];
        } else {
            $doneOrderNumber = hof_order_number_from_id($doneId);
        }
    } catch (Throwable $e) {
        $doneOrderNumber = hof_order_number_from_id($doneId);
    }
}

$orderWhatsappUrl = null;
if ($successView && $doneId > 0 && $doneOrderNumber !== '') {
    $orderWhatsappUrl = hof_order_whatsapp_notify_url($pdo, $siteSettings, $doneId, $doneOrderNumber);
}

$metaDesc = 'Checkout — complete your House of Flo order.';

hof_public_header('Checkout', 'checkout', $cartCount, $metaDesc);
?>
        <div class="hof-store-main">
        <?php if ($successView): ?>
            <div class="hof-alert ok" style="margin-top:8px;">
                Thank you — your order<?= $doneOrderNumber !== '' ? ' <strong>#' . htmlspecialchars($doneOrderNumber) . '</strong>' : '' ?> has been received. We will contact you to confirm payment and delivery.
            </div>
            <p style="margin-top:20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                <?php if ($doneOrderNumber !== ''): ?>
                    <a class="hof-btn-ghost" href="<?= htmlspecialchars(hof_url('track_order', ['n' => $doneOrderNumber])) ?>"><i class="fa-solid fa-truck" aria-hidden="true"></i>Track this order</a>
                <?php endif; ?>
                <a class="hof-btn-primary" href="<?= htmlspecialchars(hof_url('shop')) ?>"><i class="fa-solid fa-store" aria-hidden="true"></i>Continue shopping</a>
            </p>
            <?php if ($orderWhatsappUrl !== null): ?>
                <div class="hof-checkout-wa" style="margin-top:24px;padding:22px 20px;border-radius:var(--hof-radius);border:1px solid var(--hof-border);background:var(--hof-bg-soft);max-width:520px;">
                    <p style="margin:0 0 12px;font-weight:600;color:var(--hof-heading);">Send your order on WhatsApp</p>
                    <p style="margin:0 0 16px;font-size:0.92rem;color:var(--hof-muted);line-height:1.55;">We’ll get your order details in WhatsApp. Tap the button below — then press <strong>Send</strong> in WhatsApp so we can confirm payment and delivery.</p>
                    <a id="hof-order-wa-link" class="hof-btn" href="<?= htmlspecialchars($orderWhatsappUrl) ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:0.5em;background:#25D366 !important;color:#fff !important;border:none !important;box-shadow:0 4px 14px rgba(37,211,102,0.35);"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i>Open WhatsApp</a>
                </div>
                <script>
                (function () {
                    var u = <?= json_encode($orderWhatsappUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    if (!u) return;
                    setTimeout(function () {
                        try { window.open(u, '_blank', 'noopener,noreferrer'); } catch (e) {}
                    }, 400);
                })();
                </script>
            <?php endif; ?>
        <?php else: ?>
            <h1 class="hof-section-title" style="margin-top:8px;margin-bottom:12px;">Checkout</h1>
            <p class="hof-section-desc" style="margin-bottom:24px;">Subtotal: <strong><?= htmlspecialchars(hof_format_rand($subtotal)) ?></strong></p>

            <?php if ($error !== ''): ?>
                <p class="hof-alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <div class="hof-contact" style="grid-template-columns:1fr;">
                <form class="hof-form" method="post" action="<?= htmlspecialchars(hof_url('checkout')) ?>" autocomplete="on">
                    <label for="name">Full name *</label>
                    <input type="text" id="name" name="name" required maxlength="200" value="<?= htmlspecialchars((string) ($_POST['name'] ?? '')) ?>">

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" maxlength="180" value="<?= htmlspecialchars((string) ($_POST['email'] ?? '')) ?>">

                    <label for="phone">Phone / WhatsApp *</label>
                    <input type="text" id="phone" name="phone" required maxlength="40" value="<?= htmlspecialchars((string) ($_POST['phone'] ?? '')) ?>">

                    <label for="address_line">Delivery address</label>
                    <input type="text" id="address_line" name="address_line" maxlength="500" value="<?= htmlspecialchars((string) ($_POST['address_line'] ?? '')) ?>">

                    <label for="city">City</label>
                    <input type="text" id="city" name="city" maxlength="120" value="<?= htmlspecialchars((string) ($_POST['city'] ?? '')) ?>">

                    <label for="notes">Order notes</label>
                    <textarea id="notes" name="notes" maxlength="4000"><?= htmlspecialchars((string) ($_POST['notes'] ?? '')) ?></textarea>

                    <button type="submit" class="hof-btn"><i class="fa-solid fa-check" aria-hidden="true"></i>Place order</button>
                </form>
            </div>
        <?php endif; ?>
        </div>
<?php
hof_public_footer($siteSettings);
