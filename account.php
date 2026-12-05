<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
expire_unpaid();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'cancel') {
        $kind = ($_POST['kind'] ?? '') === 'order' ? 'order' : 'reservation';
        $id = (int) ($_POST['id'] ?? 0);
        $mine = row("SELECT status FROM {$kind}s WHERE {$kind}_id = ? AND user_id = ?", [$id, $user['id']]);
        $ok = $mine && $mine['status'] === 'pending' && set_status($kind, $id, 'cancelled');
        flash($ok ? 'Cancelled.' : 'That can no longer be cancelled. Ask a staff member.', $ok ? 'ok' : 'error');
    } elseif (($_POST['action'] ?? '') === 'password') {
        $hash = row('SELECT password FROM users WHERE id = ?', [$user['id']])['password'];
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) flash('Current password is wrong.', 'error');
        elseif (strlen($new) < 8) flash('New password needs at least 8 characters.', 'error');
        else {
            q('UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            flash('Password changed.');
        }
    }
    redirect('account.php');
}
$orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY order_id DESC LIMIT 50', [$user['id']]);
$bookings = rows('SELECT * FROM reservations WHERE user_id = ? ORDER BY reservation_id DESC LIMIT 50', [$user['id']]);
$title = 'My orders'; $page = 'account';
require __DIR__ . '/partials/header.php';

function actions(string $kind, int $id, string $status): string {
    $html = '<a href="receipt.php?type=' . $kind . '&amp;id=' . $id . '">Receipt</a>';
    if ($status === 'pending') {
        $html .= ' <form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="cancel">'
            . '<input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="id" value="' . $id . '"><button class="button small ghost">Cancel</button></form>';
    }
    return $html;
}
?>
<div class="section">
  <h1>My orders and bookings</h1>
  <p class="muted">Unpaid requests that staff have not accepted are cancelled automatically: orders after <?= ORDER_EXPIRY_MINUTES ?> minutes, bookings after <?= BOOKING_EXPIRY_HOURS ?> hours.</p>
  <h2><?= icon('orders') ?> Orders</h2>
  <?php if (!$orders): ?><p>No orders yet. <a href="menu.php">Browse the menu</a>.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>No.</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($orders as $o): ?>
      <tr><td><?= $o['order_id'] ?></td><td><?= e($o['order_date']) ?></td><td><?= money($o['total_amount']) ?></td>
        <td><span class="tag <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td><td><?= e($o['payment_status']) ?></td>
        <td class="actions"><?= actions('order', $o['order_id'], $o['status']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <h2><?= icon('reservations') ?> Bookings</h2>
  <?php if (!$bookings): ?><p>No bookings yet. <a href="booking.php">Book the room</a>.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>No.</th><th>When</th><th>Type</th><th>Total</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($bookings as $b): ?>
      <tr><td><?= $b['reservation_id'] ?></td><td><?= e($b['reservation_date'] . ' ' . substr($b['start_time'], 0, 5)) ?></td><td><?= e($b['room_type']) ?></td>
        <td><?= money($b['total_charge']) ?></td><td><span class="tag <?= e($b['status']) ?>"><?= e($b['status']) ?></span></td><td><?= e($b['payment_status']) ?></td>
        <td class="actions"><?= actions('reservation', $b['reservation_id'], $b['status']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <h2>Change password</h2>
  <form method="post" class="stack narrow">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label>Current password <input type="password" name="current_password" required autocomplete="current-password"></label>
    <label>New password (8+ characters) <input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
    <button class="button" type="submit">Change password</button>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
