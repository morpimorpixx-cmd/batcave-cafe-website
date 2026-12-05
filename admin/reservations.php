<?php
require __DIR__ . '/_layout.php';
$status = $_GET['status'] ?? 'pending';
if (!isset(STATUS_FLOW[$status])) $status = 'all';
handle_record_post('reservation', "reservations.php?status=$status");
$list = $status === 'all' ? rows('SELECT * FROM reservations ORDER BY reservation_date DESC, start_time LIMIT 200')
    : rows('SELECT * FROM reservations WHERE status = ? ORDER BY reservation_date, start_time LIMIT 200', [$status]);
admin_header('Reservations', 'reservations');
status_filter($status);
?>
<div class="table-wrap"><table class="records">
  <thead><tr><th>No.</th><th>When</th><th>Who</th><th>Booking</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($list as $b): ?>
    <tr>
      <td><a href="<?= base_url('receipt.php?type=reservation&id=' . $b['reservation_id']) ?>">#<?= $b['reservation_id'] ?></a></td>
      <td><?= e($b['reservation_date']) ?><br><?= e(substr($b['start_time'], 0, 5)) ?>, <?= (int) $b['duration_hours'] ?> h</td>
      <td><?= e($b['name']) ?><br><span class="muted"><?= e($b['sr_code']) ?> · <?= e($b['contact_no']) ?></span></td>
      <td><?= e($b['room_type']) ?>, <?= (int) $b['pax_count'] ?> people<br><span class="muted"><?= e(implode(', ', json_decode($b['addons'] ?? '[]', true) ?: [])) ?></span></td>
      <td><?= money($b['total_charge']) ?></td>
      <td><?= payment_cell($b, (float) $b['total_charge']) ?></td>
      <td><span class="tag <?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
      <td class="actions"><?= record_actions('reservation', $b['reservation_id'], $b) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8">No <?= $status === 'all' ? '' : e($status) ?> reservations.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php admin_footer();
