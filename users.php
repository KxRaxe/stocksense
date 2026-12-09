<?php
// User Management (Owner): add, edit, deactivate users and reset their passwords.
require __DIR__ . '/includes/auth.php';
$me = require_role('Owner');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int) post('user_id');
    $role = post('role');
    $valid_role = isset(ROLE_LEVELS[$role]);

    if ($action === 'save') {
        $name = post('full_name');
        $username = post('username');
        $taken = val('SELECT COUNT(*) FROM users WHERE username = ? AND user_id <> ?', [$username, $id]);
        if ($name === '' || $username === '' || !$valid_role) {
            flash('Full name, username, and role are required.', 'error');
        } elseif ($taken) {
            flash('That username is already taken.', 'error');
        } elseif ($id === (int) $me['user_id'] && $role !== 'Owner') {
            flash('You cannot remove your own Owner role.', 'error');
        } elseif ($id) {
            q('UPDATE users SET full_name = ?, username = ?, role = ? WHERE user_id = ?', [$name, $username, $role, $id]);
            flash('User updated.');
        } elseif (strlen(post('password')) < 8) {
            flash('The password must have at least 8 characters.', 'error');
        } else {
            q('INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, ?)',
                [$name, $username, password_hash(post('password'), PASSWORD_DEFAULT), $role]);
            flash('User added.');
        }
    } elseif ($action === 'toggle') {
        if ($id === (int) $me['user_id']) {
            flash('You cannot deactivate your own account.', 'error');
        } else {
            q("UPDATE users SET status = IF(status = 'Active', 'Inactive', 'Active') WHERE user_id = ?", [$id]);
            flash('User status changed.');
        }
    } elseif ($action === 'reset') {
        if (strlen(post('password')) < 8) {
            flash('The new password must have at least 8 characters.', 'error');
        } else {
            q('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash(post('password'), PASSWORD_DEFAULT), $id]);
            flash('Password reset.');
        }
    }
    redirect('users.php');
}

$edit = isset($_GET['edit']) ? row('SELECT * FROM users WHERE user_id = ?', [(int) $_GET['edit']]) : null;
$users = rows('SELECT * FROM users ORDER BY FIELD(role, "Owner", "Manager", "Inventory Staff"), full_name');

$title = 'Users';
require __DIR__ . '/includes/header.php';
?>
<div class="grid gap-4 lg:grid-cols-3">
  <div class="card lg:col-span-2 overflow-x-auto">
    <table class="table">
      <tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Reset password</th><th></th></tr>
      <?php foreach ($users as $u): ?>
      <tr>
        <td><?= e($u['full_name']) ?></td>
        <td><?= e($u['username']) ?></td>
        <td><?= e($u['role']) ?></td>
        <td><?= badge($u['status']) ?></td>
        <td>
          <form method="post" class="flex gap-1">
            <?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
            <input class="input w-32" type="password" name="password" placeholder="New password" minlength="8" required>
            <button class="btn btn-light btn-sm">Reset</button>
          </form>
        </td>
        <td class="whitespace-nowrap">
          <a class="btn btn-light btn-sm" href="?edit=<?= $u['user_id'] ?>">Edit</a>
          <?php if ($u['user_id'] != $me['user_id']): ?>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
            <button class="btn btn-light btn-sm"><?= $u['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <form method="post" class="card self-start">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="user_id" value="<?= e($edit['user_id'] ?? 0) ?>">
    <h2 class="mb-3 font-semibold"><?= $edit ? 'Edit user' : 'Add user' ?></h2>
    <label class="label">Full name</label>
    <input class="input mb-3" name="full_name" value="<?= e($edit['full_name'] ?? '') ?>" required>
    <label class="label">Username</label>
    <input class="input mb-3" name="username" value="<?= e($edit['username'] ?? '') ?>" required>
    <label class="label">Role</label>
    <select class="input mb-3" name="role">
      <?php foreach (array_keys(ROLE_LEVELS) as $r): ?>
        <option <?= selected($r, $edit['role'] ?? 'Inventory Staff') ?>><?= e($r) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!$edit): ?>
    <label class="label">Password (at least 8 characters)</label>
    <input class="input mb-3" type="password" name="password" minlength="8" required>
    <?php endif; ?>
    <button class="btn"><?= $edit ? 'Save changes' : 'Add user' ?></button>
    <?php if ($edit): ?><a class="btn btn-light" href="users.php">Cancel</a><?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
