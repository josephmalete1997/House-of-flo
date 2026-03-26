<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';
require_once dirname(__DIR__) . '/includes/invoice_lib.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_manual'])) {
    $customerSelect = (string) ($_POST['customer_id'] ?? '');
    $customerId = 0;
    $status = trim((string) ($_POST['status'] ?? 'draft'));
    $taxLabel = trim((string) ($_POST['tax'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));
    $names = $_POST['line_name'] ?? [];
    $qtys = $_POST['line_qty'] ?? [];
    $units = $_POST['line_unit'] ?? [];

    if (!is_array($names) || !is_array($qtys) || !is_array($units)) {
        $err = 'Invalid form data.';
    } else {
        if ($customerSelect === 'new') {
            $nName = trim((string) ($_POST['new_customer_name'] ?? ''));
            $nPhone = trim((string) ($_POST['new_customer_phone'] ?? ''));
            $nEmail = trim((string) ($_POST['new_customer_email'] ?? ''));
            $nAddr = trim((string) ($_POST['new_customer_address'] ?? ''));
            $nCity = trim((string) ($_POST['new_customer_city'] ?? ''));
            if ($nName === '' || $nPhone === '') {
                $err = 'New customer needs a name and phone number.';
            } elseif ($nEmail !== '' && !filter_var($nEmail, FILTER_VALIDATE_EMAIL)) {
                $err = 'Enter a valid email for the new customer or leave it blank.';
            } else {
                try {
                    $pdo->prepare(
                        'INSERT INTO customers (name, email, phone, address_line, city, notes) VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute([
                        mb_substr($nName, 0, 200),
                        $nEmail !== '' ? mb_substr($nEmail, 0, 180) : null,
                        mb_substr($nPhone, 0, 40),
                        $nAddr !== '' ? mb_substr($nAddr, 0, 500) : null,
                        $nCity !== '' ? mb_substr($nCity, 0, 120) : null,
                        'Created from manual invoice',
                    ]);
                    $customerId = (int) $pdo->lastInsertId();
                } catch (Throwable $e) {
                    $err = 'Could not save the new customer.';
                }
            }
        } else {
            $customerId = (int) $customerSelect;
            if ($customerId <= 0) {
                $err = 'Select a customer or choose New customer.';
            }
        }

        if ($err === '' && $customerId <= 0) {
            $err = 'Select a customer or choose New customer.';
        }

        if ($err === '') {
            $taxCents = $taxLabel !== '' ? hof_parse_rand_to_cents($taxLabel) : 0;
            if ($taxLabel !== '' && $taxCents < 0) {
                $err = 'Enter a valid tax amount.';
            } else {
                $lines = [];
                $n = max(count($names), count($qtys), count($units));
                for ($i = 0; $i < $n; $i++) {
                    $name = trim((string) ($names[$i] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $qty = max(1, min(999, (int) ($qtys[$i] ?? 1)));
                    $unit = hof_parse_rand_to_cents(trim((string) ($units[$i] ?? '')));
                    if ($unit <= 0) {
                        $err = 'Each line needs a unit price (e.g. R6 500 or 6500).';
                        break;
                    }
                    $lines[] = [
                        'product_name' => $name,
                        'qty' => $qty,
                        'unit_price_cents' => $unit,
                    ];
                }

                if ($err === '' && $lines === []) {
                    $err = 'Add at least one line item.';
                }

                if ($err === '') {
                    try {
                        $invId = hof_create_manual_invoice(
                            $pdo,
                            $customerId,
                            $lines,
                            $taxCents,
                            $notes !== '' ? $notes : null,
                            $status
                        );
                        header('Location: ' . hof_admin_url('invoice_view', ['id' => $invId]));
                        exit;
                    } catch (Throwable $e) {
                        $err = $e->getMessage();
                    }
                }
            }
        }
    }
}

$fill_cust = '';
$fill_status = 'draft';
$fill_tax = '';
$fill_notes = '';
$fill_new_name = '';
$fill_new_phone = '';
$fill_new_email = '';
$fill_new_address = '';
$fill_new_city = '';
$fill_lines = [['name' => '', 'qty' => 1, 'unit' => '']];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_manual'])) {
    $fill_cust = (string) ($_POST['customer_id'] ?? '');
    $fill_status = trim((string) ($_POST['status'] ?? 'draft'));
    $fill_tax = trim((string) ($_POST['tax'] ?? ''));
    $fill_notes = trim((string) ($_POST['notes'] ?? ''));
    $fill_new_name = trim((string) ($_POST['new_customer_name'] ?? ''));
    $fill_new_phone = trim((string) ($_POST['new_customer_phone'] ?? ''));
    $fill_new_email = trim((string) ($_POST['new_customer_email'] ?? ''));
    $fill_new_address = trim((string) ($_POST['new_customer_address'] ?? ''));
    $fill_new_city = trim((string) ($_POST['new_customer_city'] ?? ''));
    $nm = $_POST['line_name'] ?? [];
    $qy = $_POST['line_qty'] ?? [];
    $un = $_POST['line_unit'] ?? [];
    if (is_array($nm) && is_array($qy) && is_array($un)) {
        $fill_lines = [];
        $n = max(count($nm), count($qy), count($un), 1);
        for ($i = 0; $i < $n; $i++) {
            $fill_lines[] = [
                'name' => trim((string) ($nm[$i] ?? '')),
                'qty' => max(1, min(999, (int) ($qy[$i] ?? 1))),
                'unit' => trim((string) ($un[$i] ?? '')),
            ];
        }
    }
}

$customers = $pdo->query('SELECT id, name, email, phone FROM customers ORDER BY name ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'New invoice';
require __DIR__ . '/includes/header.php';
?>

<p><a href="<?= htmlspecialchars(hof_admin_url('invoices')) ?>" style="color:var(--hof-muted);">← Invoices</a></p>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin:16px 0;">Create invoice manually</h1>
<p style="color:var(--hof-muted);margin-bottom:24px;">No order required — for showroom sales, adjustments, or custom quotes. Totals are calculated from lines plus optional tax.</p>

<?php if ($err !== ''): ?><p class="hof-alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<?php if ($customers === []): ?>
    <p style="color:var(--hof-muted);margin-bottom:16px;">No saved customers yet — choose <strong>New customer</strong> below or add one under <a href="<?= htmlspecialchars(hof_admin_url('customers')) ?>">Customers</a>.</p>
<?php endif; ?>

<form method="post" action="<?= htmlspecialchars(hof_admin_url('invoice_create')) ?>" class="hof-form" id="hof-manual-invoice-form" style="max-width:640px;">
    <input type="hidden" name="create_manual" value="1">

    <label for="customer_id">Customer</label>
    <select id="customer_id" name="customer_id" required>
        <option value=""<?= $fill_cust === '' ? ' selected' : '' ?>>— Select —</option>
        <option value="new"<?= $fill_cust === 'new' ? ' selected' : '' ?>>+ New customer</option>
        <?php foreach ($customers as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= $fill_cust === (string) (int) $c['id'] ? ' selected' : '' ?>><?= htmlspecialchars((string) $c['name']) ?> (#<?= (int) $c['id'] ?>)</option>
        <?php endforeach; ?>
    </select>

    <div id="hof-new-customer-panel" style="display:none;margin:16px 0;padding:16px;border:1px solid rgba(0,0,0,.08);border-radius:8px;background:var(--hof-panel-bg, #fafafa);">
        <p class="hof-admin-section-title" style="margin-top:0;">New customer details</p>
        <label for="new_customer_name">Name</label>
        <input type="text" id="new_customer_name" name="new_customer_name" maxlength="200" value="<?= htmlspecialchars($fill_new_name) ?>" autocomplete="name">

        <label for="new_customer_phone">Phone</label>
        <input type="text" id="new_customer_phone" name="new_customer_phone" maxlength="40" value="<?= htmlspecialchars($fill_new_phone) ?>" autocomplete="tel">

        <label for="new_customer_email">Email (optional)</label>
        <input type="email" id="new_customer_email" name="new_customer_email" maxlength="180" value="<?= htmlspecialchars($fill_new_email) ?>" autocomplete="email">

        <label for="new_customer_address">Address (optional)</label>
        <input type="text" id="new_customer_address" name="new_customer_address" maxlength="500" value="<?= htmlspecialchars($fill_new_address) ?>" autocomplete="street-address">

        <label for="new_customer_city">City (optional)</label>
        <input type="text" id="new_customer_city" name="new_customer_city" maxlength="120" value="<?= htmlspecialchars($fill_new_city) ?>" autocomplete="address-level2">
    </div>

    <label for="status">Status</label>
    <select id="status" name="status">
        <?php foreach (['draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'cancelled' => 'Cancelled'] as $val => $label): ?>
            <option value="<?= htmlspecialchars($val) ?>"<?= $fill_status === $val ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="tax">VAT / tax (optional)</label>
    <input type="text" id="tax" name="tax" placeholder="0" value="<?= htmlspecialchars($fill_tax) ?>">

    <label for="notes">Notes (optional)</label>
    <textarea id="notes" name="notes" maxlength="8000" rows="3" placeholder="Payment terms, reference…"><?= htmlspecialchars($fill_notes) ?></textarea>

    <p class="hof-admin-section-title" style="margin-top:8px;">Line items</p>
    <div style="overflow-x:auto;">
        <table class="hof-table" style="min-width:100%;">
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="width:88px;">Qty</th>
                    <th style="width:140px;">Unit price</th>
                    <th style="width:44px;"></th>
                </tr>
            </thead>
            <tbody id="hof-inv-lines">
                <?php foreach ($fill_lines as $idx => $L): ?>
                <tr class="hof-inv-line">
                    <td><input type="text" name="line_name[]" maxlength="200" placeholder="Item description" class="hof-inv-in" value="<?= htmlspecialchars($L['name']) ?>"></td>
                    <td><input type="number" name="line_qty[]" value="<?= (int) $L['qty'] ?>" min="1" max="999" class="hof-inv-in"></td>
                    <td><input type="text" name="line_unit[]" placeholder="e.g. 6500" class="hof-inv-in" value="<?= htmlspecialchars($L['unit']) ?>"></td>
                    <td><button type="button" class="hof-btn-ghost hof-inv-remove" title="Remove line" style="padding:6px 10px;"<?= count($fill_lines) <= 1 ? ' hidden' : '' ?>>&times;</button></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><button type="button" class="hof-btn-ghost" id="hof-inv-add-line" style="margin-top:8px;">+ Add line</button></p>

    <button type="submit" class="hof-btn" style="margin-top:16px;">Create invoice</button>
</form>

<template id="hof-inv-line-template">
    <tr class="hof-inv-line">
        <td><input type="text" name="line_name[]" maxlength="200" placeholder="Item description" class="hof-inv-in"></td>
        <td><input type="number" name="line_qty[]" value="1" min="1" max="999" class="hof-inv-in"></td>
        <td><input type="text" name="line_unit[]" placeholder="e.g. 6500" class="hof-inv-in"></td>
        <td><button type="button" class="hof-btn-ghost hof-inv-remove" title="Remove line" style="padding:6px 10px;">&times;</button></td>
    </tr>
</template>
<script>
(function () {
    var cust = document.getElementById('customer_id');
    var panel = document.getElementById('hof-new-customer-panel');
    var nName = document.getElementById('new_customer_name');
    var nPhone = document.getElementById('new_customer_phone');
    function syncNewCustomer() {
        if (!cust || !panel) return;
        var isNew = cust.value === 'new';
        panel.style.display = isNew ? 'block' : 'none';
        if (nName) nName.required = isNew;
        if (nPhone) nPhone.required = isNew;
    }
    if (cust) {
        cust.addEventListener('change', syncNewCustomer);
        syncNewCustomer();
    }

    var body = document.getElementById('hof-inv-lines');
    var tpl = document.getElementById('hof-inv-line-template');
    var addBtn = document.getElementById('hof-inv-add-line');
    if (!body || !tpl || !addBtn) return;

    function refreshRemove() {
        var rows = body.querySelectorAll('.hof-inv-line');
        rows.forEach(function (row, i) {
            var btn = row.querySelector('.hof-inv-remove');
            if (btn) btn.hidden = rows.length <= 1;
        });
    }

    addBtn.addEventListener('click', function () {
        var node = tpl.content.cloneNode(true);
        body.appendChild(node);
        refreshRemove();
    });

    body.addEventListener('click', function (e) {
        if (e.target.closest('.hof-inv-remove')) {
            var rows = body.querySelectorAll('.hof-inv-line');
            if (rows.length <= 1) return;
            e.target.closest('tr').remove();
            refreshRemove();
        }
    });

    refreshRemove();
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
