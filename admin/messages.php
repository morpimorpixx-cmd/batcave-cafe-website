<?php
require __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    q('UPDATE contacts SET is_read = ? WHERE id = ?', [(int) !empty($_POST['read']), (int) ($_POST['id'] ?? 0)]);
    redirect('admin/messages.php');
}
$list = rows('SELECT * FROM contacts ORDER BY is_read, submitted_at DESC LIMIT 200');
admin_header('Messages', 'messages');
if (!$list) echo '<p>No messages yet.</p>';
foreach ($list as $m): ?>
  <article class="message<?= $m['is_read'] ? ' read' : '' ?>">
    <h2><?= e($m['name']) ?></h2>
    <p class="muted"><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> · <?= e($m['submitted_at']) ?></p>
    <p><?= nl2br(e($m['message'])) ?></p>
    <?= button_form(['id' => $m['id'], 'read' => $m['is_read'] ? 0 : 1], $m['is_read'] ? 'Mark unread' : 'Mark read') ?>
  </article>
<?php endforeach;
admin_footer();
