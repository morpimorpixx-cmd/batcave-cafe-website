<?php
require __DIR__ . '/lib/bootstrap.php';
$data = api_input();
$user = current_user();

$date = (string) ($data['reservation_date'] ?? '');
$start = (int) ($data['start_hour'] ?? 0);
$hours = (int) ($data['duration_hours'] ?? 0);
$pax = (int) ($data['pax_count'] ?? 0);
$type = (string) ($data['room_type'] ?? '');
$name = trim((string) ($data['name'] ?? ''));
$sr = trim((string) ($data['sr_code'] ?? ''));
$contact = trim((string) ($data['contact_no'] ?? ''));
$addons = array_values(array_intersect(ADDONS, (array) ($data['addons'] ?? [])));

$day = DateTime::createFromFormat('!Y-m-d', $date);
if (!$day || $day->format('Y-m-d') !== $date) fail('Choose a date.');
if ($start < FIRST_HOUR || $start > LAST_HOUR) fail('Choose a time slot.');
if ($hours < 1 || $start + $hours > CLOSING_HOUR) fail('Bookings must end by 1:00 AM.');
if ((clone $day)->modify("+$start hours") <= new DateTime()) fail('That time has already passed.');
if ($day > new DateTime('+1 year')) fail('Bookings open up to one year ahead.');
if (!in_array($type, ['Study', 'Event'], true)) fail('Choose a booking type.');
if ($pax < 1 || $pax > MAX_PAX) fail('Number of people must be 1 to ' . MAX_PAX . '.');
if (!preg_match('/^[\p{L}\s\'.-]{2,100}$/u', $name)) fail('Enter your name using letters only.');
if (!preg_match('/^\d{2}-\d{5}$/', $sr)) fail('SR code must look like 23-12345.');
if (!preg_match('/^09\d{9}$/', $contact)) fail('Contact number must be 11 digits starting with 09.');

$total = booking_total($type, $hours, $pax, count($addons));
[$method, $tendered, $change, $reference] = check_payment($data, $total);

expire_unpaid();
check_limits('reservation', (int) $user['id'], $reference);
// A named lock stops two people taking the last seats at the same moment.
$lock = "batcafe_$date";
if (!row('SELECT GET_LOCK(?, 5) AS ok', [$lock])['ok']) fail('The system is busy. Try again.', 503);
$existing = rows("SELECT start_time, duration_hours, pax_count, room_type FROM reservations WHERE reservation_date = ? AND status IN ('pending','accepted','completed')", [$date]);
for ($h = $start; $h < $start + $hours; $h++) {
    $left = MAX_PAX - pax_taken($existing, $h);
    if ($left < ($type === 'Event' ? MAX_PAX : $pax)) fail('Not enough room in that time slot. Seats left: ' . $left . '.');
}
$stmt = q('INSERT INTO reservations (reservation_date, start_time, duration_hours, pax_count, room_type, total_charge, payment_method, customer_payment, change_amount, name, sr_code, contact_no, addons, reference_no, user_id, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [$date, sprintf('%02d:00:00', $start), $hours, $pax, $type, $total, $method, $tendered, $change, $name, $sr, $contact, json_encode($addons), $reference, $user['id'], date('Y-m-d H:i:s')]);
$id = $stmt->insert_id;
q('SELECT RELEASE_LOCK(?)', [$lock]);
json_out(['success' => true, 'reservation_id' => $id, 'receipt' => base_url("receipt.php?type=reservation&id=$id")]);
