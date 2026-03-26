<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/routes.php';
require_once dirname(__DIR__) . '/includes/brand.php';
require_once dirname(__DIR__) . '/includes/fontawesome.php';

hof_session_start();

if (hof_is_admin()) {
    header('Location: ' . hof_admin_url('dashboard'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');

    try {
        $pdo = hof_db();
        $stmt = $pdo->prepare('SELECT id, password_hash FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$user]);
        $row = $stmt->fetch();
        if ($row && password_verify($pass, $row['password_hash'])) {
            $_SESSION['admin_id'] = (int) $row['id'];
            $_SESSION['admin_user'] = $user;
            header('Location: ' . hof_admin_url('dashboard'));
            exit;
        }
    } catch (Throwable $e) {
        $error = 'Database error. Run install.php first.';
    }

    if ($error === '') {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover, user-scalable=no">
<title>Admin Login — House of Flo</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<?php hof_fontawesome_link(); ?>
<link rel="icon" href="<?= htmlspecialchars(hof_favicon_src()) ?>" type="image/png">
<link rel="shortcut icon" href="<?= htmlspecialchars(hof_favicon_src()) ?>" type="image/png">
</head>
<body class="hof-admin">
<div class="hof-admin-wrap">
    <div class="hof-login-box">
        <p class="hof-login-logo-wrap">
            <span class="hof-admin-logo-link hof-logo-with-mark hof-login-logo-mark">
                <img src="<?= htmlspecialchars(hof_logo_src()) ?>" alt="" class="hof-admin-logo-img" width="240" height="67" decoding="async">
                <span class="hof-logo-text hof-admin-logo-text">
                    <span class="hof-logo-text-main">House of Flo</span>
                    <span class="hof-logo-text-sub">Admin</span>
                </span>
            </span>
        </p>
        <h1>Admin Login</h1>
        <?php if ($error !== ''): ?>
            <p class="hof-alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form class="hof-form" method="post" action="<?= htmlspecialchars(hof_admin_url('login')) ?>">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autocomplete="username" maxlength="80">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <button type="submit" class="hof-btn"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>Sign in</button>
        </form>
        <p style="margin-top:20px;font-size:0.8rem;color:var(--hof-muted);">
            <a href="<?= htmlspecialchars(hof_url('home')) ?>" class="hof-admin-bar-accent"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to site</a>
        </p>
    </div>
</div>
</body>
</html>
