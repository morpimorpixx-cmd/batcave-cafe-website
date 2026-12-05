<?php
require __DIR__ . '/_layout.php';
require_role('admin');
$super = has_role('super_admin');
$temp = null;

// Shown once on screen and stored only as a hash.
function temp_password(): string { return bin2hex(random_bytes(8)); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $role = (string) ($_POST['role'] ?? '');
    if ($action === 'create' && $super) {
        $name = trim((string) ($_POST['username'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $name) || !in_array($role, ['staff', 'admin'], true)) {
            flash('Username needs 3 or more letters, numbers, dots, dashes or underscores.', 'error');
        } elseif (row('SELECT id FROM users WHERE username = ?', [$name])) {
            flash('That username is taken.', 'error');
        } else {
            $password = temp_password();
            q("INSERT INTO users (username, email, number, password, role, must_change_password, create_datetime) VALUES (?, '', '', ?, ?, 1, NOW())",
                [$name, password_hash($password, PASSWORD_DEFAULT), $role]);
            $temp = [$name, $password];
        }
    } else {
        $t = row('SELECT id, username, role, active FROM users WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        // The super admin account cannot be changed here. Team accounts are the super admin's job.
        $allowed = $t && $t['role'] !== 'super_admin' && ($t['role'] === 'customer' || $super);
        if (!$allowed) { http_response_code(403); exit('You cannot change that account.'); }
        if ($action === 'reset') {
            $password = temp_password();
            q('UPDATE users SET password = ?, must_change_password = ? WHERE id = ?',
                [password_hash($password, PASSWORD_DEFAULT), (int) ($t['role'] !== 'customer'), $t['id']]);
            q('DELETE FROM login_attempts');
            $temp = [$t['username'], $password];
        } elseif ($action === 'toggle') {
            q('UPDATE users SET active = ? WHERE id = ?', [$t['active'] ? 0 : 1, $t['id']]);
            flash($t['username'] . ($t['active'] ? ' is disabled.' : ' is enabled.'));
            redirect('admin/users.php');
        } elseif ($action === 'role' && $t['role'] !== 'customer' && in_array($role, ['staff', 'admin'], true)) {
            q('UPDATE users SET role = ? WHERE id = ?', [$role, $t['id']]);
            flash($t['username'] . ' is now ' . ROLE_NAMES[$role] . '.');
            redirect('admin/users.php');
        }
    }
}

function account_table(array $list, bool $team, bool $super): void {
    echo '<div class="table-wrap"><table class="records"><thead><tr><th>Username</th><th>' . ($team ? 'Role' : 'Contact') . '</th><th>State</th><th>Actions</th></tr></thead><tbody>';
    foreach ($list as $u) {
        echo '<tr><td>' . e($u['username']) . '</td><td>' . ($team ? e(ROLE_NAMES[$u['role']]) : e($u['email']) . '<br>' . e($u['number'])) . '</td>';
        echo '<td>' . ($u['active'] ? 'Active' : 'Disabled') . '</td><td class="actions">';
        if ($u['role'] !== 'super_admin' && (!$team || $super)) {
            $name = $u['username'];
            echo button_form(['id' => $u['id'], 'action' => 'reset'], 'Reset password', 'ghost', "Reset the password for $name?");
            echo button_form(['id' => $u['id'], 'action' => 'toggle'], $u['active'] ? 'Disable' : 'Enable', 'ghost', ($u['active'] ? 'Disable ' : 'Enable ') . "$name?");
            if ($team) {
                $next = $u['role'] === 'admin' ? 'staff' : 'admin';
                echo button_form(['id' => $u['id'], 'action' => 'role', 'role' => $next], 'Make ' . ROLE_NAMES[$next], 'ghost', "Change the role of $name?");
            }
        }
        echo '</td></tr>';
    }
    if (!$list) echo '<tr><td colspan="4">None yet.</td></tr>';
    echo '</tbody></table></div>';
}

admin_header('Users', 'users');
if ($temp): ?><p class="notice ok">Temporary password for <b><?= e($temp[0]) ?></b>: <code><?= e($temp[1]) ?></code>. Give it to them now; it is shown only once.</p><?php endif; ?>
<?php if ($super): ?>
<h2>Add a staff or admin account</h2>
<form method="post" class="create-row">
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <label>Username <input name="username" required maxlength="50" autocomplete="off"></label>
  <label>Role <select name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select></label>
  <button class="button small">Create account</button>
</form>
<?php endif; ?>
<h2>Team</h2>
<?php account_table(rows("SELECT * FROM users WHERE role <> 'customer' ORDER BY FIELD(role,'super_admin','admin','staff'), username"), true, $super); ?>
<h2>Customers</h2>
<?php account_table(rows("SELECT * FROM users WHERE role = 'customer' ORDER BY username"), false, $super);
admin_footer();
