<?php
// Expects $title and $page.
$user = current_user();
$nav = ['index' => ['index.php', 'Home'], 'menu' => ['menu.php', 'Menu'], 'booking' => ['booking.php', 'Book'], 'events' => ['events.php', 'Events'], 'contact' => ['contact.php', 'Contact']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> | Bat Cave Café</title>
<link rel="icon" type="image/svg+xml" href="<?= base_url('asset/logo-mark.svg') ?>">
<link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
</head>
<body class="page-<?= e($page) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="topbar">
  <a class="brand" href="<?= base_url('index.php') ?>"><?= brand_lockup() ?></a>
  <nav aria-label="Main">
    <?php foreach ($nav as $key => [$href, $label]): ?>
      <a href="<?= base_url($href) ?>"<?= $page === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="account">
    <?php if ($user): ?>
      <?php if (has_role('staff')): ?><a href="<?= base_url('admin/index.php') ?>">Staff area</a><?php endif; ?>
      <a href="<?= base_url('account.php') ?>"<?= $page === 'account' ? ' aria-current="page"' : '' ?>>My orders</a>
      <a class="button ghost" href="<?= base_url('login/logout.php') ?>">Sign out</a>
    <?php else: ?>
      <a class="button" href="<?= base_url('login/login.php') ?>">Sign in</a>
    <?php endif; ?>
  </div>
</header>
<main id="main">
<?php if ($f = flash()): ?><p class="notice <?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></p><?php endif; ?>
