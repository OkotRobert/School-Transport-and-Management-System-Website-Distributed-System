<?php
// register.php - user management (administrator only).
// The only exception: if the users table is completely empty, anyone may create the first administrator.
require_once __DIR__ . '/inc/bootstrap.php';

$userCount = (int)db_val('SELECT COUNT(*) FROM users');
$firstRun  = ($userCount === 0);
if (!$firstRun) {
    require_view('users');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$firstRun) {
        require_edit('users');
    }
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $role     = $firstRun ? 'Administrator' : ($_POST['role'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($fullName === '' || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            flash('error', 'Enter a full name and a username of 3-50 letters, numbers, dot, dash or underscore.');
        } elseif (!in_array($role, ALL_ROLES, true)) {
            flash('error', 'Choose a valid role.');
        } elseif (strlen($password) < 8) {
            flash('error', 'The password must be at least 8 characters.');
        } else {
            try {
                db_run('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)',
                       [$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role]);
                audit('CREATE', 'users', (string)$pdo->lastInsertId(), $username . ' (' . $role . ')');
                flash('success', 'Account "' . $username . '" created.');
                redirect($firstRun ? 'login.php' : 'register.php');
            } catch (PDOException $ex) {
                flash('error', $ex->getCode() === '23000' ? 'That username is already taken.' : 'Could not create the account.');
            }
        }
    } elseif ($action === 'toggle_active' && !$firstRun) {
        $id = (int)($_POST['user_id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            flash('error', 'You cannot deactivate your own account.');
        } else {
            db_run('UPDATE users SET is_active = 1 - is_active WHERE user_id = ?', [$id]);
            audit('UPDATE', 'users', (string)$id, 'Toggled active status');
            flash('success', 'Account status updated.');
        }
    } elseif ($action === 'reset_password' && !$firstRun) {
        $id  = (int)($_POST['user_id'] ?? 0);
        $new = $_POST['new_password'] ?? '';
        if (strlen($new) < 8) {
            flash('error', 'The new password must be at least 8 characters.');
        } else {
            db_run('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($new, PASSWORD_DEFAULT), $id]);
            audit('UPDATE', 'users', (string)$id, 'Password reset');
            flash('success', 'Password changed.');
        }
    }
    redirect('register.php');
}

// ---------- first-time setup page (no sidebar) ----------
if ($firstRun) {
    plain_head('Create administrator');
    ?>
    <div class="card">
      <h2>Create the first administrator</h2>
      <p class="muted">No accounts exist yet. This page is only available until the first account is created.</p>
      <form method="post" action="register.php" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_user">
        <div class="form-grid">
          <div class="field full"><label>Full name</label><input name="full_name" required></div>
          <div class="field full"><label>Username</label><input name="username" required></div>
          <div class="field full"><label>Password (min 8 characters)</label><input name="password" type="password" required></div>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Create administrator</button></div>
      </form>
    </div>
    <?php
    plain_foot();
    exit;
}

// ---------- user management page ----------
$users = db_all('SELECT user_id, username, full_name, role, is_active, last_login FROM users ORDER BY full_name');

$pageTitle = 'Users';
$active    = 'users';
require __DIR__ . '/inc/header.php';
?>
<div class="page-head"><h1>Users</h1><p class="sub">Create accounts, deactivate users and reset passwords.</p></div>

<div class="card">
  <h2>Add a user</h2>
  <form method="post" action="register.php" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_user">
    <div class="form-grid">
      <div class="field"><label>Full name</label><input name="full_name" required></div>
      <div class="field"><label>Username</label><input name="username" required></div>
      <div class="field"><label>Role</label>
        <select name="role" required>
          <?php foreach (ALL_ROLES as $r): ?><option><?= e($r) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Password (min 8 characters)</label><input name="password" type="password" required></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Create account</button></div>
  </form>
</div>

<div class="card">
  <h2>All users</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $x): ?>
      <tr>
        <td><strong><?= e($x['full_name']) ?></strong></td>
        <td><?= e($x['username']) ?></td>
        <td><?= e($x['role']) ?></td>
        <td><span class="badge <?= $x['is_active'] ? 'badge-green' : 'badge-grey' ?>"><?= $x['is_active'] ? 'Active' : 'Deactivated' ?></span></td>
        <td class="nowrap"><?= $x['last_login'] ? e(date('d M Y, H:i', strtotime($x['last_login']))) : 'Never' ?></td>
        <td>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_active">
            <input type="hidden" name="user_id" value="<?= (int)$x['user_id'] ?>">
            <button class="btn btn-outline btn-sm" type="submit"><?= $x['is_active'] ? 'Deactivate' : 'Activate' ?></button>
          </form>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" value="<?= (int)$x['user_id'] ?>">
            <input type="password" name="new_password" placeholder="New password" minlength="8" required>
            <button class="btn btn-outline btn-sm" type="submit">Reset</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
