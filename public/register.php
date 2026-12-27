<?php
require __DIR__ . '/../app/bootstrap.php';

if (is_logged_in()) {
    redirect('/index.php');
}

if (is_post()) {
    csrf_check();
    [$userId, $validationErrors] = register_customer($_POST);
    if ($validationErrors) {
        remember_input($_POST, $validationErrors);
        flash('Please correct the highlighted fields.', 'error');
        redirect('/register.php');
    }
    $user = fetch_one('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$userId]);
    start_session_for($user);
    flash('Welcome to MediQuick, ' . explode(' ', $user['name'])[0] . '.');
    redirect('/index.php');
}

$page_title = 'Create an account';
include __DIR__ . '/../app/header.php';
?>

<h1>Create an account</h1>
<p>You need an account to order, upload a prescription and follow your delivery. Staff accounts are created by an administrator.</p>

<form method="post" class="panel" style="max-width:34rem" data-validate>
  <?= csrf_field() ?>

  <div class="field <?= error_for('name') ? 'field-error' : '' ?>">
    <label for="name">Full name</label>
    <input type="text" id="name" name="name" required data-min-length="3" value="<?= e(old('name')) ?>" autocomplete="name">
    <?php if ($m = error_for('name')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('email') ? 'field-error' : '' ?>">
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" required value="<?= e(old('email')) ?>" autocomplete="email">
    <?php if ($m = error_for('email')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('phone') ? 'field-error' : '' ?>">
    <label for="phone">Phone number</label>
    <input type="tel" id="phone" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel">
    <?php if ($m = error_for('phone')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('address') ? 'field-error' : '' ?>">
    <label for="address">Delivery address</label>
    <textarea id="address" name="address" required data-min-length="5"><?= e(old('address')) ?></textarea>
    <?php if ($m = error_for('address')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('password') ? 'field-error' : '' ?>">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="new-password">
    <p class="hint">At least 8 characters, with a letter and a number.</p>
    <?php if ($m = error_for('password')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('password_confirm') ? 'field-error' : '' ?>">
    <label for="password_confirm">Repeat password</label>
    <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
    <?php if ($m = error_for('password_confirm')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <button type="submit">Create account</button>
  <p class="small">Already registered? <a href="<?= url('/login.php') ?>">Log in</a>.</p>
</form>

<?php include __DIR__ . '/../app/footer.php'; ?>
