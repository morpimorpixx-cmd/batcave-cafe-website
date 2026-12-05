<?php
require __DIR__ . '/_layout.php';
$status = $_GET['status'] ?? 'pending';
if (!isset(STATUS_FLOW[$status])) $status = 'all';
handle_record_post('order', "orders.php?status=$status");
$list = $status === 'all' ? rows('SELECT o.*, u.username FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY order_id DESC LIMIT 200')
    : rows('SELECT o.*, u.username FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE status = ? ORDER BY order_id DESC LIMIT 200', [$status]);
admin_header('Orders', 'orders');
status_filter($status);
?>
<div class="table-wrap"><table class="records">
  <thead><tr><th>No.</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($list as $o): ?>
    <tr>
      <td><a href="<?= base_url('receipt.php?type=order&id=' . $o['order_id']) ?>">#<?= $o['order_id'] ?></a></td>
      <td><?= e($o['username'] ?? 'Not recorded') ?><br><span class="muted"><?= e($o['created_at']) ?></span></td>
      <td><?php foreach (json_decode($o['order_details'], true) ?: [] as $i) echo (int) $i['qty'] . ' × ' . e($i['name']) . '<br>'; ?></td>
      <td><?= money($o['total_amount']) ?></td>
      <td><?= payment_cell($o, (float) $o['total_amount']) ?></td>
      <td><span class="tag <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
      <td class="actions"><?= record_actions('order', $o['order_id'], $o) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="7">No <?= $status === 'all' ? '' : e($status) ?> orders.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php if ($status === 'pending'): ?><script>setTimeout(() => location.reload(), 30000);</script><?php endif; ?>
<?php admin_footer();
