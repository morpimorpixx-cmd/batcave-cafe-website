<?php
require __DIR__ . '/_layout.php';
if (!has_role('admin')) redirect('admin/orders.php');
// Sales count accepted or completed records whose payment staff confirmed.
$sales = "SELECT created_at, total_amount AS amount FROM orders WHERE payment_status='paid' AND status IN ('accepted','completed')
          UNION ALL SELECT created_at, total_charge FROM reservations WHERE payment_status='paid' AND status IN ('accepted','completed')";
$sum = fn(string $where) => row("SELECT COALESCE(SUM(amount),0) total, COUNT(*) n FROM ($sales) s WHERE $where");
$cards = [
    'Today' => $sum('DATE(created_at) = CURDATE()'),
    'Last 7 days' => $sum('created_at >= CURDATE() - INTERVAL 6 DAY'),
    'Last 30 days' => $sum('created_at >= CURDATE() - INTERVAL 29 DAY'),
];
$daily = rows("SELECT DATE(created_at) d, COUNT(*) n, SUM(amount) total FROM ($sales) s GROUP BY d ORDER BY d DESC LIMIT 14");
$weekly = rows("SELECT DATE(MIN(created_at)) d, COUNT(*) n, SUM(amount) total FROM ($sales) s GROUP BY YEARWEEK(created_at, 1) ORDER BY d DESC LIMIT 8");
$best = [];
foreach (rows("SELECT order_details FROM orders WHERE status IN ('accepted','completed') AND created_at >= CURDATE() - INTERVAL 29 DAY") as $o) {
    foreach (json_decode($o['order_details'], true) ?: [] as $i) $best[$i['name']] = ($best[$i['name']] ?? 0) + (int) $i['qty'];
}
arsort($best);
$low = rows('SELECT name, stock FROM menu_items WHERE stock IS NOT NULL AND stock <= 5 ORDER BY stock');
$waiting = row("SELECT (SELECT COUNT(*) FROM orders WHERE status='pending') o, (SELECT COUNT(*) FROM reservations WHERE status='pending') r, (SELECT COUNT(*) FROM contacts WHERE is_read=0) m");
admin_header('Dashboard', 'index');
?>
<ul class="queue">
  <?php foreach ([['orders.php', $waiting['o'], 'Orders waiting'], ['reservations.php', $waiting['r'], 'Bookings waiting'], ['messages.php', $waiting['m'], 'Unread messages']] as [$href, $n, $label]): ?>
    <li><a href="<?= $href ?>"<?= $n ? ' class="due"' : '' ?>><b><?= (int) $n ?></b> <?= $label ?></a></li>
  <?php endforeach; ?>
</ul>
<h2>Paid sales</h2>
<dl class="stats">
  <?php foreach ($cards as $label => $c): ?><div><dt><?= $label ?></dt><dd><?= money($c['total']) ?></dd><dd class="muted"><?= (int) $c['n'] ?> <?= $c['n'] == 1 ? 'sale' : 'sales' ?></dd></div><?php endforeach; ?>
</dl>
<?php if ($low): ?><p class="notice error">Low stock: <?= e(implode(', ', array_map(fn($l) => "{$l['name']} ({$l['stock']})", $low))) ?></p><?php endif; ?>
<div class="columns">
  <?php foreach (['Daily sales' => $daily, 'Weekly sales' => $weekly] as $label => $list): ?>
  <section><h2><?= $label ?></h2><table>
    <thead><tr><th><?= $label === 'Daily sales' ? 'Day' : 'Week of' ?></th><th>Sales</th><th>Total</th></tr></thead>
    <tbody><?php foreach ($list as $d): ?><tr><td><?= e($d['d']) ?></td><td><?= (int) $d['n'] ?></td><td><?= money($d['total']) ?></td></tr><?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="3">No paid sales yet.</td></tr><?php endif; ?></tbody>
  </table></section>
  <?php endforeach; ?>
  <section><h2>Best sellers, 30 days</h2><table>
    <thead><tr><th>Item</th><th>Sold</th></tr></thead>
    <tbody><?php foreach (array_slice($best, 0, 8, true) as $name => $n): ?><tr><td><?= e($name) ?></td><td><?= $n ?></td></tr><?php endforeach; ?>
    <?php if (!$best): ?><tr><td colspan="2">Nothing sold yet.</td></tr><?php endif; ?></tbody>
  </table></section>
</div>
<?php admin_footer();
