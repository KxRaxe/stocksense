<?php
// Manage Own Account: view your details and change your password.
require __DIR__ . '/includes/auth.php';
$me = require_role('Inventory Staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = post('new_password');
    if (!password_verify(post('current_password'), $me['password_hash'])) {
        flash('Your current password is wrong.', 'error');
    } elseif (strlen($new) < 8) {
        flash('The new password must have at least 8 characters.', 'error');
    } elseif ($new !== post('confirm_password')) {
        flash('The new passwords do not match.', 'error');
    } else {
        q('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['user_id']]);
        flash('Password changed.');
    }
    redirect('account.php');
}

$title = 'My Account';
require __DIR__ . '/includes/header.php';
?>
<div class="grid max-w-3xl gap-4 md:grid-cols-2">
  <div class="card">
    <h2 class="mb-3 font-semibold">Account details</h2>
    <dl class="space-y-2 text-sm">
      <div><dt class="label">Full name</dt><dd><?= e($me['full_name']) ?></dd></div>
      <div><dt class="label">Username</dt><dd><?= e($me['username']) ?></dd></div>
      <div><dt class="label">Role</dt><dd><?= e($me['role']) ?></dd></div>
      <div><dt class="label">Member since</dt><dd><?= e(date('M j, Y', strtotime($me['created_at']))) ?></dd></div>
    </dl>
  </div>
  <form method="post" class="card">
    <?= csrf_field() ?>
    <h2 class="mb-3 font-semibold">Change password</h2>
    <label class="label">Current password</label>
    <input class="input mb-3" type="password" name="current_password" required>
    <label class="label">New password (at least 8 characters)</label>
    <input class="input mb-3" type="password" name="new_password" minlength="8" required>
    <label class="label">Confirm new password</label>
    <input class="input mb-4" type="password" name="confirm_password" minlength="8" required>
    <button class="btn">Change password</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
