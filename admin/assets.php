<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/format.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $did = (int) $_POST['delete_id'];
        if ($did > 0) {
            $pdo->prepare('DELETE FROM company_assets WHERE id = ?')->execute([$did]);
            $msg = 'Asset removed from register.';
        }
    } elseif (isset($_POST['save'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $tag = trim((string) ($_POST['asset_tag'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $purchase = trim((string) ($_POST['purchase_price'] ?? ''));
        $current = trim((string) ($_POST['current_value'] ?? ''));
        $acquired = trim((string) ($_POST['acquired_date'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'active'));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $imagePath = trim((string) ($_POST['image_path'] ?? ''));

        if ($tag === '' || $name === '') {
            $err = 'Asset tag and name are required.';
        } else {
            $pc = $purchase !== '' ? hof_parse_rand_to_cents($purchase) : null;
            $cv = $current !== '' ? hof_parse_rand_to_cents($current) : null;
            try {
                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE company_assets SET asset_tag=?, name=?, category=?, location=?, purchase_price_cents=?, current_value_cents=?, acquired_date=?, status=?, notes=?, image_path=?, updated_at=NOW() WHERE id=?'
                    )->execute([
                        $tag,
                        $name,
                        $category !== '' ? $category : null,
                        $location !== '' ? $location : null,
                        $pc,
                        $cv,
                        $acquired !== '' ? $acquired : null,
                        $status,
                        $notes !== '' ? $notes : null,
                        $imagePath !== '' ? $imagePath : null,
                        $id,
                    ]);
                    $msg = 'Asset updated.';
                } else {
                    $pdo->prepare(
                        'INSERT INTO company_assets (asset_tag, name, category, location, purchase_price_cents, current_value_cents, acquired_date, status, notes, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([
                        $tag,
                        $name,
                        $category !== '' ? $category : null,
                        $location !== '' ? $location : null,
                        $pc,
                        $cv,
                        $acquired !== '' ? $acquired : null,
                        $status,
                        $notes !== '' ? $notes : null,
                        $imagePath !== '' ? $imagePath : null,
                    ]);
                    $msg = 'Asset registered.';
                }
            } catch (Throwable $e) {
                $err = 'Could not save (duplicate tag?).';
            }
        }
    }
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM company_assets WHERE id = ?');
    $st->execute([$editId]);
    $edit = $st->fetch(PDO::FETCH_ASSOC);
}

$assets = $pdo->query('SELECT * FROM company_assets ORDER BY asset_tag ASC')->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Assets register';
require __DIR__ . '/includes/header.php';
?>

<?php if ($msg !== ''): ?><p class="hof-alert ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="hof-alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin-bottom:16px;">Company assets</h1>

<div style="overflow-x:auto;margin-bottom:32px;">
    <table class="hof-table">
        <thead>
            <tr>
                <th>Tag</th>
                <th>Name</th>
                <th>Category</th>
                <th>Location</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assets as $a): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $a['asset_tag']) ?></td>
                    <td><?= htmlspecialchars((string) $a['name']) ?></td>
                    <td><?= htmlspecialchars((string) ($a['category'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($a['location'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) $a['status']) ?></td>
                    <td>
                        <a href="<?= htmlspecialchars(hof_admin_url('assets', ['edit' => (int) $a['id']])) ?>">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Remove this asset from the register?');">
                            <input type="hidden" name="delete_id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="hof-btn-ghost" style="padding:6px 12px;font-size:0.7rem;margin-left:8px;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2 class="hof-admin-section-title"><?= $edit ? 'Edit asset' : 'Register asset' ?></h2>
<form class="hof-form" method="post" action="<?= htmlspecialchars(hof_admin_url('assets')) ?>">
    <input type="hidden" name="save" value="1">
    <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">

    <label for="asset_tag">Asset tag *</label>
    <input type="text" id="asset_tag" name="asset_tag" required maxlength="80" value="<?= htmlspecialchars((string) ($edit['asset_tag'] ?? '')) ?>">

    <label for="name">Name *</label>
    <input type="text" id="name" name="name" required maxlength="200" value="<?= htmlspecialchars((string) ($edit['name'] ?? '')) ?>">

    <label for="category">Category</label>
    <input type="text" id="category" name="category" maxlength="120" placeholder="e.g. Vehicle, Equipment" value="<?= htmlspecialchars((string) ($edit['category'] ?? '')) ?>">

    <label for="location">Location</label>
    <input type="text" id="location" name="location" maxlength="200" value="<?= htmlspecialchars((string) ($edit['location'] ?? '')) ?>">

    <label for="purchase_price">Purchase price</label>
    <input type="text" id="purchase_price" name="purchase_price" placeholder="R0" value="<?= $edit && $edit['purchase_price_cents'] !== null ? htmlspecialchars(hof_format_rand((int) $edit['purchase_price_cents'])) : '' ?>">

    <label for="current_value">Current value</label>
    <input type="text" id="current_value" name="current_value" value="<?= $edit && $edit['current_value_cents'] !== null ? htmlspecialchars(hof_format_rand((int) $edit['current_value_cents'])) : '' ?>">

    <label for="acquired_date">Acquired date</label>
    <input type="text" id="acquired_date" name="acquired_date" placeholder="YYYY-MM-DD" value="<?= htmlspecialchars((string) ($edit['acquired_date'] ?? '')) ?>">

    <label for="status">Status</label>
    <select id="status" name="status">
        <?php foreach (['active', 'retired', 'sold', 'lost'] as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= ($edit['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="image_path">Image path (optional)</label>
    <input type="text" id="image_path" name="image_path" maxlength="500" value="<?= htmlspecialchars((string) ($edit['image_path'] ?? '')) ?>">

    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" maxlength="4000"><?= htmlspecialchars((string) ($edit['notes'] ?? '')) ?></textarea>

    <button type="submit" class="hof-btn"><?= $edit ? 'Update' : 'Register' ?></button>
    <?php if ($edit): ?>
        <a href="<?= htmlspecialchars(hof_admin_url('assets')) ?>" style="margin-left:12px;color:var(--hof-muted);">Cancel</a>
    <?php endif; ?>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
