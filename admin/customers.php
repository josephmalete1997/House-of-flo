<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_customer'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address_line'] ?? ''));
    $city = trim((string) ($_POST['city'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));

    if ($name === '') {
        $err = 'Name is required.';
    } else {
        if ($id > 0) {
            $pdo->prepare(
                'UPDATE customers SET name=?, email=?, phone=?, address_line=?, city=?, notes=? WHERE id=?'
            )->execute([
                mb_substr($name, 0, 200),
                $email !== '' ? mb_substr($email, 0, 180) : null,
                mb_substr($phone, 0, 40),
                $address !== '' ? mb_substr($address, 0, 500) : null,
                $city !== '' ? mb_substr($city, 0, 120) : null,
                $notes !== '' ? mb_substr($notes, 0, 4000) : null,
                $id,
            ]);
            $msg = 'Customer updated.';
        }
    }
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $st->execute([$editId]);
    $edit = $st->fetch(PDO::FETCH_ASSOC);
}

$customers = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count FROM customers c ORDER BY c.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Customers';
require __DIR__ . '/includes/header.php';
?>

<?php if ($msg !== ''): ?><p class="hof-alert ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="hof-alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin-bottom:16px;">Customers</h1>

<div style="overflow-x:auto;margin-bottom:24px;">
    <table class="hof-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Orders</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= (int) $c['id'] ?></td>
                    <td><?= htmlspecialchars((string) $c['name']) ?></td>
                    <td><?= htmlspecialchars((string) ($c['email'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($c['phone'] ?? '')) ?></td>
                    <td><?= (int) ($c['order_count'] ?? 0) ?></td>
                    <td><a href="<?= htmlspecialchars(hof_admin_url('customers', ['edit' => (int) $c['id']])) ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($edit): ?>
    <h2 class="hof-admin-section-title">Edit customer #<?= (int) $edit['id'] ?></h2>
    <form class="hof-form" method="post" action="<?= htmlspecialchars(hof_admin_url('customers')) ?>">
        <input type="hidden" name="save_customer" value="1">
        <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">

        <label for="name">Name</label>
        <input type="text" id="name" name="name" required maxlength="200" value="<?= htmlspecialchars((string) $edit['name']) ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="180" value="<?= htmlspecialchars((string) ($edit['email'] ?? '')) ?>">

        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" maxlength="40" value="<?= htmlspecialchars((string) ($edit['phone'] ?? '')) ?>">

        <label for="address_line">Address</label>
        <input type="text" id="address_line" name="address_line" maxlength="500" value="<?= htmlspecialchars((string) ($edit['address_line'] ?? '')) ?>">

        <label for="city">City</label>
        <input type="text" id="city" name="city" maxlength="120" value="<?= htmlspecialchars((string) ($edit['city'] ?? '')) ?>">

        <label for="notes">Notes</label>
        <textarea id="notes" name="notes" maxlength="4000"><?= htmlspecialchars((string) ($edit['notes'] ?? '')) ?></textarea>

        <button type="submit" class="hof-btn">Save customer</button>
        <a href="<?= htmlspecialchars(hof_admin_url('customers')) ?>" style="margin-left:12px;color:var(--hof-muted);">Back to list</a>
    </form>
<?php else: ?>
    <p style="color:var(--hof-muted);font-size:0.9rem;">Customers are created when shoppers check out. Click <strong>Edit</strong> to update details.</p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
