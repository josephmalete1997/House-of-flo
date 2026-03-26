<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';
require_once dirname(__DIR__) . '/includes/routes.php';
require_once dirname(__DIR__) . '/includes/order_tracking.php';
require_once dirname(__DIR__) . '/includes/invoice_lib.php';

require_once __DIR__ . '/lib.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['_action'] ?? '');

    if ($action === 'add') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        if ($pid > 0) {
            hof_pos_cart_add($pid, $qty);
        }
        header('Location: ' . hof_url('pos'));
        exit;
    }

    if ($action === 'set_qty') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = (int) ($_POST['qty'] ?? 0);
        hof_pos_cart_set($pid, $qty);
        header('Location: ' . hof_url('pos'));
        exit;
    }

    if ($action === 'remove') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        hof_pos_cart_set($pid, 0);
        header('Location: ' . hof_url('pos'));
        exit;
    }

    if ($action === 'clear') {
        hof_pos_cart_clear();
        header('Location: ' . hof_url('pos'));
        exit;
    }

    if ($action === 'complete') {
        $lines = hof_pos_cart_lines($pdo);
        $subtotal = hof_pos_cart_subtotal_cents($pdo);
        $customerMode = (string) ($_POST['customer_mode'] ?? 'walkin');

        if ($lines === []) {
            $err = 'Add at least one product to the sale.';
        } elseif ($subtotal <= 0) {
            $err = 'Sale total is invalid.';
        } else {
            $customerId = 0;
            if ($customerMode === 'existing') {
                $customerId = (int) ($_POST['customer_id'] ?? 0);
                $chk = $pdo->prepare('SELECT id FROM customers WHERE id = ?');
                $chk->execute([$customerId]);
                if (!$chk->fetch()) {
                    $customerId = 0;
                    $err = 'Select a valid customer.';
                }
            } else {
                $name = trim((string) ($_POST['walkin_name'] ?? ''));
                $phone = trim((string) ($_POST['walkin_phone'] ?? ''));
                $email = trim((string) ($_POST['walkin_email'] ?? ''));
                if ($name === '' || $phone === '') {
                    $err = 'Walk-in customer needs a name and phone.';
                } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $err = 'Enter a valid email or leave it blank.';
                }
            }

            if ($err === '') {
                if ($customerMode !== 'existing' || $customerId <= 0) {
                    $name = trim((string) ($_POST['walkin_name'] ?? ''));
                    $phone = trim((string) ($_POST['walkin_phone'] ?? ''));
                    $email = trim((string) ($_POST['walkin_email'] ?? ''));
                    try {
                        $pdo->prepare(
                            'INSERT INTO customers (name, email, phone, address_line, city, notes) VALUES (?, ?, ?, NULL, NULL, ?)'
                        )->execute([
                            mb_substr($name, 0, 200),
                            $email !== '' ? mb_substr($email, 0, 180) : null,
                            mb_substr($phone, 0, 40),
                            'POS customer',
                        ]);
                        $customerId = (int) $pdo->lastInsertId();
                    } catch (Throwable $e) {
                        $err = 'Could not save customer.';
                    }
                }

                if ($err === '' && $customerId > 0) {
                    try {
                        hof_db_ensure_orders_schema($pdo);
                        $pdo->beginTransaction();
                        $saleNote = trim((string) ($_POST['sale_notes'] ?? ''));
                        $orderNotes = 'Point of sale';
                        if ($saleNote !== '') {
                            $orderNotes .= ' — ' . mb_substr($saleNote, 0, 500);
                        }
                        $pdo->prepare(
                            'INSERT INTO orders (customer_id, status, subtotal_cents, total_cents, notes) VALUES (?, ?, ?, ?, ?)'
                        )->execute([
                            $customerId,
                            'paid',
                            $subtotal,
                            $subtotal,
                            $orderNotes,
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
                        hof_pos_cart_clear();

                        $invoiceId = 0;
                        try {
                            $invoiceId = hof_create_invoice_from_order($pdo, $orderId);
                            $pdo->prepare(
                                'UPDATE invoices SET status = ?, paid_at = NOW() WHERE id = ?'
                            )->execute(['paid', $invoiceId]);
                        } catch (Throwable $e) {
                            error_log('House of Flo POS invoice: ' . $e->getMessage());
                        }

                        header('Location: ' . hof_url('pos', [
                            'done' => 1,
                            'order' => $orderId,
                            'invoice' => $invoiceId,
                            'num' => $orderNumber,
                        ]));
                        exit;
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log('House of Flo POS sale: ' . $e->getMessage());
                        $err = 'Could not complete sale. Please try again.';
                    }
                }
            }
        }
    }
}

$products = $pdo->query(
    'SELECT id, name, slug, price_cents, image_path FROM products WHERE active = 1 ORDER BY sort_order ASC, name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$customers = $pdo->query(
    'SELECT id, name, phone, email FROM customers ORDER BY id DESC LIMIT 200'
)->fetchAll(PDO::FETCH_ASSOC);

