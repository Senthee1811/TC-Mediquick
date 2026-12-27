<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('manage_roles');

const ALL_PERMISSIONS = [
    'view_staff_area'     => 'Open the staff area',
    'manage_products'     => 'Add and edit products',
    'manage_stock'        => 'Change stock levels',
    'verify_prescriptions'=> 'Approve or reject prescriptions',
    'manage_orders'       => 'Move orders through their steps',
    'answer_inquiries'    => 'Reply to customer inquiries',
    'manage_users'        => 'Create and edit user accounts',
    'manage_roles'        => 'Change what each role may do',
    'manage_categories'   => 'Add and edit categories',
];

if (is_post()) {
    csrf_check();
    $roleId = (int)post('role_id');
    $role   = fetch_one('SELECT * FROM roles WHERE id = ?', [$roleId]);
    if (!$role) {
        abort(404, 'That role does not exist.');
    }
    if ($role['name'] === 'admin') {
        flash('The admin role always keeps every permission.', 'warning');
        redirect('/admin/roles.php');
    }

    $chosen = array_values(array_intersect((array)($_POST['permissions'] ?? []), array_keys(ALL_PERMISSIONS)));
    $pdo    = db();
    $pdo->beginTransaction();
    q('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);
    foreach ($chosen as $permission) {
        q('INSERT INTO role_permissions (role_id, permission) VALUES (?,?)', [$roleId, $permission]);
    }
    $pdo->commit();

    flash('Permissions saved for the ' . $role['name'] . ' role.');
    redirect('/admin/roles.php');
}

$roles      = fetch_all('SELECT * FROM roles ORDER BY name');
$page_title = 'Roles and permissions';
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/index.php') ?>">&larr; Staff overview</a></p>
<h1>Roles and permissions</h1>
<p>Every protected page asks for one permission, so a change here takes effect straight away.</p>

<?php foreach ($roles as $role): ?>
  <?php $held = array_column(fetch_all('SELECT permission FROM role_permissions WHERE role_id = ?', [$role['id']]), 'permission'); ?>
  <form method="post" class="panel">
    <?= csrf_field() ?>
    <input type="hidden" name="role_id" value="<?= (int)$role['id'] ?>">
    <h2><?= e(ucfirst($role['name'])) ?></h2>
    <p class="small"><?= e($role['description']) ?></p>

    <?php foreach (ALL_PERMISSIONS as $permission => $label): ?>
      <div class="checkbox-row" style="margin-bottom:.5rem">
        <input type="checkbox" id="<?= e($role['name'] . '-' . $permission) ?>" name="permissions[]"
               value="<?= e($permission) ?>" <?= in_array($permission, $held, true) ? 'checked' : '' ?>
               <?= $role['name'] === 'admin' ? 'disabled' : '' ?>>
        <label for="<?= e($role['name'] . '-' . $permission) ?>" style="margin:0"><?= e($label) ?>
          <span class="small">(<?= e($permission) ?>)</span></label>
      </div>
    <?php endforeach; ?>

    <?php if ($role['name'] !== 'admin'): ?>
      <button type="submit" style="margin-top:1rem">Save <?= e($role['name']) ?> permissions</button>
    <?php else: ?>
      <p class="small">The admin role is fixed, so nobody can lock themselves out.</p>
    <?php endif; ?>
  </form>
<?php endforeach; ?>

<?php include __DIR__ . '/../../app/footer.php'; ?>
