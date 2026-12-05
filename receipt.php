<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
$kind = ($_GET['type'] ?? '') === 'reservation' ? 'reservation' : 'order';
$id = (int) ($_GET['id'] ?? 0);
$r = row("SELECT * FROM {$kind}s WHERE {$kind}_id = ?", [$id]);
if (!$r || (!has_role('staff') && (int) $r['user_id'] !== (int) $user['id'])) { http_response_code(404); exit('Receipt not found.'); }
$title = 'Receipt'; $page = 'account';
require __DIR__ . '/partials/header.php';
$total = $kind === 'order' ? $r['total_amount'] : $r['total_charge'];
?>
<div class="receipt">
  <p>Bat Cave Café</p>
  <h1><?= $kind === 'order' ? 'Queue number' : 'Booking number' ?> <b><?= $id ?></b></h1>
  <p><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span> · <?= e($r['payment_status']) ?></p>
  <table>
    <?php if ($kind === 'order'): foreach (json_decode($r['order_details'], true) ?: [] as $i): ?>
      <tr><td><?= (int) $i['qty'] ?> × <?= e($i['name']) ?></td><td><?= money($i['subtotal']) ?></td></tr>
    <?php endforeach; else: ?>
      <tr><td>Name</td><td><?= e($r['name']) ?></td></tr>
      <tr><td>Date and time</td><td><?= e($r['reservation_date'] . ' ' . substr($r['start_time'], 0, 5)) ?></td></tr>
      <tr><td>Hours / people</td><td><?= (int) $r['duration_hours'] ?> / <?= (int) $r['pax_count'] ?></td></tr>
      <tr><td>Type</td><td><?= e($r['room_type']) ?></td></tr>
      <tr><td>Add-ons</td><td><?= e(implode(', ', json_decode($r['addons'] ?? '[]', true) ?: []) ?: 'None') ?></td></tr>
    <?php endif; ?>
    <tr><th>Total</th><th><?= money($total) ?></th></tr>
    <tr><td><?= e($r['payment_method']) ?></td><td><?= money($r['customer_payment']) ?></td></tr>
    <tr><td>Change</td><td><?= money($r['change_amount']) ?></td></tr>
    <?php if ($r['reference_no']): ?><tr><td>Reference</td><td><?= e($r['reference_no']) ?></td></tr><?php endif; ?>
  </table>
  <p class="no-print"><button class="button" onclick="print()">Print</button> <a href="account.php">My orders</a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