$lines = hof_pos_cart_lines($pdo);
$subtotal = hof_pos_cart_subtotal_cents($pdo);

$done = isset($_GET['done']) && (string) $_GET['done'] === '1';
$doneOrderId = $done ? (int) ($_GET['order'] ?? 0) : 0;
$doneInvoiceId = $done ? (int) ($_GET['invoice'] ?? 0) : 0;
$doneNum = $done ? (string) ($_GET['num'] ?? '') : '';

$pageTitle = 'Point of sale';
$hofAdminHideNav = true;
$hofAdminExtraStyles = [hof_site_web_root() . '/pos/pos.css'];
require dirname(__DIR__) . '/admin/includes/header.php';
?>

<div class="hof-admin-pos">
<h1 class="hof-pos-page-title"><i class="fa-solid fa-cash-register" aria-hidden="true"></i> Point of sale</h1>
<p class="hof-pos-intro">Showroom sales: add products, choose or create a customer, then complete the sale. Creates a paid order and invoice.</p>

<?php if ($done && $doneOrderId > 0): ?>
    <p class="hof-alert ok hof-pos-done-banner">
        Sale recorded. Order <strong>#<?= htmlspecialchars($doneNum !== '' ? $doneNum : (string) $doneOrderId) ?></strong>
        <?php if ($doneInvoiceId > 0): ?>
            · <a href="<?= htmlspecialchars(hof_admin_url('invoice_view', ['id' => $doneInvoiceId])) ?>">Open invoice</a>
        <?php endif; ?>
        · <a href="<?= htmlspecialchars(hof_admin_url('order', ['id' => $doneOrderId])) ?>">View order</a>
    </p>
<?php endif; ?>

