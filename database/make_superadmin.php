<?php
// Run once: php database/make_superadmin.php <new username>
// Forgot the password: php database/make_superadmin.php --reset
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../lib/bootstrap.php';

function ask_password(): string {
    echo "Password (12+ characters, shown as you type): ";
    $password = trim((string) fgets(STDIN));
    if (strlen($password) < 12) exit("Too short. Nothing was changed.\n");
    return password_hash($password, PASSWORD_DEFAULT);
}

$arg = trim($argv[1] ?? '');
$existing = row("SELECT id, username FROM users WHERE role = 'super_admin'");
if ($arg === '--reset') {
    if (!$existing) exit("There is no super admin yet.\n");
    echo "Resetting {$existing['username']}.\n";
    q('UPDATE users SET password = ?, active = 1, must_change_password = 0 WHERE id = ?', [ask_password(), $existing['id']]);
    q('DELETE FROM login_attempts');
    exit("Password changed.\n");
}
if ($existing) exit("A super admin already exists ({$existing['username']}). There can be only one.\n");
if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $arg)) exit("Usage: php database/make_superadmin.php <username>\n");
if (row('SELECT id FROM users WHERE username = ?', [$arg])) exit("That username is taken. Choose a new one for the super admin.\n");
q("INSERT INTO users (username, email, number, password, role, create_datetime) VALUES (?, '', '', ?, 'super_admin', NOW())", [$arg, ask_password()]);
echo "Super admin created. Sign in at admin/login.php\n";
