<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/order_tracking.php';
require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/public_layout.php';

hof_cart_bootstrap();
$pdo = hof_db();
hof_db_ensure_orders_schema($pdo);
$cartCount = hof_cart_count();

$siteSettings = [];
try {
    $siteSettings = hof_site_settings_load($pdo);
} catch (Throwable $e) {
    $siteSettings = [];
}

$prefillNum = '';
if (isset($_GET['n'])) {
    $prefillNum = hof_normalize_order_number_input((string) $_GET['n']) ?? '';
}
if ($prefillNum === '' && isset($_GET['id'])) {
    $legacyId = (int) $_GET['id'];
    if ($legacyId > 0) {
        try {
            $st = $pdo->prepare('SELECT order_number FROM orders WHERE id = ?');
            $st->execute([$legacyId]);
            $lr = $st->fetch(PDO::FETCH_ASSOC);
            if ($lr && ($lr['order_number'] ?? '') !== '') {
                $prefillNum = (string) $lr['order_number'];
            } else {
                $prefillNum = hof_order_number_from_id($legacyId);
            }
        } catch (Throwable $e) {
            $prefillNum = hof_order_number_from_id($legacyId);
        }
    }
}

$displayOrderNum = trim((string) ($_POST['order_number'] ?? ''));
if ($displayOrderNum === '') {
    $displayOrderNum = $prefillNum;
}

$error = '';
$tracked = null;
/** @var list<array<string, mixed>>|null */
$trackedLines = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderNumNorm = hof_normalize_order_number_input((string) ($_POST['order_number'] ?? ''));
    $emailIn = trim((string) ($_POST['email'] ?? ''));
    $phoneIn = trim((string) ($_POST['phone'] ?? ''));

    if ($orderNumNorm === null) {
        $error = 'Enter your 8-digit order number (numbers only).';
    } elseif ($emailIn === '' && $phoneIn === '') {
        $error = 'Enter the email or phone number you used at checkout.';
    } else {
        $st = $pdo->prepare(
            'SELECT o.id, o.order_number, o.status, o.subtotal_cents, o.total_cents, o.created_at,
                    o.expected_delivery_date, o.expected_delivery_note,
                    c.email, c.phone
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE o.order_number = ?'
        );
        $st->execute([$orderNumNorm]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        if ($row === false || !hof_order_track_verify(
            ['email' => $row['email'] ?? null, 'phone' => $row['phone'] ?? null],
            $emailIn,
            $phoneIn
        )) {
            $error = 'We could not find an order with those details. Check the order number and the phone or email from your order.';
        } else {
            $tracked = $row;
            $orderId = (int) $row['id'];
            $it = $pdo->prepare('SELECT product_name, qty, unit_price_cents, line_total_cents FROM order_items WHERE order_id = ? ORDER BY id');
            $it->execute([$orderId]);
            $trackedLines = $it->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

$metaDesc = 'Track your House of Flo order — enter your 8-digit order number and checkout phone or email.';

hof_public_header('Track order', 'track', $cartCount, $metaDesc);
?>
        <div class="hof-store-main hof-track-page">
            <div class="hof-page-intro" style="margin-top:8px;">
                <p class="hof-section-kicker">Orders</p>
                <h1 class="hof-section-title">Track your order</h1>
                <p class="hof-section-desc">Use the <strong>8-digit order number</strong> from your confirmation and the same phone or email you entered at checkout.</p>
            </div>

            <div class="hof-contact hof-track-form-wrap" style="grid-template-columns:1fr;max-width:480px;">
                <form class="hof-form" method="post" action="<?= htmlspecialchars(hof_url('track_order')) ?>" autocomplete="on">
                    <label for="order_number">Order number (8 digits) *</label>
                    <input type="text" id="order_number" name="order_number" required maxlength="12" minlength="1"
                           inputmode="numeric" pattern="[0-9\s-]*"
                           value="<?= htmlspecialchars($displayOrderNum) ?>"
                           placeholder="e.g. 00000012">

                    <label for="track-email">Email (used at checkout)</label>
                    <input type="email" id="track-email" name="email" maxlength="180" autocomplete="email"
                           value="<?= htmlspecialchars((string) ($_POST['email'] ?? '')) ?>"
                           placeholder="Optional if you use phone below">

                    <label for="track-phone">Phone / WhatsApp (used at checkout)</label>
                    <input type="text" id="track-phone" name="phone" maxlength="40" autocomplete="tel"
                           value="<?= htmlspecialchars((string) ($_POST['phone'] ?? '')) ?>"
                           placeholder="Optional if you use email above">

                    <button type="submit" class="hof-btn"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Look up order</button>
                </form>
            </div>

            <?php if ($error !== ''): ?>
                <p class="hof-alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <?php if ($tracked !== null && $trackedLines !== null): ?>
                <?php
                $showNum = (string) ($tracked['order_number'] ?? '');
                if ($showNum === '') {
                    $showNum = hof_order_number_from_id((int) $tracked['id']);
                }
                ?>
                <div class="hof-track-result hof-reveal is-visible">
                    <p class="hof-track-result-meta">
                        <strong>Order #<?= htmlspecialchars($showNum) ?></strong>
                        <span class="hof-track-dot" aria-hidden="true">·</span>
                        Placed <?= htmlspecialchars((string) $tracked['created_at']) ?>
                    </p>
                    <p class="hof-track-status">
                        <span class="hof-track-status-label">Status</span>
                        <span class="hof-track-status-value"><?= htmlspecialchars(hof_order_status_public_label((string) ($tracked['status'] ?? 'pending'))) ?></span>
                    </p>
                    <?php
                    $edd = $tracked['expected_delivery_date'] ?? null;
                    $eddStr = $edd !== null && $edd !== '' ? hof_order_format_delivery_date((string) $edd) : '';
                    $edn = trim((string) ($tracked['expected_delivery_note'] ?? ''));
                    ?>
                    <?php if ($eddStr !== '' || $edn !== ''): ?>
                        <div class="hof-track-delivery" style="margin-top:16px;padding:14px 16px;border-radius:var(--hof-radius);border:1px solid var(--hof-border);background:var(--hof-bg-soft);max-width:520px;">
                            <?php if ($eddStr !== ''): ?>
                                <p style="margin:0 0 8px;font-size:0.9rem;"><span style="color:var(--hof-muted);display:block;font-size:0.75rem;letter-spacing:0.12em;text-transform:uppercase;margin-bottom:4px;">Expected delivery</span><strong><?= htmlspecialchars($eddStr) ?></strong></p>
                            <?php endif; ?>
                            <?php if ($edn !== ''): ?>
                                <p style="margin:0;font-size:0.9rem;color:var(--hof-text);"><?= nl2br(htmlspecialchars($edn)) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <h2 class="hof-track-items-title">Items</h2>
                    <div class="hof-track-table-wrap">
                        <table class="hof-table hof-track-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Line total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trackedLines as $L): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) $L['product_name']) ?></td>
                                        <td><?= (int) $L['qty'] ?></td>
                                        <td><?= htmlspecialchars(hof_format_rand((int) $L['line_total_cents'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="hof-track-total"><strong>Order total:</strong> <?= htmlspecialchars(hof_format_rand((int) $tracked['total_cents'])) ?></p>
                    <p class="hof-section-desc" style="margin-top:20px;">Questions? <a href="<?= htmlspecialchars(hof_url('contact')) ?>">Contact us</a> and quote your order number.</p>
                </div>
            <?php endif; ?>
        </div>
<?php
hof_public_footer($siteSettings);
