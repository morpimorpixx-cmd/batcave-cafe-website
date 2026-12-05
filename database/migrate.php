<?php
// Run from the project folder: php database/migrate.php   (safe to run again)
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../lib/bootstrap.php';

$name = db_name();
if (!preg_match('/^\w+$/', $name)) exit("Invalid database name\n");
$root = new mysqli('localhost', getenv('BATCAFE_DB_USER') ?: 'root', getenv('BATCAFE_DB_PASS') ?: '');
$root->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

$db = db();
$db->query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, number VARCHAR(20) NOT NULL, username VARCHAR(50) NOT NULL, email VARCHAR(50) NOT NULL, password VARCHAR(255) NOT NULL, create_datetime DATETIME NOT NULL)");
$db->query("CREATE TABLE IF NOT EXISTS orders (order_id INT AUTO_INCREMENT PRIMARY KEY, order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, total_amount DECIMAL(10,2) NOT NULL, payment_method VARCHAR(50) NOT NULL, customer_payment DECIMAL(10,2) NOT NULL, change_amount DECIMAL(10,2) NOT NULL, order_details LONGTEXT NOT NULL)");
$db->query("CREATE TABLE IF NOT EXISTS reservations (reservation_id INT AUTO_INCREMENT PRIMARY KEY, reservation_date DATE NOT NULL, start_time TIME NOT NULL, duration_hours INT NOT NULL, pax_count INT NOT NULL, room_type VARCHAR(50) NOT NULL, total_charge DECIMAL(10,2) NOT NULL, payment_method VARCHAR(50) NOT NULL, customer_payment DECIMAL(10,2) NOT NULL, change_amount DECIMAL(10,2) NOT NULL, name VARCHAR(100) NOT NULL, sr_code VARCHAR(15) NOT NULL, contact_no VARCHAR(15) NOT NULL, addons LONGTEXT NULL)");
$db->query("CREATE TABLE IF NOT EXISTS contacts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, message TEXT NOT NULL, submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)");

$has = fn(string $t, string $c) => $db->query("SHOW COLUMNS FROM `$t` LIKE '$c'")->num_rows > 0;
$add = function (string $t, string $c, string $def) use ($db, $has): bool {
    if ($has($t, $c)) return false;
    $db->query("ALTER TABLE `$t` ADD COLUMN `$c` $def");
    echo "added $t.$c\n";
    return true;
};

$db->query("ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL");
$add('users', 'role', "VARCHAR(12) NOT NULL DEFAULT 'customer'");
$db->query("ALTER TABLE users MODIFY role VARCHAR(12) NOT NULL DEFAULT 'customer'");
$add('users', 'active', 'TINYINT(1) NOT NULL DEFAULT 1');
$add('users', 'must_change_password', 'TINYINT(1) NOT NULL DEFAULT 0');
$db->query('CREATE TABLE IF NOT EXISTS login_attempts (k CHAR(64) NOT NULL, ip VARCHAR(45) NOT NULL, at DATETIME NOT NULL, INDEX (ip))');

foreach (['orders', 'reservations'] as $t) {
    $new = $add($t, 'status', "VARCHAR(12) NOT NULL DEFAULT 'pending'");
    $add($t, 'payment_status', "VARCHAR(10) NOT NULL DEFAULT 'unpaid'");
    $add($t, 'reference_no', "VARCHAR(40) NULL");
    $add($t, 'user_id', "INT NULL");
    $add($t, 'created_at', "DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
    if ($new) {
        // Records made before this system are history, not work waiting for staff.
        $total = $t === 'orders' ? 'total_amount' : 'total_charge';
        $db->query("UPDATE $t SET status = 'completed', payment_status = IF(customer_payment >= $total, 'paid', 'unpaid')");
        $db->query("UPDATE $t SET created_at = " . ($t === 'orders' ? 'order_date' : 'reservation_date'));
    }
}
$db->query("UPDATE reservations SET payment_method = 'Unknown' WHERE payment_method = '0'");
$db->query("UPDATE orders SET payment_method = 'Card' WHERE payment_method = 'Credit Card'");
$add('contacts', 'is_read', "TINYINT(1) NOT NULL DEFAULT 0");

$db->query("CREATE TABLE IF NOT EXISTS menu_items (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE, category VARCHAR(20) NOT NULL, price DECIMAL(8,2) NOT NULL, image VARCHAR(160) NOT NULL DEFAULT '', available TINYINT(1) NOT NULL DEFAULT 1, stock INT NULL)");
if (!$db->query('SELECT 1 FROM menu_items LIMIT 1')->num_rows) {
    $seed = [
        'hot' => [['Americano',120,'americano.jpg'],['Cappuccino',150,'cappuccino.jpeg'],['Latte',160,'latte.jpeg'],['Mocha',170,'mocha.jpeg'],['Hot Chocolate',140,'hotchoco.jpeg']],
        'iced' => [['Iced Latte',150,'iced-latte.jpeg'],['Iced Mocha',160,'iced-mocha.jpeg'],['Iced Americano',130,'iced-americano.jpeg'],['Iced Tea',120,'iced-tea.jpeg'],['Frapuccino',180,'frappucino.jpeg']],
        'pastries' => [['Croissant',90,'croissant.jpeg'],['Chocolate Muffin',80,'choco-muffin.jpeg'],['Blueberry Muffin',85,'blueberry-muffin.jpeg'],['Cheese Danish',95,'cheese-danish.jpeg'],['Chocolate Croissant',100,'choco-croissant.jpeg']],
        'snacks' => [['Nachos',120,'nachos.jpeg'],['Fries',100,'fries.jpeg'],['Chicken Wings',150,'chicken-wings.jpeg'],['Mozarella Sticks',140,'mozarella-sticks.jpeg'],['Spring Rolls',130,'spring-rolls.jpeg']],
    ];
    foreach ($seed as $cat => $items) foreach ($items as [$n, $p, $img]) q('INSERT INTO menu_items (name, category, price, image) VALUES (?,?,?,?)', [$n, $cat, $p, "asset/$img"]);
    echo "seeded menu\n";
}
$db->query("CREATE TABLE IF NOT EXISTS events (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, schedule VARCHAR(120) NOT NULL, description TEXT NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1)");
if (!$db->query('SELECT 1 FROM events LIMIT 1')->num_rows) {
    q('INSERT INTO events (title, schedule, description) VALUES (?,?,?), (?,?,?)', [
        'Open Mic Night', 'Every Friday, 7 PM', 'Free entry for students.',
        'Study Jam', 'Monthly', 'Group study sessions with free brewed coffee.']);
}
echo "database '$name' is up to date\n";
