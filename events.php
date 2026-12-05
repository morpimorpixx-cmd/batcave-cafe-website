<?php
require __DIR__ . '/lib/bootstrap.php';
$title = 'Events'; $page = 'events';
$events = rows('SELECT * FROM events WHERE active = 1 ORDER BY id');
require __DIR__ . '/partials/header.php';
?>
<div class="section prose">
  <h1>Events</h1>
  <?php if (!$events): ?><p>No events scheduled right now. Check back soon.</p><?php endif; ?>
  <?php foreach ($events as $ev): ?>
    <article class="event">
      <h2><?= e($ev['title']) ?></h2>
      <p class="muted"><?= e($ev['schedule']) ?></p>
      <p><?= nl2br(e($ev['description'])) ?></p>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
