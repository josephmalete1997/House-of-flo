<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';
require_once dirname(__DIR__) . '/includes/site_settings.php';
require_once dirname(__DIR__) . '/includes/order_tracking.php';
require_once dirname(__DIR__) . '/includes/brand.php';
require_once dirname(__DIR__) . '/includes/fontawesome.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$companySettings = hof_site_settings_load($pdo);
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ' . hof_admin_url('invoices'));
    exit;
}

$st = $pdo->prepare(
    'SELECT i.*, c.name AS customer_name, c.email, c.phone, c.address_line, c.city
     FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE i.id = ?'
);
$st->execute([$id]);
$inv = $st->fetch(PDO::FETCH_ASSOC);
if (!$inv) {
    header('Location: ' . hof_admin_url('invoices'));
    exit;
}

$deleteErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_invoice'])) {
    $postId = (int) ($_POST['invoice_id'] ?? 0);
    if ($postId !== $id) {
        $deleteErr = 'Invalid request.';
    } else {
        try {
            $pdo->prepare('DELETE FROM invoices WHERE id = ?')->execute([$id]);
            header('Location: ' . hof_admin_url('invoices'));
            exit;
        } catch (Throwable $e) {
            $deleteErr = 'Could not delete this invoice.';
        }
    }
}

$lines = $pdo->prepare('SELECT * FROM invoice_lines WHERE invoice_id = ? ORDER BY id');
$lines->execute([$id]);
$items = $lines->fetchAll(PDO::FETCH_ASSOC);

$invoiceNumber = (string) ($inv['invoice_number'] ?? '');
$paymentRefIsOrder = false;
$paymentRefValue = $invoiceNumber;
$orderIdForInv = (int) ($inv['order_id'] ?? 0);
if ($orderIdForInv > 0) {
    $ost = $pdo->prepare('SELECT order_number FROM orders WHERE id = ? LIMIT 1');
    $ost->execute([$orderIdForInv]);
    $orow = $ost->fetch(PDO::FETCH_ASSOC);
    $onum = $orow ? trim((string) ($orow['order_number'] ?? '')) : '';
    $paymentRefValue = $onum !== '' ? $onum : hof_order_number_from_id($orderIdForInv);
    $paymentRefIsOrder = true;
}

$bankAccName = trim(hof_site_setting($companySettings, 'banking_account_name'));
$bankBank = trim(hof_site_setting($companySettings, 'banking_bank'));
$bankAccNum = trim(hof_site_setting($companySettings, 'banking_account_number'));
$bankBranch = trim(hof_site_setting($companySettings, 'banking_branch_code'));
$bankingLegacy = trim(hof_site_setting($companySettings, 'banking_details'));
$hasStructuredBanking = $bankAccName !== '' || $bankBank !== '' || $bankAccNum !== '' || $bankBranch !== '';

