<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('manage_users');
$admin = current_user();

if (is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'create') {
        $name     = post('name');
        $email    = strtolower(post('email'));
        $roleId   = (int)post('role_id');
        $password = (string)($_POST['password'] ?? '');
        $errors   = [];

        if (strlen($name) < 3)        $errors['name']     = 'Give the full name.';
        if (!valid_email($email))     $errors['email']    = 'Give a valid email address.';
        if (!valid_password($password)) $errors['password'] = 'Use at least 8 characters with a letter and a number.';
        if (!fetch_value('SELECT id FROM roles WHERE id = ?', [$roleId])) $errors['role_id'] = 'Choose a role.';
        if (!$errors && fetch_value('SELECT id FROM users WHERE email = ?', [$email])) {
            $errors['email'] = 'That email address is already used.';
        }

        if ($errors) {
            remember_input($_POST, $errors);
            flash('Please correct the highlighted fields.', 'error');
        } else {
            q('INSERT INTO users (role_id, name, email, password_hash, phone, address) VALUES (?,?,?,?,?,?)',
                [$roleId, $name, $email, password_hash($password, PASSWORD_DEFAULT), post('phone') ?: null, post('address') ?: null]);
            flash('Account created for ' . $name . '.');
        }
    } elseif ($action === 'role') {
        $userId = (int)post('user_id');
        if ($userId === (int)$admin['id']) {
            flash('You cannot change your own role.', 'error');
        } else {
            q('UPDATE users SET role_id = ? WHERE id = ?', [(int)post('role_id'), $userId]);
            flash('Role updated.');
        }
    } elseif ($action === 'toggle') {
        $userId = (int)post('user_id');
        if ($userId === (int)$admin['id']) {
            flash('You cannot switch off your own account.', 'error');
        } else {
            q('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$userId]);
            flash('Account updated.');
        }
    }
    redirect('/admin/users.php');
}

$users      = fetch_all('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY r.name, u.name');
$roles      = fetch_all('SELECT * FROM roles ORDER BY name');
$page_title = 'Users and roles';
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/index.php') ?>">&larr; Staff overview</a></p>
<h1>Users</h1>

<div class="layout-two" style="grid-template-columns: 1fr 22rem;">
  <div class="table-scroll">
    <table>
      <caption><?= count($users) ?> accounts</caption>
      <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th>
                 <th scope="col">Active</th><th scope="col">Joined</th></tr></thead>
      <tbody>
      <?php foreach ($users as $user): ?>
        <tr>
          <td><?= e($user['name']) ?><?= (int)$user['id'] === (int)$admin['id'] ? ' <span class="small">(you)</span>' : '' ?></td>
          <td><?= e($user['email']) ?></td>
          <td>
            <form method="post" class="row-actions">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="role">
              <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
              <label class="visually-hidden" for="role-<?= (int)$user['id'] ?>">Role for <?= e($user['name']) ?></label>
              <select id="role-<?= (int)$user['id'] ?>" name="role_id" <?= (int)$user['id'] === (int)$admin['id'] ? 'disabled' : '' ?>>
                <?php foreach ($roles as $role): ?>
                  <option value="<?= (int)$role['id'] ?>" <?= (int)$role['id'] === (int)$user['role_id'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if ((int)$user['id'] !== (int)$admin['id']): ?>
                <button type="submit" class="button button-small button-quiet">Save</button>
              <?php endif; ?>
            </form>
          </td>
          <td>
            <form method="post" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
              <button type="submit" class="button button-small button-quiet"
                <?= (int)$user['id'] === (int)$admin['id'] ? 'disabled' : '' ?>>
                <?= (int)$user['is_active'] === 1 ? 'Active' : 'Switched off' ?></button>
            </form>
          </td>
          <td><?= e(pretty_date($user['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <form method="post" class="panel" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <h2>Add a staff account</h2>
    <p class="small">Staff and admin accounts are made here, never by public sign-up.</p>

    <div class="field <?= error_for('name') ? 'field-error' : '' ?>">
      <label for="name">Full name</label>
      <input type="text" id="name" name="name" required value="<?= e(old('name')) ?>">
      <?php if ($m = error_for('name')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('email') ? 'field-error' : '' ?>">
      <label for="email">Email address</label>
      <input type="email" id="email" name="email" required value="<?= e(old('email')) ?>">
      <?php if ($m = error_for('email')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('role_id') ? 'field-error' : '' ?>">
      <label for="role_id">Role</label>
      <select id="role_id" name="role_id" required>
        <?php foreach ($roles as $role): ?>
          <option value="<?= (int)$role['id'] ?>" <?= $role['name'] === 'staff' ? 'selected' : '' ?>><?= e($role['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($m = error_for('role_id')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('password') ? 'field-error' : '' ?>">
      <label for="password">Starting password</label>
      <input type="password" id="password" name="password" required autocomplete="new-password">
      <p class="hint">At least 8 characters with a letter and a number. Ask them to change it.</p>
      <?php if ($m = error_for('password')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <button type="submit">Create account</button>
  </form>
</div>

<?php include __DIR__ . '/../../app/footer.php'; ?>
