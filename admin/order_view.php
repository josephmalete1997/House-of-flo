<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';
require_once dirname(__DIR__) . '/includes/invoice_lib.php';
require_once dirname(__DIR__) . '/includes/site_settings.php';
require_once dirname(__DIR__) . '/includes/order_customer_mail.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
hof_db_ensure_orders_schema($pdo);
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$msg = '';
$err = '';

if ($id <= 0) {
    header('Location: ' . hof_admin_url('orders'));
    exit;
}

$toast = (string) ($_GET['toast'] ?? '');
if ($toast === 'sent') {
    $msg = 'Order saved. The customer was sent an email with the latest status and delivery details.';
} elseif ($toast === 'fail') {
    $msg = 'Order saved. We could not email the customer — check they have an email on file and Admin → Contact has a valid email address.';
} elseif ($toast === 'noop') {
    $msg = 'No changes to save.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_invoice'])) {
        try {
            $invId = hof_create_invoice_from_order($pdo, $id);
            header('Location: ' . hof_admin_url('invoice_view', ['id' => $invId]));
            exit;
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
    } elseif (isset($_POST['update_order'])) {
        $status = (string) ($_POST['status'] ?? '');
        $allowed = ['pending', 'confirmed', 'paid', 'shipped', 'cancelled'];
        $dateRaw = trim((string) ($_POST['expected_delivery_date'] ?? ''));
        $note = trim((string) ($_POST['expected_delivery_note'] ?? ''));
        if (mb_strlen($note) > 500) {
            $note = mb_substr($note, 0, 500);
        }
        $dateSql = null;
        if ($dateRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateRaw)) {
            $dateSql = $dateRaw;
        }

        if (!in_array($status, $allowed, true)) {
            $err = 'Invalid order status.';
        } else {
        $cur = $pdo->prepare('SELECT status, expected_delivery_date, expected_delivery_note FROM orders WHERE id = ?');
        $cur->execute([$id]);
        $before = $cur->fetch(PDO::FETCH_ASSOC);
        if (!$before) {
            header('Location: ' . hof_admin_url('orders'));
            exit;
        }

        $oldDate = $before['expected_delivery_date'] ?? null;
        $oldDateStr = $oldDate !== null && $oldDate !== '' ? (string) $oldDate : '';
        $newDateStr = $dateSql !== null ? $dateSql : '';
        $oldNote = trim((string) ($before['expected_delivery_note'] ?? ''));
        $changed = ((string) ($before['status'] ?? '')) !== $status
            || $oldDateStr !== $newDateStr
            || $oldNote !== $note;

        if (!$changed) {
            header('Location: ' . hof_admin_url('order', ['id' => $id, 'toast' => 'noop']));
            exit;
        }

        $pdo->prepare(
            'UPDATE orders SET status = ?, expected_delivery_date = ?, expected_delivery_note = ? WHERE id = ?'
        )->execute([$status, $dateSql, $note !== '' ? $note : null, $id]);

        $siteSettings = hof_site_settings_load($pdo);
        $mailed = false;
        try {
            $mailed = hof_order_notify_customer_by_email($pdo, $id, $siteSettings, 'updated');
        } catch (Throwable $e) {
            error_log('House of Flo order email: ' . $e->getMessage());
        }

        header('Location: ' . hof_admin_url('order', ['id' => $id, 'toast' => $mailed ? 'sent' : 'fail']));
        exit;
        }
    }
}

$st = $pdo->prepare(
    'SELECT o.*, c.name AS customer_name, c.email, c.phone, c.address_line, c.city, c.notes AS customer_notes
     FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.id = ?'
);
$st->execute([$id]);
$order = $st->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    header('Location: ' . hof_admin_url('orders'));
    exit;
}

$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$items->execute([$id]);
$lines = $items->fetchAll(PDO::FETCH_ASSOC);

$invCheck = $pdo->prepare('SELECT id, invoice_number FROM invoices WHERE order_id = ? LIMIT 1');
$invCheck->execute([$id]);
$existingInv = $invCheck->fetch(PDO::FETCH_ASSOC);

