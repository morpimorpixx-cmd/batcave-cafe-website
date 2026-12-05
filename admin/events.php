<?php
require __DIR__ . '/_layout.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!empty($_POST['delete'])) {
        q('DELETE FROM events WHERE id = ?', [$id]);
        flash('Event deleted.');
    } else {
        $t = trim((string) ($_POST['title'] ?? ''));
        $s = trim((string) ($_POST['schedule'] ?? ''));
        $d = trim((string) ($_POST['description'] ?? ''));
        $active = (int) !empty($_POST['active']);
        if ($t === '' || $s === '' || $d === '' || strlen($t) > 120 || strlen($s) > 120) {
            flash('Fill in the title, schedule and description.', 'error');
        } else {
            if ($id) q('UPDATE events SET title=?, schedule=?, description=?, active=? WHERE id=?', [$t, $s, $d, $active, $id]);
            else q('INSERT INTO events (title, schedule, description, active) VALUES (?,?,?,?)', [$t, $s, $d, $active]);
            flash('Event saved.');
        }
    }
    redirect('admin/events.php');
}
function event_form(array $ev): void { ?>
  <form method="post" class="edit-row">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
    <label>Title <input name="title" value="<?= e($ev['title']) ?>" required maxlength="120"></label>
    <label>Schedule <input name="schedule" value="<?= e($ev['schedule']) ?>" required maxlength="120"></label>
    <label class="wide">Description <textarea name="description" rows="2" required><?= e($ev['description']) ?></textarea></label>
    <label class="check"><input type="checkbox" name="active" value="1"<?= $ev['active'] ? ' checked' : '' ?>> Shown on site</label>
    <button class="button small"><?= $ev['id'] ? 'Save' : 'Add event' ?></button>
  </form>
  <?php if ($ev['id']) echo button_form(['id' => $ev['id'], 'delete' => 1], 'Delete', 'ghost', 'Delete this event?');
}
admin_header('Events', 'events');
echo '<details class="adder"><summary class="button">Add an event</summary>';
event_form(['id' => 0, 'title' => '', 'schedule' => '', 'description' => '', 'active' => 1]);
echo '</details>';
foreach (rows('SELECT * FROM events ORDER BY id') as $ev) event_form($ev);
admin_footer();
