<?php
// Public availability only: no names or contact details.
require __DIR__ . '/lib/bootstrap.php';
$GLOBALS['is_api'] = true;
expire_unpaid();
$list = rows("SELECT reservation_date, start_time, duration_hours, room_type, pax_count FROM reservations WHERE status IN ('pending','accepted','completed') AND reservation_date >= CURDATE()");
json_out(['success' => true, 'data' => array_map(fn($r) => [
    'date' => $r['reservation_date'], 'time' => (int) $r['start_time'], 'hours' => (int) $r['duration_hours'],
    'bookType' => $r['room_type'], 'paxCount' => (int) $r['pax_count'],
], $list)]);
