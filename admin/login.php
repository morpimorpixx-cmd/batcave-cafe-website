<?php
// Staff sign-in. There is deliberately no registration here.
require __DIR__ . '/../lib/bootstrap.php';
if (has_role('staff')) redirect('admin/index.php');
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $error = attempt_login($username, (string) ($_POST['password'] ?? ''), true);
    if ($error === '') redirect('admin/index.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Staff sign in | Bat Cave Café</title>
<link rel="icon" type="image/svg+xml" href="<?= base_url('asset/logo-mark.svg') ?>">
<link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body>
<main class="section auth">
  <p class="brand"><?= brand_lockup() ?></p>
  <h1>Staff sign in</h1>
  <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required autocomplete="username" autofocus></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="button" type="submit">Sign in</button>
  </form>
  <p class="muted">No account or forgot your password? Ask the café's super admin.</p>
</main>
</body>
</html>
