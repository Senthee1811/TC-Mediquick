<?php
require __DIR__ . '/../../app/bootstrap.php';

require_login();
$user = current_user();

if (is_post()) {
    csrf_check();
    $errors  = [];
    $name    = post('name');
    $phone   = post('phone');
    $address = post('address');
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['new_password_confirm'] ?? '');

    if (strlen($name) < 3)                          $errors['name']    = 'Give your full name.';
    if ($phone !== '' && !valid_phone($phone))      $errors['phone']   = 'Give a valid phone number.';
    if (strlen($address) < 5)                       $errors['address'] = 'Give a delivery address.';

    if ($new !== '' || $confirm !== '' || $current !== '') {
        if (!password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = 'That is not your current password.';
        }
        if (!valid_password($new))   $errors['new_password'] = 'Use at least 8 characters with a letter and a number.';
        if ($new !== $confirm)       $errors['new_password_confirm'] = 'The two passwords do not match.';
    }

    if ($errors) {
        remember_input($_POST, $errors);
        flash('Please correct the highlighted fields.', 'error');
        redirect('/account/profile.php');
    }

    q('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?',
        [$name, $phone ?: null, $address, $user['id']]);

    if ($new !== '') {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        flash('Your details and password were saved.');
    } else {
        flash('Your details were saved.');
    }
    redirect('/account/profile.php');
}

$page_title = 'My profile';
include __DIR__ . '/../../app/header.php';
?>

<h1>My profile</h1>
<p class="small">Signed in as <?= e($user['email']) ?> (<?= e($user['role_name']) ?>).</p>

<form method="post" class="panel" style="max-width:34rem" data-validate>
  <?= csrf_field() ?>

  <div class="field <?= error_for('name') ? 'field-error' : '' ?>">
    <label for="name">Full name</label>
    <input type="text" id="name" name="name" required value="<?= e(old('name', (string)$user['name'])) ?>">
    <?php if ($m = error_for('name')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('phone') ? 'field-error' : '' ?>">
    <label for="phone">Phone number</label>
    <input type="tel" id="phone" name="phone" value="<?= e(old('phone', (string)$user['phone'])) ?>">
    <?php if ($m = error_for('phone')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('address') ? 'field-error' : '' ?>">
    <label for="address">Delivery address</label>
    <textarea id="address" name="address" required><?= e(old('address', (string)$user['address'])) ?></textarea>
    <?php if ($m = error_for('address')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <fieldset>
    <legend>Change password</legend>
    <p class="small">Leave these empty to keep your current password.</p>
    <div class="field <?= error_for('current_password') ? 'field-error' : '' ?>">
      <label for="current_password">Current password</label>
      <input type="password" id="current_password" name="current_password" autocomplete="current-password">
      <?php if ($m = error_for('current_password')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('new_password') ? 'field-error' : '' ?>">
      <label for="new_password">New password</label>
      <input type="password" id="new_password" name="new_password" autocomplete="new-password">
      <?php if ($m = error_for('new_password')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('new_password_confirm') ? 'field-error' : '' ?>">
      <label for="new_password_confirm">Repeat new password</label>
      <input type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password">
      <?php if ($m = error_for('new_password_confirm')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
  </fieldset>

  <button type="submit">Save changes</button>
</form>

<?php include __DIR__ . '/../../app/footer.php'; ?>
