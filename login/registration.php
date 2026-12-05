<?php
require __DIR__ . '/../lib/bootstrap.php';
$errors = [];
$v = ['username' => '', 'email' => '', 'number' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $v['username'])) $errors[] = 'Username: 3 or more letters, numbers, dots, dashes or underscores.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 50) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password needs at least 8 characters.';
    if (!preg_match('/^\d{7,15}$/', $v['number'])) $errors[] = 'Phone number: digits only.';
    if (!$errors && row('SELECT id FROM users WHERE username = ? OR email = ?', [$v['username'], $v['email']])) $errors[] = 'Username or email already exists.';
    if (!$errors) {
        q('INSERT INTO users (username, password, email, number, create_datetime) VALUES (?,?,?,?,NOW())',
            [$v['username'], password_hash($password, PASSWORD_DEFAULT), $v['email'], $v['number']]);
        flash('Account created. Sign in to continue.');
        redirect('login/login.php');
    }
}
$title = 'Create account'; $page = 'login';
require __DIR__ . '/../partials/header.php';
?>
<div class="section auth">
  <h1>Create account</h1>
  <?php foreach ($errors as $err): ?><p class="notice error" role="alert"><?= e($err) ?></p><?php endforeach; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($v['username']) ?>" required autocomplete="username"></label>
    <label>Email <input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email"></label>
    <label>Password (8+ characters) <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label>Phone number <input name="number" value="<?= e($v['number']) ?>" required inputmode="numeric" autocomplete="tel"></label>
    <button class="button" type="submit">Create account</button>
  </form>
  <p>Already registered? <a href="login.php">Sign in</a>.</p>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
