<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/site_settings.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_contact'])) {
    $address = trim((string) ($_POST['contact_address'] ?? ''));
    $phones = trim((string) ($_POST['contact_phones'] ?? ''));
    $email = trim((string) ($_POST['contact_email'] ?? ''));
    $bankAccName = trim((string) ($_POST['banking_account_name'] ?? ''));
    $bankName = trim((string) ($_POST['banking_bank'] ?? ''));
    $bankAccNum = trim((string) ($_POST['banking_account_number'] ?? ''));
    $bankBranch = trim((string) ($_POST['banking_branch_code'] ?? ''));
    $ordersWa = trim((string) ($_POST['orders_whatsapp_phone'] ?? ''));
    $ordersStoreEmail = trim((string) ($_POST['orders_store_email'] ?? ''));
    $facebookUrl = trim((string) ($_POST['facebook_url'] ?? ''));

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid email address.';
    } elseif ($ordersStoreEmail !== '' && !filter_var($ordersStoreEmail, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid store orders email or leave it blank.';
    } elseif ($facebookUrl !== '' && !filter_var($facebookUrl, FILTER_VALIDATE_URL)) {
        $err = 'Please enter a valid Facebook URL or leave it blank.';
    } else {
        try {
            $up = $pdo->prepare(
                'INSERT INTO site_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()'
            );
            $up->execute(['contact_address', $address]);
            $up->execute(['contact_phones', $phones]);
            $up->execute(['contact_email', $email]);
            $up->execute(['banking_account_name', $bankAccName]);
            $up->execute(['banking_bank', $bankName]);
            $up->execute(['banking_account_number', $bankAccNum]);
            $up->execute(['banking_branch_code', $bankBranch]);
            $up->execute(['orders_whatsapp_phone', $ordersWa]);
            $up->execute(['orders_store_email', $ordersStoreEmail]);
            $up->execute(['facebook_url', $facebookUrl]);
            $msg = 'Contact details saved.';
        } catch (Throwable $e) {
            $err = 'Could not save. Re-run install.php if the database is outdated.';
        }
    }
}

$settings = hof_site_settings_load($pdo);

$pageTitle = 'Contact & business details';
require __DIR__ . '/includes/header.php';
?>

<?php if ($msg !== ''): ?><p class="hof-alert ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="hof-alert"><?= htmlspecialchars($err) ?></p><?php endif; ?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin-bottom:8px;">Contact &amp; business details</h1>
<p style="color:var(--hof-muted);margin-bottom:24px;">Address, phone, email, and Facebook are shown on the public site (contact section and footer); address and email also appear on printed invoices. The <strong>email</strong> is used as the <strong>From</strong> address for outgoing mail (configure PHP <code>mail()</code> on the server). Banking details appear on invoices only. The WhatsApp number below is for customer checkout. <strong>Store orders email</strong> (below) is the only address that receives “new order” notifications from the website.</p>

<form class="hof-form" method="post" action="<?= htmlspecialchars(hof_admin_url('contact')) ?>" style="max-width:560px;">
    <input type="hidden" name="save_contact" value="1">

    <label for="contact_address">Address</label>
    <textarea id="contact_address" name="contact_address" rows="3" maxlength="1000"><?= htmlspecialchars(hof_site_setting($settings, 'contact_address')) ?></textarea>

    <label for="contact_phones">Phone numbers</label>
    <input type="text" id="contact_phones" name="contact_phones" maxlength="500" placeholder="e.g. 082 589 8728 / 073 294 0080" value="<?= htmlspecialchars(hof_site_setting($settings, 'contact_phones')) ?>">
    <p style="font-size:0.8rem;color:var(--hof-muted);margin-top:-4px;margin-bottom:12px;">Separate with <code>/</code> or commas. Shown as clickable call links on the site.</p>

    <label for="contact_email">Email</label>
    <input type="email" id="contact_email" name="contact_email" maxlength="180" value="<?= htmlspecialchars(hof_site_setting($settings, 'contact_email')) ?>">

    <label for="orders_store_email">Store email — new web orders</label>
    <input type="email" id="orders_store_email" name="orders_store_email" maxlength="180" placeholder="orders@example.com" value="<?= htmlspecialchars(hof_site_setting($settings, 'orders_store_email')) ?>">
    <p style="font-size:0.8rem;color:var(--hof-muted);margin-top:-4px;margin-bottom:12px;">When someone checks out on the site, this inbox gets a notification (separate from the customer confirmation). Edit only here — not in code.</p>

    <label for="orders_whatsapp_phone">WhatsApp — new web orders</label>
    <input type="text" id="orders_whatsapp_phone" name="orders_whatsapp_phone" maxlength="40" placeholder="0818198122" value="<?= htmlspecialchars(hof_site_setting($settings, 'orders_whatsapp_phone')) ?>">
    <p style="font-size:0.8rem;color:var(--hof-muted);margin-top:-4px;margin-bottom:12px;">After checkout, customers get a button (and a new tab) to message this number with order details. Leave blank to use <strong>0818198122</strong>.</p>

    <label for="facebook_url">Facebook page URL</label>
    <input type="url" id="facebook_url" name="facebook_url" maxlength="500" placeholder="https://www.facebook.com/…" value="<?= htmlspecialchars(hof_site_setting($settings, 'facebook_url')) ?>">
    <p style="font-size:0.8rem;color:var(--hof-muted);margin-top:-4px;margin-bottom:12px;">Shown in the site footer and on the contact page. Leave blank to hide.</p>

    <h2 class="hof-admin-section-title" style="margin-top:28px;">Banking (invoices)</h2>
    <p style="font-size:0.85rem;color:var(--hof-muted);margin:-8px 0 16px;">Shown on printed and on-screen invoices together with the customer’s <strong>Order ID</strong> (or invoice number for manual invoices) as the payment reference.</p>

    <label for="banking_account_name">Account name</label>
    <input type="text" id="banking_account_name" name="banking_account_name" maxlength="200" value="<?= htmlspecialchars(hof_site_setting($settings, 'banking_account_name')) ?>">

    <label for="banking_bank">Bank</label>
    <input type="text" id="banking_bank" name="banking_bank" maxlength="120" value="<?= htmlspecialchars(hof_site_setting($settings, 'banking_bank')) ?>">

    <label for="banking_account_number">Account number</label>
    <input type="text" id="banking_account_number" name="banking_account_number" maxlength="64" inputmode="numeric" autocomplete="off" value="<?= htmlspecialchars(hof_site_setting($settings, 'banking_account_number')) ?>">

    <label for="banking_branch_code">Branch code</label>
    <input type="text" id="banking_branch_code" name="banking_branch_code" maxlength="32" value="<?= htmlspecialchars(hof_site_setting($settings, 'banking_branch_code')) ?>">

    <button type="submit" class="hof-btn">Save contact details</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
