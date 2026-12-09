<?php
require __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = row('SELECT * FROM users WHERE username = ?', [post('username')]);
    if ($u && $u['status'] === 'Active' && password_verify(post('password'), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['user_id'];
        redirect('dashboard.php');
    }
    $error = 'Invalid username or password, or the account is inactive.';
}

$title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card w-full max-w-sm">
  <?= csrf_field() ?>
  <div class="mb-5 flex items-center gap-2">
    <img src="assets/img/logo.svg" alt="" class="h-9 w-9">
    <div>
      <div class="font-semibold">StockSense AI</div>
      <div class="text-xs text-slate-500">Inventory forecasting and replenishment</div>
    </div>
  </div>
  <?php if ($error): ?><p class="mb-3 rounded bg-red-50 px-3 py-2 text-sm text-red-800"><?= e($error) ?></p><?php endif; ?>
  <label class="label" for="username">Username</label>
  <input class="input mb-3" id="username" name="username" value="<?= e(post('username')) ?>" required autofocus>
  <label class="label" for="password">Password</label>
  <input class="input mb-4" id="password" type="password" name="password" required>
  <button class="btn w-full justify-center">Log in</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
