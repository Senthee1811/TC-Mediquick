<?php
require __DIR__ . '/../app/bootstrap.php';

if (is_logged_in()) {
    redirect('/index.php');
}

if (is_post()) {
    csrf_check();
    $email    = strtolower(post('email'));
    $password = (string)($_POST['password'] ?? '');

    if (login_attempts_left($email) <= 0) {
        flash('Too many attempts. Please wait 15 minutes and try again.', 'error');
        redirect('/login.php');
    }

    $user = attempt_login($email, $password);
    if (!$user) {
        record_failed_login($email);
        remember_input($_POST, ['email' => 'Check your email address and password.']);
        // One generic message: it never says which half was wrong.
        flash('Those details do not match an account.', 'error');
        redirect('/login.php');
    }

    clear_failed_logins($email);
    start_session_for($user);
    $next = $_SESSION['after_login'] ?? null;
    unset($_SESSION['after_login']);
    flash('Welcome back, ' . explode(' ', $user['name'])[0] . '.');

    if ($next && str_starts_with($next, '/')) {
        header('Location: ' . $next);
        exit;
    }
    redirect(has_permission('view_staff_area') ? '/staff/index.php' : '/index.php');
}

$page_title = 'Log in';
include __DIR__ . '/../app/header.php';
?>

<h1>Log in</h1>

<form method="post" class="panel" style="max-width:28rem" data-validate>
  <?= csrf_field() ?>
  <div class="field <?= error_for('email') ? 'field-error' : '' ?>">
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" required value="<?= e(old('email')) ?>" autocomplete="email">
    <?php if ($m = error_for('email')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
  </div>
  <button type="submit">Log in</button>
  <p class="small">New here? <a href="<?= url('/register.php') ?>">Create an account</a>.</p>
</form>

<?php include __DIR__ . '/../app/footer.php'; ?>
