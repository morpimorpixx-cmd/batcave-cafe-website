<?php
// Business rules. The browser only previews these; the server decides.
const MAX_PAX = 20;
const FIRST_HOUR = 13;      // 1 PM
const LAST_HOUR = 24;       // midnight start
const CLOSING_HOUR = 25;    // 1 AM
const STUDY_RATE = 20;      // per person per hour
const ADDON_RATE = 150;     // per add-on per hour
const EVENT_RATE_SHORT = 400;
const EVENT_RATE_LONG = 300;
const ADDONS = ['Projector', 'Mic/Speaker'];
const PAYMENT_METHODS = ['Cash', 'GCash', 'Card'];
const CATEGORIES = ['hot' => 'Hot drinks', 'iced' => 'Iced drinks', 'pastries' => 'Pastries', 'snacks' => 'Snacks'];

// Allowed status changes, shared by orders and reservations.
const STATUS_FLOW = [
    'pending'   => ['accepted', 'rejected', 'cancelled'],
    'accepted'  => ['completed', 'cancelled'],
    'completed' => [],
    'rejected'  => [],
    'cancelled' => [],
];

function booking_total(string $type, int $hours, int $pax, int $addonCount): float {
    $base = $type === 'Event'
        ? ($hours < 2 ? EVENT_RATE_SHORT : EVENT_RATE_LONG) * $hours
        : $pax * STUDY_RATE * $hours;
    return (float) ($base + $addonCount * ADDON_RATE * $hours);
}

// Seats already taken in one hour of one date. An event takes the whole room.
function pax_taken(array $bookings, int $hour): int {
    $taken = 0;
    foreach ($bookings as $b) {
        $start = (int) substr($b['start_time'], 0, 2);
        if ($hour >= $start && $hour < $start + (int) $b['duration_hours']) {
            $taken += $b['room_type'] === 'Event' ? MAX_PAX : (int) $b['pax_count'];
        }
    }
    return min(MAX_PAX, $taken);
}

// Validates payment details and returns [method, tendered, change, reference].
function check_payment(array $data, float $total): array {
    $method = (string) ($data['payment_method'] ?? '');
    if (!in_array($method, PAYMENT_METHODS, true)) fail('Choose a payment method.');
    if ($method === 'Cash') {
        $tendered = round((float) ($data['customer_payment'] ?? 0), 2);
        if ($tendered < $total) fail('Cash amount is less than the total of ' . money($total) . '.');
        if ($tendered > 100000) fail('Cash amount is too large.');
        return [$method, $tendered, round($tendered - $total, 2), null];
    }
    $reference = trim((string) ($data['reference_no'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9-]{6,40}$/', $reference)) fail('Enter the reference number from your ' . $method . ' payment.');
    return [$method, $total, 0.0, $reference];
}

// Changes status and returns stock when an order is rejected or cancelled.
function set_status(string $kind, int $id, string $to, bool $onlyUnpaid = false): bool {
    [$table, $key] = $kind === 'order' ? ['orders', 'order_id'] : ['reservations', 'reservation_id'];
    db()->begin_transaction();
    $record = row("SELECT * FROM $table WHERE $key = ? FOR UPDATE", [$id]);
    if (!$record || ($onlyUnpaid && ($record['payment_status'] !== 'unpaid' || $record['status'] !== 'pending')) || !in_array($to, STATUS_FLOW[$record['status']] ?? [], true)) { db()->rollback(); return false; }
    q("UPDATE $table SET status = ? WHERE $key = ?", [$to, $id]);
    if ($kind === 'order' && in_array($to, ['rejected', 'cancelled'], true)) {
        foreach (json_decode($record['order_details'], true) ?: [] as $item) {
            if (!empty($item['id'])) q('UPDATE menu_items SET stock = stock + ? WHERE id = ? AND stock IS NOT NULL', [$item['qty'], $item['id']]);
        }
    }
    db()->commit();
    return true;
}

// The café is open daily from 1 PM to 1 AM (Asia/Manila, set in bootstrap.php).
const CLOSED_MESSAGE = 'We take orders daily from 1:00 PM to 1:00 AM.';
function is_open(?DateTimeInterface $at = null): bool {
    $hour = (int) ($at ?? new DateTime())->format('G');
    return $hour >= FIRST_HOUR || $hour < CLOSING_HOUR - 24;
}

// Limits that stop one account from tying up stock and seats.
const MAX_PENDING = 3;                 // pending orders, and separately pending bookings
const ORDER_EXPIRY_MINUTES = 30;       // unpaid pending orders are cancelled after this
const BOOKING_EXPIRY_HOURS = 24;       // same for bookings

// Runs on normal page requests, so no scheduled task is needed.
function expire_unpaid(): void {
    $stale = [
        'order' => 'created_at < NOW() - INTERVAL ' . ORDER_EXPIRY_MINUTES . ' MINUTE',
        'reservation' => 'created_at < NOW() - INTERVAL ' . BOOKING_EXPIRY_HOURS . ' HOUR',
    ];
    foreach ($stale as $kind => $when) {
        // Compare with PHP's clock, which is the one that wrote created_at.
        $when = str_replace('NOW()', "'" . date('Y-m-d H:i:s') . "'", $when);
        foreach (rows("SELECT {$kind}_id AS id FROM {$kind}s WHERE status = 'pending' AND payment_status = 'unpaid' AND $when") as $r) {
            set_status($kind, (int) $r['id'], 'cancelled', true);
        }
    }
}

// Call before saving a request. The lock stops parallel requests from slipping past.
function check_limits(string $kind, int $userId, ?string $reference): void {
    if (!row('SELECT GET_LOCK(?, 5) AS ok', ['batcafe_submit'])['ok']) fail('The system is busy. Try again.', 503);
    $pending = row("SELECT COUNT(*) n FROM {$kind}s WHERE user_id = ? AND status = 'pending'", [$userId])['n'];
    if ($pending >= MAX_PENDING) fail('You already have ' . MAX_PENDING . ' pending ' . $kind . 's. Wait for staff or cancel one under My orders.');
    if ($reference !== null && row('SELECT 1 x FROM orders WHERE reference_no = ? UNION ALL SELECT 1 FROM reservations WHERE reference_no = ?', [$reference, $reference])) {
        fail('That payment reference number has already been used.');
    }
}
