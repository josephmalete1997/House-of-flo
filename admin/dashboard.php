<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();

$stats = [
    'products' => 0,
    'orders' => 0,
    'customers' => 0,
    'invoices' => 0,
    'assets' => 0,
];
try {
    $stats['products'] = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $stats['orders'] = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stats['customers'] = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $stats['invoices'] = (int) $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
    $stats['assets'] = (int) $pdo->query('SELECT COUNT(*) FROM company_assets')->fetchColumn();
} catch (Throwable $e) {
    // tables may be missing until install is re-run
}

$saveMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_home'])) {
    $homeTitle = trim((string) ($_POST['home_title'] ?? ''));
    $homeBody = trim((string) ($_POST['home_body'] ?? ''));
    if ($homeTitle !== '') {
        $up = $pdo->prepare(
            'UPDATE site_pages SET title = ?, body = ?, updated_at = NOW() WHERE slug = ?'
        );
        $up->execute([$homeTitle, $homeBody, 'home']);
        $saveMsg = 'Home page updated.';
    }
}

$homeTitle = '';
$homeBody = '';
try {
    $st = $pdo->prepare('SELECT title, body FROM site_pages WHERE slug = ?');
    $st->execute(['home']);
    $h = $st->fetch();
    if ($h) {
        $homeTitle = (string) $h['title'];
        $homeBody = (string) ($h['body'] ?? '');
    }
} catch (Throwable $e) {
    // ignore
}

$enquiries = [];
try {
    $enquiries = $pdo->query(
        'SELECT id, name, email, phone, message, created_at FROM enquiries ORDER BY id DESC LIMIT 50'
    )->fetchAll();
} catch (Throwable $e) {
    $enquiries = [];
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin-bottom:8px;">Dashboard</h1>
<p style="color:var(--hof-muted);margin-bottom:24px;">House of Flo — store, sales, and content. <a href="<?= htmlspecialchars(hof_admin_url('contact')) ?>">Edit address, phone &amp; email</a> for the public site and invoices.</p>

<div class="hof-admin-stats">
    <a class="hof-admin-stat" href="<?= htmlspecialchars(hof_admin_url('products')) ?>"><strong><?= $stats['products'] ?></strong><span>Products</span></a>
    <a class="hof-admin-stat" href="<?= htmlspecialchars(hof_admin_url('orders')) ?>"><strong><?= $stats['orders'] ?></strong><span>Orders</span></a>
    <a class="hof-admin-stat" href="<?= htmlspecialchars(hof_admin_url('customers')) ?>"><strong><?= $stats['customers'] ?></strong><span>Customers</span></a>
    <a class="hof-admin-stat" href="<?= htmlspecialchars(hof_admin_url('invoices')) ?>"><strong><?= $stats['invoices'] ?></strong><span>Invoices</span></a>
    <a class="hof-admin-stat" href="<?= htmlspecialchars(hof_admin_url('assets')) ?>"><strong><?= $stats['assets'] ?></strong><span>Assets</span></a>
</div>

<?php if ($saveMsg !== ''): ?>
    <p class="hof-alert ok"><?= htmlspecialchars($saveMsg) ?></p>
<?php endif; ?>

<section style="margin-bottom:28px;">
    <h2 class="hof-admin-section-title">Home page</h2>
    <form class="hof-form" method="post" action="<?= htmlspecialchars(hof_admin_url('dashboard')) ?>">
        <input type="hidden" name="save_home" value="1">
        <label for="home_title">Title</label>
        <input type="text" id="home_title" name="home_title" value="<?= htmlspecialchars($homeTitle) ?>" required maxlength="200" style="max-width:100%;">

        <label for="home_body">Body</label>
        <textarea id="home_body" name="home_body" maxlength="8000" style="max-width:100%;"><?= htmlspecialchars($homeBody) ?></textarea>

        <button type="submit" class="hof-btn">Save home page</button>
    </form>
</section>

<section>
    <h2 class="hof-admin-section-title">Recent enquiries</h2>
    <?php if ($enquiries === []): ?>
        <p style="color:var(--hof-muted);">No messages yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="hof-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enquiries as $e): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $e['created_at']) ?></td>
                            <td><?= htmlspecialchars((string) $e['name']) ?></td>
                            <td><?= htmlspecialchars((string) $e['email']) ?></td>
                            <td><?= htmlspecialchars((string) ($e['phone'] ?? '')) ?></td>
                            <td><?= htmlspecialchars(mb_substr((string) ($e['message'] ?? ''), 0, 120)) ?><?= mb_strlen((string) ($e['message'] ?? '')) > 120 ? '…' : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
