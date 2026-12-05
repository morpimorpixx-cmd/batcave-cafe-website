<?php
require __DIR__ . '/../lib/bootstrap.php';
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $error = attempt_login($username, $password, false);
    if ($error === '') redirect('index.php');
}
$title = 'Sign in'; $page = 'login';
require __DIR__ . '/../partials/header.php';
?>
<div class="section auth">
  <h1>Sign in</h1>
  <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required autocomplete="username" autofocus></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="button" type="submit">Sign in</button>
  </form>
  <p>No account? <a href="registration.php">Create one</a>. Forgot your password? Ask a staff member to reset it.</p>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
