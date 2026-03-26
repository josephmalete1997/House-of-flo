<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_invoice'])) {
    $del = (int) ($_POST['invoice_id'] ?? 0);
    if ($del > 0) {
        try {
            $pdo->prepare('DELETE FROM invoices WHERE id = ?')->execute([$del]);
        } catch (Throwable $e) {
            // ignore; list will reload
        }
    }
    header('Location: ' . hof_admin_url('invoices'));
    exit;
}

$invoices = $pdo->query(
    'SELECT i.*, c.name AS customer_name, o.id AS order_ref
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     LEFT JOIN orders o ON o.id = i.order_id
     ORDER BY i.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Invoices';
require __DIR__ . '/includes/header.php';
?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin-bottom:16px;">Invoices</h1>

<p style="margin-bottom:20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
    <a href="<?= htmlspecialchars(hof_admin_url('invoice_create')) ?>" class="hof-btn">Create invoice manually</a>
    <span style="color:var(--hof-muted);font-size:0.9rem;">Web orders also get an invoice automatically when checkout completes.</span>
</p>

<div style="overflow-x:auto;">
    <table class="hof-table">
        <thead>
            <tr>
                <th>Number</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Order</th>
                <th>Status</th>
                <th>Total</th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($inv['invoice_number'] ?? '—')) ?></td>
                    <td><?= htmlspecialchars((string) $inv['issued_at']) ?></td>
                    <td><?= htmlspecialchars((string) $inv['customer_name']) ?></td>
                    <td><?= $inv['order_ref'] ? '<a href="' . htmlspecialchars(hof_admin_url('order', ['id' => (int) $inv['order_ref']])) . '">#' . (int) $inv['order_ref'] . '</a>' : '—' ?></td>
                    <td><?= htmlspecialchars((string) $inv['status']) ?></td>
                    <td><?= htmlspecialchars(hof_format_rand((int) $inv['total_cents'])) ?></td>
                    <td><a href="<?= htmlspecialchars(hof_admin_url('invoice_view', ['id' => (int) $inv['id']])) ?>">View / print</a></td>
                    <td>
                        <form method="post" action="<?= htmlspecialchars(hof_admin_url('invoices')) ?>" style="margin:0;display:inline;" onsubmit="return confirm('Delete this invoice permanently? This cannot be undone.');">
                            <input type="hidden" name="invoice_id" value="<?= (int) $inv['id'] ?>">
                            <button type="submit" name="delete_invoice" value="1" class="hof-btn-ghost" style="padding:4px 10px;color:var(--hof-danger, #a33);" title="Delete invoice"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($invoices === []): ?>
    <p style="color:var(--hof-muted);margin-top:16px;">No invoices yet. Use <strong>Create invoice manually</strong>, or open an order and create from there — checkout also generates one per order.</p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