$orderPublicNum = (string) ($order['order_number'] ?? '');
if ($orderPublicNum === '') {
    $orderPublicNum = str_pad((string) $id, 8, '0', STR_PAD_LEFT);
}
$pageTitle = 'Order #' . $orderPublicNum;
require __DIR__ . '/includes/header.php';
?>

<p><a href="<?= htmlspecialchars(hof_admin_url('orders')) ?>" style="color:var(--hof-muted);">← Orders</a></p>

<?php if ($msg !== ''): ?><p class="hof-alert ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="hof-alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin:16px 0;">Order #<?= htmlspecialchars($orderPublicNum) ?></h1>
<p style="color:var(--hof-muted);font-size:0.85rem;margin:-8px 0 12px;">Internal id: <?= $id ?></p>

<p style="margin-bottom:8px;"><strong>Date:</strong> <?= htmlspecialchars((string) $order['created_at']) ?></p>

<h2 class="hof-admin-section-title">Customer</h2>
<p><?= htmlspecialchars((string) $order['customer_name']) ?></p>
<p style="color:var(--hof-muted);font-size:0.9rem;"><?= htmlspecialchars((string) ($order['email'] ?? '')) ?></p>
<p><?= htmlspecialchars((string) ($order['phone'] ?? '')) ?></p>
<p><?= htmlspecialchars(trim((string) ($order['address_line'] ?? '') . ', ' . (string) ($order['city'] ?? ''), ' ,')) ?></p>

<h2 class="hof-admin-section-title" style="margin-top:24px;">Line items</h2>
<table class="hof-table">
    <thead>
        <tr>
            <th>Product</th>
            <th>Qty</th>
            <th>Unit</th>
            <th>Line</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lines as $L): ?>
            <tr>
                <td><?= htmlspecialchars((string) $L['product_name']) ?></td>
                <td><?= (int) $L['qty'] ?></td>
                <td><?= htmlspecialchars(hof_format_rand((int) $L['unit_price_cents'])) ?></td>
                <td><?= htmlspecialchars(hof_format_rand((int) $L['line_total_cents'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<p style="margin-top:12px;"><strong>Total:</strong> <?= htmlspecialchars(hof_format_rand((int) $order['total_cents'])) ?></p>

<h2 class="hof-admin-section-title" style="margin-top:24px;">Status &amp; delivery</h2>
<p style="color:var(--hof-muted);font-size:0.85rem;max-width:520px;margin:-8px 0 16px;">When you save, the customer is emailed if they have an email address (same message includes status and expected delivery).</p>
<form method="post" action="<?= htmlspecialchars(hof_admin_url('order', ['id' => $id])) ?>" class="hof-form" style="max-width:480px;">
    <input type="hidden" name="update_order" value="1">
    <label for="status">Order status</label>
    <select id="status" name="status">
        <?php foreach (['pending', 'confirmed', 'paid', 'shipped', 'cancelled'] as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= ($order['status'] ?? '') === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="expected_delivery_date">Expected delivery date</label>
    <?php
    $edd = $order['expected_delivery_date'] ?? null;
    $eddVal = ($edd !== null && $edd !== '') ? htmlspecialchars((string) $edd) : '';
    ?>
    <input type="date" id="expected_delivery_date" name="expected_delivery_date" value="<?= $eddVal ?>">

    <label for="expected_delivery_note">Delivery note (optional)</label>
    <input type="text" id="expected_delivery_note" name="expected_delivery_note" maxlength="500" placeholder="e.g. Morning delivery, call before arrival" value="<?= htmlspecialchars((string) ($order['expected_delivery_note'] ?? '')) ?>">

    <button type="submit" class="hof-btn">Save and email customer</button>
</form>

<h2 class="hof-admin-section-title" style="margin-top:24px;">Invoice</h2>
<?php if ($existingInv): ?>
    <p>Invoice <a href="<?= htmlspecialchars(hof_admin_url('invoice_view', ['id' => (int) $existingInv['id']])) ?>"><?= htmlspecialchars((string) $existingInv['invoice_number']) ?></a></p>
<?php else: ?>
    <form method="post" action="<?= htmlspecialchars(hof_admin_url('order', ['id' => $id])) ?>">
        <input type="hidden" name="create_invoice" value="1">
        <button type="submit" class="hof-btn">Create invoice from this order</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
