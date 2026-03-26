<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();

$orders = $pdo->query(
    'SELECT o.*, c.name AS customer_name, c.phone AS customer_phone
     FROM orders o
     JOIN customers c ON c.id = o.customer_id
     ORDER BY o.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Sales / Orders';
require __DIR__ . '/includes/header.php';
?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin-bottom:16px;">Orders</h1>

<div style="overflow-x:auto;">
    <table class="hof-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>ID</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Status</th>
                <th>Total</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($o['order_number'] ?? str_pad((string) (int) $o['id'], 8, '0', STR_PAD_LEFT))) ?></td>
                    <td><?= (int) $o['id'] ?></td>
                    <td><?= htmlspecialchars((string) $o['created_at']) ?></td>
                    <td><?= htmlspecialchars((string) $o['customer_name']) ?><br><span style="color:var(--hof-muted);font-size:0.85rem;"><?= htmlspecialchars((string) ($o['customer_phone'] ?? '')) ?></span></td>
                    <td><?= htmlspecialchars((string) $o['status']) ?></td>
                    <td><?= htmlspecialchars(hof_format_rand((int) $o['total_cents'])) ?></td>
                    <td><a href="<?= htmlspecialchars(hof_admin_url('order', ['id' => (int) $o['id']])) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($orders === []): ?>
    <p style="color:var(--hof-muted);margin-top:16px;">No orders yet.</p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
