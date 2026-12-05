<?php
require_once __DIR__ . '/brand.php';
// Shared setup: session, database, escaping, CSRF and access checks.
date_default_timezone_set('Asia/Manila');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    // Hosts such as Render end HTTPS at a proxy and report it in this header.
    $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/', 'secure' => $https]);
    session_start();
}

set_exception_handler(function (Throwable $ex) {
    error_log((string) $ex);
    if (!headers_sent()) http_response_code(500);
    if (!empty($GLOBALS['is_api'])) {
        echo json_encode(['success' => false, 'message' => 'Something went wrong on our side. Please try again.']);
    } else {
        echo '<p>Something went wrong on our side. Please try again later.</p>';
    }
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $ex->getMessage() . PHP_EOL); exit(1); }
});

// Web path of the project root, so links work at / or in an htdocs subfolder.
function base_url(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        $root = str_replace('\\', '/', realpath(dirname(__DIR__)));
        $file = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
        $rel  = substr($file, strlen($root));
        $name = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $base = ($rel !== '' && substr($name, -strlen($rel)) === $rel) ? substr($name, 0, -strlen($rel)) : '';
    }
    return $base . '/' . ltrim($path, '/');
}

function db_name(): string { return getenv('BATCAFE_DB') ?: 'menu_db'; }

// Defaults suit XAMPP. A hosted database is set with BATCAFE_DB_* environment variables;
// setting BATCAFE_DB_CA (path to a CA bundle) turns on a verified TLS connection.
function db_connect(?string $database = null): mysqli {
    $con = mysqli_init();
    $ca = getenv('BATCAFE_DB_CA') ?: null;
    if ($ca) $con->ssl_set(null, null, $ca, null, null);
    $port = getenv('BATCAFE_DB_PORT');
    $con->real_connect(getenv('BATCAFE_DB_HOST') ?: 'localhost', getenv('BATCAFE_DB_USER') ?: 'root', getenv('BATCAFE_DB_PASS') ?: '',
        $database, $port ? (int) $port : null, null, $ca ? MYSQLI_CLIENT_SSL : 0);
    $con->set_charset('utf8mb4');
    $con->query("SET time_zone = '+08:00'");
    return $con;
}
function db(): mysqli {
    static $con = null;
    return $con ??= db_connect(db_name());
}

// Prepared query. Returns mysqli_result for SELECT, otherwise the statement.
function q(string $sql, array $params = []) {
    $stmt = db()->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result === false ? $stmt : $result;
}
function rows(string $sql, array $params = []): array { return q($sql, $params)->fetch_all(MYSQLI_ASSOC); }
function row(string $sql, array $params = []): ?array { return q($sql, $params)->fetch_assoc() ?: null; }

function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return '₱' . number_format((float) $value, 2); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool {
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}
function require_csrf(): void {
    if (!csrf_ok()) { http_response_code(403); exit('Your session expired. Go back, reload the page and try again.'); }
}

// The role is read from the database each request so changes apply immediately.
function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id'])
            ? row('SELECT id, username, email, number, role, must_change_password FROM users WHERE id = ? AND active = 1', [$_SESSION['user_id']])
            : null;
    }
    return $user;
}
function redirect(string $path): void { header('Location: ' . base_url($path)); exit; }
function require_login(): array { return current_user() ?? redirect('login/login.php'); }
const ROLE_RANK = ['customer' => 0, 'staff' => 1, 'admin' => 2, 'super_admin' => 3];
const ROLE_NAMES = ['customer' => 'Customer', 'staff' => 'Staff', 'admin' => 'Admin', 'super_admin' => 'Super admin'];
function has_role(string $min, ?array $user = null): bool {
    $user ??= current_user();
    return $user !== null && (ROLE_RANK[$user['role']] ?? 0) >= ROLE_RANK[$min];
}
// Guards every page under admin/. Signed-out visitors get the staff sign-in.
function require_role(string $min): array {
    $user = current_user() ?? redirect('admin/login.php');
    if (!has_role($min, $user)) { http_response_code(403); exit('You do not have access to this page.'); }
    if ($user['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'password.php') redirect('admin/password.php');
    return $user;
}

// Behind a hosting proxy (TRUST_PROXY=1) the visitor's address is in a header.
function client_ip(): string {
    if (getenv('TRUST_PROXY') && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return substr(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]), 0, 45);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}
// Checks a password and signs in. Staff and customer sign-ins accept only their own accounts.
// Five wrong tries for one name from one address block it for 15 minutes.
function attempt_login(string $username, string $password, bool $staffPortal): string {
    $ip = client_ip();
    $key = hash('sha256', strtolower($username));
    q('DELETE FROM login_attempts WHERE at < NOW() - INTERVAL 15 MINUTE');
    // The per-name cap still holds if someone fakes their address.
    $tries = row('SELECT COALESCE(SUM(k = ? AND ip = ?), 0) mine, COALESCE(SUM(k = ?), 0) named, COALESCE(SUM(ip = ?), 0) address FROM login_attempts',
        [$key, $ip, $key, $ip]);
    if ($tries['mine'] >= 5 || $tries['named'] >= 20 || $tries['address'] >= 30) return 'Too many attempts. Wait 15 minutes and try again.';

    $u = row('SELECT id, username, password, role, active FROM users WHERE username = ?', [$username]);
    $legacy = $u && strlen($u['password']) === 32 && hash_equals($u['password'], md5($password));
    $ok = $u && ($legacy || password_verify($password, $u['password']))
        && $u['active'] && ($u['role'] !== 'customer') === $staffPortal;
    if (!$ok) {
        q('INSERT INTO login_attempts (k, ip, at) VALUES (?, ?, NOW())', [$key, $ip]);
        return 'Incorrect username or password.';
    }
    if ($legacy || password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    q('DELETE FROM login_attempts WHERE k = ? AND ip = ?', [$key, $ip]);
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $u['id'], 'username' => $u['username']];
    return '';
}

function flash(?string $message = null, string $type = 'ok'): ?array {
    if ($message !== null) { $_SESSION['flash'] = [$type, $message]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function fail(string $message, int $code = 422): void { json_out(['success' => false, 'message' => $message], $code); }

// For JSON endpoints: POST only, logged in, valid token.
function api_input(): array {
    $GLOBALS['is_api'] = true;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Method not allowed.', 405);
    if (!current_user()) fail('Please sign in first.', 401);
    if (!csrf_ok()) fail('Your session expired. Reload the page and try again.', 403);
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) fail('Invalid request.', 400);
    return $data;
}

require_once __DIR__ . '/domain.php';
