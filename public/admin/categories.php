<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('manage_categories');

if (is_post()) {
    csrf_check();
    $action      = post('action');
    $name        = post('name');
    $description = post('description');

    if ($action === 'create') {
        if (strlen($name) < 3) {
            flash('Give the category a name of at least 3 characters.', 'error');
        } elseif (fetch_value('SELECT id FROM categories WHERE name = ?', [$name])) {
            flash('That category already exists.', 'error');
        } else {
            q('INSERT INTO categories (name, description) VALUES (?,?)', [$name, $description]);
            flash('Category added.');
        }
    } elseif ($action === 'update') {
        q('UPDATE categories SET name = ?, description = ? WHERE id = ?', [$name, $description, (int)post('category_id')]);
        flash('Category saved.');
    } elseif ($action === 'delete') {
        $categoryId = (int)post('category_id');
        $inUse      = (int)fetch_value('SELECT COUNT(*) FROM products WHERE category_id = ?', [$categoryId]);
        if ($inUse > 0) {
            flash('That category still holds ' . $inUse . ' product(s), so it was kept.', 'error');
        } else {
            q('DELETE FROM categories WHERE id = ?', [$categoryId]);
            flash('Category removed.');
        }
    }
    redirect('/admin/categories.php');
}

$categories = fetch_all(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
       FROM categories c ORDER BY c.name'
);
$page_title = 'Categories';
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/index.php') ?>">&larr; Staff overview</a></p>
<h1>Categories</h1>

<div class="layout-two" style="grid-template-columns: 1fr 22rem;">
  <div>
    <?php foreach ($categories as $category): ?>
      <form method="post" class="panel">
        <?= csrf_field() ?>
        <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
        <div class="field">
          <label for="name-<?= (int)$category['id'] ?>">Name</label>
          <input type="text" id="name-<?= (int)$category['id'] ?>" name="name" value="<?= e($category['name']) ?>" required>
        </div>
        <div class="field">
          <label for="desc-<?= (int)$category['id'] ?>">Description</label>
          <input type="text" id="desc-<?= (int)$category['id'] ?>" name="description" value="<?= e($category['description']) ?>">
        </div>
        <p class="small"><?= (int)$category['product_count'] ?> product(s) in this category.</p>
        <div class="row-actions">
          <button type="submit" name="action" value="update" class="button button-small">Save</button>
          <button type="submit" name="action" value="delete" class="button button-small button-quiet"
                  data-confirm="Remove this category?">Remove</button>
        </div>
      </form>
    <?php endforeach; ?>
  </div>

  <form method="post" class="panel">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <h2>Add a category</h2>
    <div class="field">
      <label for="new-name">Name</label>
      <input type="text" id="new-name" name="name" required>
    </div>
    <div class="field">
      <label for="new-desc">Description</label>
      <input type="text" id="new-desc" name="description">
    </div>
    <button type="submit">Add category</button>
  </form>
</div>

<?php include __DIR__ . '/../../app/footer.php'; ?>