$pageTitle = 'Invoice ' . $invoiceNumber;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover, user-scalable=no">
<title><?= htmlspecialchars($pageTitle) ?> — House of Flo</title>
<link rel="stylesheet" href="<?= htmlspecialchars(hof_site_web_root() . '/assets/css/theme.css') ?>">
<?php hof_fontawesome_link(); ?>
<link rel="icon" href="<?= htmlspecialchars(hof_favicon_src()) ?>" type="image/png">
<link rel="shortcut icon" href="<?= htmlspecialchars(hof_favicon_src()) ?>" type="image/png">
<style>
@media print {
    .hof-no-print { display: none !important; }
    body { background: #fff !important; }
    .hof-invoice-sheet { box-shadow: none !important; border: none !important; }
}
.hof-invoice-sheet { max-width: 720px; margin: 24px auto; padding: 40px; background: var(--hof-bg-elevated); border: 1px solid var(--hof-border); border-radius: var(--hof-radius); }
.hof-invoice-head { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 32px; }
.hof-invoice-lines { width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 0.9rem; }
.hof-invoice-lines th, .hof-invoice-lines td { border: 1px solid var(--hof-border); padding: 10px 12px; text-align: left; }
.hof-invoice-totals { margin-top: 16px; text-align: right; }
.hof-invoice-pay-bank { margin-top: 28px; padding-top: 20px; border-top: 1px solid var(--hof-border); }
.hof-invoice-pay-bank h3 { font-size: 0.75rem; letter-spacing: 0.15em; text-transform: uppercase; color: var(--hof-muted); margin: 0 0 10px; font-weight: 600; }
.hof-invoice-pay-bank h3:not(:first-child) { margin-top: 22px; }
.hof-invoice-ref-value { font-size: 1.15rem; font-weight: 700; font-variant-numeric: tabular-nums; letter-spacing: 0.04em; color: var(--hof-heading); margin: 6px 0 0; }
.hof-invoice-banking-dl { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 6px 20px; font-size: 0.9rem; max-width: 480px; }
.hof-invoice-banking-dl dt { color: var(--hof-muted); margin: 0; font-weight: 500; }
.hof-invoice-banking-dl dd { margin: 0; color: var(--hof-text); }
.hof-invoice-banking-legacy { color: var(--hof-text); font-size: 0.9rem; line-height: 1.55; max-width: 420px; }
</style>
</head>
<body class="hof-admin">
<p class="hof-no-print" style="padding:16px 20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;">
    <a href="<?= htmlspecialchars(hof_admin_url('invoices')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Invoices</a>
    <form method="post" action="<?= htmlspecialchars(hof_admin_url('invoice_view', ['id' => $id])) ?>" style="margin:0;" onsubmit="return confirm('Delete this invoice permanently? This cannot be undone.');">
        <input type="hidden" name="invoice_id" value="<?= (int) $id ?>">
        <button type="submit" name="delete_invoice" value="1" class="hof-btn-ghost" style="color:var(--hof-danger, #a33);"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete invoice</button>
    </form>
</p>
<?php if ($deleteErr !== ''): ?><p class="hof-no-print hof-alert" style="margin:-8px 20px 16px;"><?= htmlspecialchars($deleteErr) ?></p><?php endif; ?>
<div class="hof-invoice-sheet">
    <div class="hof-invoice-head">
        <div>
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:8px;">
                <img src="<?= htmlspecialchars(hof_logo_src()) ?>" alt="" style="max-height:56px;width:auto;max-width:160px;object-fit:contain;display:block;flex-shrink:0;" width="160" height="56" decoding="async">
                <div>
                    <p style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:600;color:var(--hof-heading);margin:0;line-height:1.15;">House of Flo</p>
                    <p style="color:var(--hof-muted);margin:4px 0 0;font-size:0.75rem;letter-spacing:0.18em;text-transform:uppercase;">Premium furniture</p>
                </div>
            </div>
            <?php if (hof_site_setting($companySettings, 'contact_address') !== ''): ?>
                <p style="color:var(--hof-muted);font-size:0.85rem;margin-top:8px;max-width:280px;"><?= nl2br(htmlspecialchars(hof_site_setting($companySettings, 'contact_address'))) ?></p>
            <?php endif; ?>
            <?php if (hof_site_setting($companySettings, 'contact_phones') !== ''): ?>
                <p style="color:var(--hof-muted);font-size:0.85rem;margin-top:4px;"><?= hof_phone_links_html(hof_site_setting($companySettings, 'contact_phones')) ?></p>
            <?php endif; ?>
            <?php if (hof_site_setting($companySettings, 'contact_email') !== ''): ?>
                <?php $em = hof_site_setting($companySettings, 'contact_email'); ?>
                <p style="margin-top:4px;font-size:0.85rem;"><a href="mailto:<?= htmlspecialchars($em) ?>"><?= htmlspecialchars($em) ?></a></p>
            <?php endif; ?>
        </div>
        <div style="text-align:right;">
            <p style="font-size:1.25rem;font-weight:600;color:var(--hof-heading);"><?= htmlspecialchars((string) ($inv['invoice_number'] ?? '')) ?></p>
            <p style="color:var(--hof-muted);font-size:0.85rem;">Issued <?= htmlspecialchars((string) $inv['issued_at']) ?></p>
            <p style="color:var(--hof-muted);font-size:0.85rem;">Status: <?= htmlspecialchars((string) $inv['status']) ?></p>
            <?php if (empty($inv['order_id'])): ?>
                <p style="color:var(--hof-muted);font-size:0.8rem;margin-top:6px;">Manual invoice</p>
            <?php endif; ?>
        </div>
    </div>

    <h2 style="font-size:0.75rem;letter-spacing:0.15em;text-transform:uppercase;color:var(--hof-muted);margin-bottom:8px;">Bill to</h2>
    <p style="margin:0;"><strong><?= htmlspecialchars((string) $inv['customer_name']) ?></strong></p>
    <p style="color:var(--hof-muted);font-size:0.9rem;"><?= htmlspecialchars((string) ($inv['email'] ?? '')) ?></p>
    <p style="color:var(--hof-muted);font-size:0.9rem;"><?= htmlspecialchars((string) ($inv['phone'] ?? '')) ?></p>
    <p style="color:var(--hof-muted);font-size:0.9rem;"><?= htmlspecialchars(trim((string) ($inv['address_line'] ?? '') . ', ' . (string) ($inv['city'] ?? ''), ' ,')) ?></p>

    <table class="hof-invoice-lines">
        <thead>
            <tr>
                <th>Description</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Line</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $it['product_name']) ?></td>
                    <td><?= (int) $it['qty'] ?></td>
                    <td><?= htmlspecialchars(hof_format_rand((int) $it['unit_price_cents'])) ?></td>
                    <td><?= htmlspecialchars(hof_format_rand((int) $it['line_total_cents'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="hof-invoice-totals">
        <p>Subtotal: <?= htmlspecialchars(hof_format_rand((int) $inv['subtotal_cents'])) ?></p>
        <p>VAT / tax: <?= htmlspecialchars(hof_format_rand((int) $inv['tax_cents'])) ?></p>
        <p style="font-size:1.15rem;font-weight:600;margin-top:8px;">Total: <?= htmlspecialchars(hof_format_rand((int) $inv['total_cents'])) ?></p>
    </div>

    <div class="hof-invoice-pay-bank">
        <h3>Payment reference</h3>
        <?php if ($paymentRefIsOrder): ?>
            <p style="margin:0;color:var(--hof-text);font-size:0.9rem;line-height:1.5;">Use this <strong>Order ID</strong> as the payment reference when you pay (so we can match your payment to this sale):</p>
        <?php else: ?>
            <p style="margin:0;color:var(--hof-text);font-size:0.9rem;line-height:1.5;">This invoice is not linked to a web order. Use the <strong>invoice number</strong> as your payment reference:</p>
        <?php endif; ?>
        <p class="hof-invoice-ref-value"><?= htmlspecialchars($paymentRefValue) ?></p>

        <?php if ($hasStructuredBanking): ?>
            <h3>Banking details</h3>
            <dl class="hof-invoice-banking-dl">
                <?php if ($bankAccName !== ''): ?>
                    <dt>Account name</dt><dd><?= htmlspecialchars($bankAccName) ?></dd>
                <?php endif; ?>
                <?php if ($bankBank !== ''): ?>
                    <dt>Bank</dt><dd><?= htmlspecialchars($bankBank) ?></dd>
                <?php endif; ?>
                <?php if ($bankAccNum !== ''): ?>
                    <dt>Account number</dt><dd><?= htmlspecialchars($bankAccNum) ?></dd>
                <?php endif; ?>
                <?php if ($bankBranch !== ''): ?>
                    <dt>Branch code</dt><dd><?= htmlspecialchars($bankBranch) ?></dd>
                <?php endif; ?>
            </dl>
        <?php elseif ($bankingLegacy !== ''): ?>
            <h3>Banking details</h3>
            <div class="hof-invoice-banking-legacy"><?= nl2br(htmlspecialchars($bankingLegacy)) ?></div>
        <?php endif; ?>
    </div>

    <?php if (($inv['notes'] ?? '') !== ''): ?>
        <p style="margin-top:24px;color:var(--hof-muted);font-size:0.9rem;"><?= nl2br(htmlspecialchars((string) $inv['notes'])) ?></p>
    <?php endif; ?>
</div>
<p class="hof-no-print" style="text-align:center;padding:20px;">
    <button type="button" class="hof-btn" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i>Print</button>
</p>
</body>
</html>