<?php if ($msg !== ''): ?><p class="hof-alert ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="hof-alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<div class="hof-pos-layout">
    <section class="hof-pos-catalog" aria-labelledby="pos-catalog-title">
        <div class="hof-pos-catalog-head">
            <h2 id="pos-catalog-title" class="hof-admin-section-title">Products</h2>
            <label class="hof-visually-hidden" for="hof-pos-search">Search products</label>
            <input type="search" id="hof-pos-search" class="hof-pos-search" placeholder="Search by name…" autocomplete="off">
        </div>
        <div class="hof-pos-product-grid" id="hof-pos-product-grid">
            <?php foreach ($products as $pr): ?>
                <?php
                $pid = (int) $pr['id'];
                $pname = (string) $pr['name'];
                $searchBlob = htmlspecialchars(mb_strtolower($pname . ' ' . ($pr['slug'] ?? ''), 'UTF-8'), ENT_QUOTES, 'UTF-8');
                $imgSrc = hof_product_image_src((string) ($pr['image_path'] ?? ''));
                ?>
                <article class="hof-pos-product-card" data-search="<?= $searchBlob ?>">
                    <div class="hof-pos-product-media">
                        <?php if ($imgSrc !== null && $imgSrc !== ''): ?>
                            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($pname) ?>" class="hof-pos-product-img" loading="lazy" width="220" height="275" decoding="async">
                        <?php else: ?>
                            <div class="hof-pos-product-ph" aria-hidden="true">No image</div>
                        <?php endif; ?>
                    </div>
                    <div class="hof-pos-product-card-body">
                        <h3 class="hof-pos-product-name"><?= htmlspecialchars($pname) ?></h3>
                        <p class="hof-pos-product-price"><?= htmlspecialchars(hof_format_rand_from((int) $pr['price_cents'])) ?></p>
                        <form method="post" action="<?= htmlspecialchars(hof_url('pos')) ?>" class="hof-pos-add-form">
                            <input type="hidden" name="_action" value="add">
                            <input type="hidden" name="product_id" value="<?= $pid ?>">
                            <label class="hof-visually-hidden" for="qty-<?= $pid ?>">Quantity</label>
                            <input type="number" class="hof-pos-add-qty" id="qty-<?= $pid ?>" name="qty" value="1" min="1" max="99">
                            <button type="submit" class="hof-btn hof-pos-add-btn"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($products === []): ?>
            <p class="hof-pos-empty-hint">No active products. Add some in <a href="<?= htmlspecialchars(hof_admin_url('products')) ?>">Products</a>.</p>
        <?php endif; ?>
    </section>

    <section class="hof-pos-ticket" aria-labelledby="pos-ticket-title">
        <h2 id="pos-ticket-title" class="hof-admin-section-title">Current sale</h2>
        <?php if ($lines === []): ?>
            <p class="hof-pos-cart-empty">Cart is empty. Add products from the left.</p>
        <?php else: ?>
            <div class="hof-pos-table-wrap">
                <table class="hof-table">
                    <thead>
                        <tr>
                            <th class="hof-pos-th-img" scope="col">Image</th>
                            <th scope="col">Product</th>
                            <th scope="col">Qty</th>
                            <th scope="col">Line</th>
                            <th scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line): ?>
                            <?php
                            $pr = $line['product'];
                            $pid = (int) $pr['id'];
                            $lineImg = hof_product_image_src((string) ($pr['image_path'] ?? ''));
                            ?>
                            <tr>
                                <td class="hof-pos-line-img">
                                    <?php if ($lineImg !== null && $lineImg !== ''): ?>
                                        <img src="<?= htmlspecialchars($lineImg) ?>" alt="" class="hof-pos-line-thumb" width="48" height="48" decoding="async">
                                    <?php else: ?>
                                        <span class="hof-pos-line-thumb-ph" aria-hidden="true">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars((string) $pr['name']) ?></td>
                                <td>
                                    <form method="post" action="<?= htmlspecialchars(hof_url('pos')) ?>" style="display:inline;">
                                        <input type="hidden" name="_action" value="set_qty">
                                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                                        <input type="number" name="qty" value="<?= (int) $line['qty'] ?>" min="0" max="999" class="hof-pos-line-qty" aria-label="Quantity for <?= htmlspecialchars((string) $pr['name']) ?>">
                                        <button type="submit" class="hof-btn-ghost hof-pos-btn-compact">Update</button>
                                    </form>
                                </td>
                                <td><?= htmlspecialchars(hof_format_rand($line['line_total_cents'])) ?></td>
                                <td>
                                    <form method="post" action="<?= htmlspecialchars(hof_url('pos')) ?>" style="display:inline;" onsubmit="return confirm('Remove this line?');">
                                        <input type="hidden" name="_action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                                        <button type="submit" class="hof-btn-ghost hof-pos-btn-compact"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="hof-pos-subtotal"><strong>Subtotal:</strong> <?= htmlspecialchars(hof_format_rand($subtotal)) ?></p>
            <form method="post" action="<?= htmlspecialchars(hof_url('pos')) ?>" style="display:inline;" onsubmit="return confirm('Clear the entire cart?');">
                <input type="hidden" name="_action" value="clear">
                <button type="submit" class="hof-btn-ghost hof-pos-clear-cart">Clear cart</button>
            </form>
        <?php endif; ?>

        <form class="hof-form hof-pos-checkout-form" method="post" action="<?= htmlspecialchars(hof_url('pos')) ?>">
            <input type="hidden" name="_action" value="complete">
            <fieldset class="hof-pos-customer-fieldset">
                <legend class="hof-pos-legend">Customer</legend>
                <label class="hof-form-check">
                    <input type="radio" name="customer_mode" value="walkin" id="pos-mode-walkin" checked>
                    <span>Walk-in (enter below)</span>
                </label>
                <label class="hof-form-check">
                    <input type="radio" name="customer_mode" value="existing" id="pos-mode-existing">
                    <span>Existing customer</span>
                </label>
                <div id="pos-walkin-fields" class="hof-pos-customer-panel">
                    <label for="walkin_name">Name *</label>
                    <input type="text" id="walkin_name" name="walkin_name" maxlength="200" autocomplete="name">
                    <label for="walkin_phone">Phone *</label>
                    <input type="text" id="walkin_phone" name="walkin_phone" maxlength="40" autocomplete="tel">
                    <label for="walkin_email">Email</label>
                    <input type="email" id="walkin_email" name="walkin_email" maxlength="180" autocomplete="email">
                </div>
                <div id="pos-existing-fields" class="hof-pos-customer-panel" hidden>
                    <label for="customer_id">Customer</label>
                    <select id="customer_id" name="customer_id">
                        <option value="">— Select —</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars((string) $c['name']) ?> (#<?= (int) $c['id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </fieldset>
            <label for="sale_notes">Sale notes (optional)</label>
            <input type="text" id="sale_notes" name="sale_notes" maxlength="500" placeholder="e.g. deposit, delivery arranged…">
            <button type="submit" class="hof-btn" <?= $lines === [] ? ' disabled' : '' ?>><i class="fa-solid fa-check" aria-hidden="true"></i>Complete sale</button>
        </form>
    </section>
</div>

<script>
(function () {
    var input = document.getElementById('hof-pos-search');
    var grid = document.getElementById('hof-pos-product-grid');
    if (!input || !grid) return;
    input.addEventListener('input', function () {
        var q = (input.value || '').toLowerCase().trim();
        grid.querySelectorAll('.hof-pos-product-card').forEach(function (card) {
            var blob = (card.getAttribute('data-search') || '').toLowerCase();
            card.style.display = !q || blob.indexOf(q) !== -1 ? '' : 'none';
        });
    });

    var w = document.getElementById('pos-mode-walkin');
    var e = document.getElementById('pos-mode-existing');
    var wf = document.getElementById('pos-walkin-fields');
    var ef = document.getElementById('pos-existing-fields');
    function syncMode() {
        var walk = w && w.checked;
        if (wf) wf.hidden = !walk;
        if (ef) ef.hidden = walk;
    }
    if (w) w.addEventListener('change', syncMode);
    if (e) e.addEventListener('change', syncMode);
    syncMode();
})();
</script>

</div>
<?php require dirname(__DIR__) . '/admin/includes/footer.php'; ?>
