<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

hof_session_start();
hof_require_admin();

$pdo = hof_db();
$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$errUser = '';
$errPass = '';
$okUser = '';
$okPass = '';

$st = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE id = ? LIMIT 1');
$st->execute([$adminId]);
$adminRow = $st->fetch(PDO::FETCH_ASSOC);
if (!$adminRow) {
    $_SESSION = [];
    header('Location: ' . hof_admin_url('login'));
    exit;
}

$currentUsername = (string) $adminRow['username'];
$formUsername = $currentUsername;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_username'])) {
        $newUser = trim((string) ($_POST['username'] ?? ''));
        $formUsername = $newUser !== '' ? $newUser : $currentUsername;
        if ($newUser === '') {
            $errUser = 'Enter a username.';
        } elseif (mb_strlen($newUser) > 80) {
            $errUser = 'Username must be at most 80 characters.';
        } elseif (str_contains($newUser, "\0")) {
            $errUser = 'Invalid username.';
        } else {
            $dup = $pdo->prepare('SELECT id FROM admins WHERE username = ? AND id != ? LIMIT 1');
            $dup->execute([$newUser, $adminId]);
            if ($dup->fetch()) {
                $errUser = 'That username is already taken.';
            } else {
                try {
                    $pdo->prepare('UPDATE admins SET username = ? WHERE id = ?')->execute([$newUser, $adminId]);
                    $_SESSION['admin_user'] = $newUser;
                    $currentUsername = $newUser;
                    $okUser = 'Username updated.';
                } catch (Throwable $e) {
                    $errUser = 'Could not update username.';
                }
            }
        }
    } elseif (isset($_POST['save_password'])) {
        $cur = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $again = (string) ($_POST['new_password_confirm'] ?? '');
        if ($cur === '' || $new === '' || $again === '') {
            $errPass = 'Fill in current password, new password, and confirmation.';
        } elseif (!password_verify($cur, (string) $adminRow['password_hash'])) {
            $errPass = 'Current password is incorrect.';
        } elseif ($new !== $again) {
            $errPass = 'New password and confirmation do not match.';
        } elseif (mb_strlen($new) < 8) {
            $errPass = 'New password must be at least 8 characters.';
        } elseif (mb_strlen($new) > 200) {
            $errPass = 'New password is too long.';
        } else {
            try {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$hash, $adminId]);
                $okPass = 'Password updated.';
                $st->execute([$adminId]);
                $adminRow = $st->fetch(PDO::FETCH_ASSOC) ?: $adminRow;
            } catch (Throwable $e) {
                $errPass = 'Could not update password.';
            }
        }
    }
}

$pageTitle = 'Account';
require __DIR__ . '/includes/header.php';
?>

<h1 style="font-family:'Cormorant Garamond',serif;color:var(--hof-gold-bright);margin-bottom:8px;">Account</h1>
<p style="color:var(--hof-muted);margin-bottom:28px;">Signed in as <strong><?= htmlspecialchars($currentUsername) ?></strong></p>

<h2 class="hof-admin-section-title">Username</h2>
<?php if ($okUser !== ''): ?><p class="hof-alert" style="border-color:rgba(34,139,34,.35);background:rgba(34,139,34,.08);"><?= htmlspecialchars($okUser) ?></p><?php endif; ?>
<?php if ($errUser !== ''): ?><p class="hof-alert"><?= htmlspecialchars($errUser) ?></p><?php endif; ?>
<form class="hof-form" method="post" action="<?= htmlspecialchars(hof_admin_url('account')) ?>" style="max-width:420px;margin-bottom:36px;">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required maxlength="80" autocomplete="username" value="<?= htmlspecialchars($formUsername) ?>">

    <button type="submit" name="save_username" value="1" class="hof-btn">Save username</button>
</form>

<h2 class="hof-admin-section-title">Password</h2>
<?php if ($okPass !== ''): ?><p class="hof-alert" style="border-color:rgba(34,139,34,.35);background:rgba(34,139,34,.08);"><?= htmlspecialchars($okPass) ?></p><?php endif; ?>
<?php if ($errPass !== ''): ?><p class="hof-alert"><?= htmlspecialchars($errPass) ?></p><?php endif; ?>
<form class="hof-form" method="post" action="<?= htmlspecialchars(hof_admin_url('account')) ?>" style="max-width:420px;">
    <label for="current_password">Current password</label>
    <input type="password" id="current_password" name="current_password" required autocomplete="current-password" maxlength="200">

    <label for="new_password">New password</label>
    <input type="password" id="new_password" name="new_password" required autocomplete="new-password" minlength="8" maxlength="200">

    <label for="new_password_confirm">Confirm new password</label>
    <input type="password" id="new_password_confirm" name="new_password_confirm" required autocomplete="new-password" minlength="8" maxlength="200">

    <button type="submit" name="save_password" value="1" class="hof-btn">Change password</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
