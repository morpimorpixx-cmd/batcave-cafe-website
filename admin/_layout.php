<?php
require_once __DIR__ . '/../lib/bootstrap.php';
$admin = require_role('staff');
if ($_SERVER['REQUEST_METHOD'] === 'POST') require_csrf();
expire_unpaid();

function admin_header(string $title, string $current): void {
    $pending = row("SELECT (SELECT COUNT(*) FROM orders WHERE status='pending') o, (SELECT COUNT(*) FROM reservations WHERE status='pending') r, (SELECT COUNT(*) FROM contacts WHERE is_read=0) m");
    $user = current_user();
    $manager = has_role('admin');
    $groups = [
        'Counter' => ['orders' => ['Orders', $pending['o']], 'reservations' => ['Reservations', $pending['r']], 'messages' => ['Messages', $pending['m']]],
        'Café' => ['menu' => [$manager ? 'Menu and stock' : 'Stock', 0]] + ($manager ? ['events' => ['Events', 0]] : []),
    ];
    if ($manager) $groups = ['Overview' => ['index' => ['Dashboard', 0]]] + $groups + ['Access' => ['users' => ['Users', 0]]];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Bat Cave admin</title>
<link rel="icon" type="image/svg+xml" href="<?= base_url('asset/logo-mark.svg') ?>">
<link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/admin.css') ?>">
</head>
<body class="admin">
<a class="skip" href="#main">Skip to content</a>
<aside class="sidebar">
  <div class="side-head">
    <a class="brand" href="<?= $manager ? 'index.php' : 'orders.php' ?>"><?= brand_lockup() ?></a>
    <button type="button" class="button ghost small side-toggle" aria-expanded="false" aria-controls="side-body">Menu<?php if ($waiting = $pending['o'] + $pending['r'] + $pending['m']): ?> <span class="badge"><?= (int) $waiting ?></span><?php endif; ?></button>
  </div>
  <div class="side-body" id="side-body">
    <nav aria-label="Admin">
      <?php foreach ($groups as $group => $links): ?>
        <p class="side-group"><?= e($group) ?></p>
        <ul>
          <?php foreach ($links as $key => [$label, $count]): ?>
            <li><a href="<?= $key ?>.php"<?= $key === $current ? ' aria-current="page"' : '' ?>><?= icon($key === 'index' ? 'dashboard' : $key) ?><span><?= e($label) ?></span><?php if ($count): ?> <span class="badge"><?= (int) $count ?></span><?php endif; ?></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </nav>
    <div class="side-user">
      <p><b><?= e($user['username']) ?></b><span><?= e(ROLE_NAMES[$user['role']]) ?></span></p>
      <a href="password.php"<?= $current === 'password' ? ' aria-current="page"' : '' ?>>Change password</a>
      <a href="<?= base_url('index.php') ?>">View site</a>
      <a class="button ghost small" href="<?= base_url('login/logout.php') ?>"><?= icon('signout') ?> Sign out</a>
    </div>
  </div>
</aside>
<main id="main"><div class="page">
<h1><?= e($title) ?></h1>
<?php if ($f = flash()): ?><p class="notice <?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></p><?php endif;
}
function admin_footer(): void { ?>
</div></main>
<script>
const toggle = document.querySelector('.side-toggle');
toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', toggle.getAttribute('aria-expanded') !== 'true'));
// Column names for the stacked table layout on phones.
for (const table of document.querySelectorAll('table.records')) {
  const heads = [...table.tHead.rows[0].cells].map(th => th.textContent);
  for (const tr of table.tBodies[0].rows) [...tr.cells].forEach((td, i) => { if (td.colSpan === 1) td.dataset.label = heads[i]; });
}
</script>
</body></html>
<?php }

// One-button POST form.
function button_form(array $fields, string $label, string $class = 'ghost', string $confirm = ''): string {
    $html = '<form method="post" class="inline"' . ($confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) $html .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $html . '<button class="button small ' . $class . '">' . e($label) . '</button></form>';
}

// Status and payment handling shared by the orders and reservations screens.
function handle_record_post(string $kind, string $return): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $id = (int) ($_POST['id'] ?? 0);
    $label = ucfirst($kind) . " #$id";
    if (isset($_POST['to'])) {
        $ok = set_status($kind, $id, (string) $_POST['to']);
        flash($ok ? "$label is now {$_POST['to']}." : "$label could not be changed. Reload and check its status.", $ok ? 'ok' : 'error');
    } elseif (isset($_POST['payment']) && in_array($_POST['payment'], has_role('admin') ? ['paid', 'unpaid', 'refunded'] : ['paid'], true)) {
        q("UPDATE {$kind}s SET payment_status = ? WHERE {$kind}_id = ?", [$_POST['payment'], $id]);
        flash("$label marked {$_POST['payment']}.");
    }
    redirect("admin/$return");
}

function record_actions(string $kind, int $id, array $r): string {
    $labels = ['accepted' => 'Accept', 'rejected' => 'Reject', 'completed' => 'Complete', 'cancelled' => 'Cancel'];
    $html = '';
    foreach (STATUS_FLOW[$r['status']] ?? [] as $to) {
        if ($r['status'] === 'pending' && $to === 'cancelled') continue;
        $danger = in_array($to, ['rejected', 'cancelled'], true);
        $html .= button_form(['id' => $id, 'to' => $to], $labels[$to], $danger ? 'ghost' : '', $danger ? "$labels[$to] #$id?" : '');
    }
    if ($r['payment_status'] === 'unpaid' && !in_array($r['status'], ['rejected', 'cancelled'], true)) $html .= button_form(['id' => $id, 'payment' => 'paid'], 'Mark paid');
    if ($r['payment_status'] === 'paid' && has_role('admin')) {
        $void = in_array($r['status'], ['rejected', 'cancelled'], true);
        $next = $void ? 'refunded' : 'unpaid';
        $html .= button_form(['id' => $id, 'payment' => $next], $void ? 'Mark refunded' : 'Undo paid', 'ghost', "Mark #$id $next?");
    }
    return $html;
}

function status_filter(string $current): void {
    echo '<nav class="tabs" aria-label="Filter by status">';
    foreach (['pending', 'accepted', 'completed', 'rejected', 'cancelled', 'all'] as $s) {
        echo '<a href="?status=' . $s . '"' . ($s === $current ? ' aria-current="true"' : '') . '>' . ucfirst($s) . '</a>';
    }
    echo '</nav>';
}

function payment_cell(array $r, float $total): string {
    $html = e($r['payment_method']) . ' · <b>' . e($r['payment_status']) . '</b>';
    if ($r['reference_no']) $html .= '<br>Ref ' . e($r['reference_no']);
    if ($r['payment_method'] === 'Cash') $html .= '<br>Tendered ' . money($r['customer_payment']);
    if ($r['customer_payment'] < $total) $html .= '<br><span class="field-error">Short by ' . money($total - $r['customer_payment']) . '</span>';
    return $html;
}
