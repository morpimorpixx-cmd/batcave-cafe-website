<?php
require __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hash = row('SELECT password FROM users WHERE id = ?', [$admin['id']])['password'];
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    if (!password_verify($current, $hash)) flash('Current password is wrong.', 'error');
    elseif (strlen($new) < 12 || $new === $current) flash('Use a different password of at least 12 characters.', 'error');
    else {
        q('UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
        session_regenerate_id(true);
        flash('Password changed.');
        redirect('admin/index.php');
    }
    redirect('admin/password.php');
}
admin_header('Change password', 'password');
if ($admin['must_change_password']) echo '<p>Replace your temporary password before you continue.</p>';
?>
<form method="post" class="stack narrow">
  <?= csrf_field() ?>
  <label>Current password <input type="password" name="current_password" required autocomplete="current-password"></label>
  <label>New password (12+ characters) <input type="password" name="new_password" required minlength="12" autocomplete="new-password"></label>
  <button class="button" type="submit">Change password</button>
</form>
<?php admin_footer();
