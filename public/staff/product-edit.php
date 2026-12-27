<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('manage_products');

$id      = (int)query('id', '0');
$product = $id ? get_product($id, true) : null;
if ($id && !$product) {
    abort(404, 'That product does not exist.');
}

if (is_post()) {
    csrf_check();
    [$savedId, $errors] = save_product($_POST, $id ?: null);
    if ($errors) {
        remember_input($_POST, $errors);
        flash('Please correct the highlighted fields.', 'error');
        redirect('/staff/product-edit.php' . ($id ? '?id=' . $id : ''));
    }
    flash($id ? 'Product saved.' : 'Product added to the catalogue.');
    redirect('/staff/products.php');
}

$categories = all_categories();
$page_title = $product ? 'Edit ' . $product['name'] : 'Add a product';
include __DIR__ . '/../../app/header.php';

$value = function (string $field, $default = '') use ($product) {
    return old($field, (string)($product[$field] ?? $default));
};
?>

<p class="small"><a href="<?= url('/staff/products.php') ?>">&larr; Products and stock</a></p>
<h1><?= e($page_title) ?></h1>

<form method="post" class="panel" style="max-width:44rem" data-validate>
  <?= csrf_field() ?>

  <div class="field <?= error_for('name') ? 'field-error' : '' ?>">
    <label for="name">Product name</label>
    <input type="text" id="name" name="name" required data-min-length="3" value="<?= e($value('name')) ?>">
    <?php if ($m = error_for('name')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field <?= error_for('category_id') ? 'field-error' : '' ?>">
    <label for="category_id">Category</label>
    <select id="category_id" name="category_id" required>
      <option value="">Choose a category</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= (int)$category['id'] ?>" <?= $value('category_id') === (string)$category['id'] ? 'selected' : '' ?>>
          <?= e($category['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($m = error_for('category_id')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
  </div>

  <div class="field">
    <label for="description">Description</label>
    <textarea id="description" name="description"><?= e($value('description')) ?></textarea>
  </div>

  <div class="field">
    <label for="dosage">How to take it</label>
    <textarea id="dosage" name="dosage"><?= e($value('dosage')) ?></textarea>
    <p class="hint">This appears on the dispensing label on the product page.</p>
  </div>

  <div class="field">
    <label for="safety_info">Safety information</label>
    <textarea id="safety_info" name="safety_info"><?= e($value('safety_info')) ?></textarea>
  </div>

  <div class="filters">
    <div class="field <?= error_for('price') ? 'field-error' : '' ?>">
      <label for="price">Price (<?= e(config('currency')) ?>)</label>
      <input type="number" id="price" name="price" step="0.01" min="0" required value="<?= e($value('price')) ?>">
      <?php if ($m = error_for('price')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('stock') ? 'field-error' : '' ?>">
      <label for="stock">Stock</label>
      <input type="number" id="stock" name="stock" min="0" required value="<?= e($value('stock', '0')) ?>">
      <?php if ($m = error_for('stock')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('reorder_level') ? 'field-error' : '' ?>">
      <label for="reorder_level">Reorder level</label>
      <input type="number" id="reorder_level" name="reorder_level" min="0" required value="<?= e($value('reorder_level', '10')) ?>">
      <?php if ($m = error_for('reorder_level')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('expiry_date') ? 'field-error' : '' ?>">
      <label for="expiry_date">Expiry date</label>
      <input type="date" id="expiry_date" name="expiry_date" value="<?= e($value('expiry_date')) ?>">
      <?php if ($m = error_for('expiry_date')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
  </div>

  <div class="field checkbox-row">
    <input type="checkbox" id="requires_prescription" name="requires_prescription" value="1"
      <?= $value('requires_prescription') === '1' ? 'checked' : '' ?>>
    <label for="requires_prescription">A prescription is needed for this product</label>
  </div>

  <div class="field checkbox-row">
    <input type="checkbox" id="is_active" name="is_active" value="1"
      <?= ($product === null || $value('is_active') === '1') ? 'checked' : '' ?>>
    <label for="is_active">Show this product in the shop</label>
  </div>

  <button type="submit"><?= $product ? 'Save changes' : 'Add product' ?></button>
</form>

<?php include __DIR__ . '/../../app/footer.php'; ?>
