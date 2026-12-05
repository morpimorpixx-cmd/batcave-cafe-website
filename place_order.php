<?php
require __DIR__ . '/lib/bootstrap.php';
$data = api_input();
$user = current_user();
if (!is_open()) fail(CLOSED_MESSAGE);

$wanted = [];
foreach ((array) ($data['items'] ?? []) as $item) {
    $id = (int) ($item['id'] ?? 0);
    $qty = (int) ($item['qty'] ?? 0);
    if ($id > 0 && $qty > 0) $wanted[$id] = ($wanted[$id] ?? 0) + $qty;
}
if (!$wanted) fail('Your order is empty.');

expire_unpaid();
db()->begin_transaction();
$lines = [];
$total = 0.0;
foreach ($wanted as $id => $qty) {
    $m = row('SELECT * FROM menu_items WHERE id = ? FOR UPDATE', [$id]);
    if (!$m || !$m['available']) fail(($m['name'] ?? 'An item') . ' is sold out.');
    if ($qty > 50) fail('Maximum 50 of one item per order.');
    if ($m['stock'] !== null) {
        if ($qty > $m['stock']) fail('Only ' . $m['stock'] . ' left of ' . $m['name'] . '.');
        q('UPDATE menu_items SET stock = stock - ? WHERE id = ?', [$qty, $id]);
    }
    $sub = round($m['price'] * $qty, 2);
    $total += $sub;
    $lines[] = ['id' => $id, 'name' => $m['name'], 'qty' => $qty, 'price' => (float) $m['price'], 'subtotal' => number_format($sub, 2, '.', '')];
}
[$method, $tendered, $change, $reference] = check_payment($data, $total);

check_limits('order', (int) $user['id'], $reference);
$stmt = q('INSERT INTO orders (total_amount, payment_method, customer_payment, change_amount, order_details, reference_no, user_id, created_at) VALUES (?,?,?,?,?,?,?,?)',
    [$total, $method, $tendered, $change, json_encode($lines), $reference, $user['id'], date('Y-m-d H:i:s')]);
$orderId = $stmt->insert_id;
db()->commit();
json_out(['success' => true, 'order_id' => $orderId, 'receipt' => base_url("receipt.php?type=order&id=$orderId")]);
