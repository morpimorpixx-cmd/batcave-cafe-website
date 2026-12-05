<?php
require __DIR__ . '/lib/bootstrap.php';
$title = 'Contact'; $page = 'contact';
$name = $email = $message = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if (!preg_match('/^[\p{L}\s\'.-]{2,100}$/u', $name)) $errors['name'] = 'Enter your name using letters only.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -10) !== '@gmail.com') $errors['email'] = 'Enter a valid @gmail.com address.';
    if ($message === '' || str_word_count($message) > 500 || strlen($message) > 5000) $errors['message'] = 'Write a message of up to 500 words.';
    if (!$errors) {
        q('INSERT INTO contacts (name, email, message) VALUES (?,?,?)', [$name, $email, $message]);
        flash('Thank you. Your message was sent.');
        redirect('contact.php');
    }
}
require __DIR__ . '/partials/header.php';
?>
<div class="section">
  <h1>Contact us</h1>
  <div class="order-layout">
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Full name <input name="name" value="<?= e($name) ?>" required></label>
      <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
      <label>Gmail address <input type="email" name="email" value="<?= e($email) ?>" required></label>
      <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
      <label>Message <textarea name="message" rows="7" required><?= e($message) ?></textarea></label>
      <?php if (isset($errors['message'])): ?><p class="field-error"><?= e($errors['message']) ?></p><?php endif; ?>
      <button class="button" type="submit">Send message</button>
    </form>
    <aside class="panel">
      <h2>Reach us</h2>
      <p>Batangas State University, Malvar Campus</p>
      <p>+63 912 345 6789<br>batcavecafe@bsu.edu.ph</p>
      <h2><?= icon('clock') ?> Hours</h2>
      <p>Daily: 1:00 PM to 1:00 AM</p>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
