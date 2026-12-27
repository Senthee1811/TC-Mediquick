<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('manage_products');

if (is_post()) {
    csrf_check();
    $action    = post('action');
    $productId = (int)post('product_id');

    if ($action === 'stock' && has_permission('manage_stock')) {
        adjust_stock($productId, (int)post('stock'));
        flash('Stock updated.');
    } elseif ($action === 'hide') {
        set_product_active($productId, false);
        flash('The product is hidden from the shop. Past orders still show it.');
    } elseif ($action === 'show') {
        set_product_active($productId, true);
        flash('The product is back in the shop.');
    }
    redirect('/staff/products.php' . (query('low_stock') ? '?low_stock=1' : ''));
}

$result = find_products([
    'include_hidden' => true,
    'search'         => query('search'),
    'category'       => query('category'),
    'low_stock'      => query('low_stock'),
    'per_page'       => 200,
    'sort'           => 'name',
]);
$categories = all_categories();
$page_title = 'Products and stock';
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/index.php') ?>">&larr; Staff overview</a></p>
<h1>Products and stock</h1>

<div class="panel">
  <form method="get" class="filters">
    <div class="field" style="margin:0">
      <label for="search">Search</label>
      <input type="search" id="search" name="search" value="<?= e(query('search')) ?>">
    </div>
    <div class="field" style="margin:0">
      <label for="category">Category</label>
      <select id="category" name="category">
        <option value="">All</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= (int)$category['id'] ?>" <?= query('category') === (string)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field checkbox-row" style="margin:0">
      <input type="checkbox" id="low_stock" name="low_stock" value="1" <?= query('low_stock') ? 'checked' : '' ?>>
      <label for="low_stock" style="margin:0">Low stock only</label>
    </div>
    <div><button type="submit">Filter</button></div>
    <div><a class="button button-quiet" href="<?= url('/staff/product-edit.php') ?>">Add a product</a></div>
  </form>
</div>

<div class="table-scroll">
  <table>
    <caption><?= (int)$result['total'] ?> products</caption>
    <thead><tr>
      <th scope="col">Product</th><th scope="col">Category</th><th scope="col">Price</th>
      <th scope="col">Stock</th><th scope="col">Rx</th><th scope="col">Shown</th><th scope="col">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $product): ?>
      <tr>
        <td><a href="<?= url('/staff/product-edit.php?id=' . (int)$product['id']) ?>"><?= e($product['name']) ?></a>
          <?php if ($product['expiry_date'] && strtotime($product['expiry_date']) < strtotime('+3 months')): ?>
            <br><span class="stock-low small">Expires <?= e(date('M Y', strtotime($product['expiry_date']))) ?></span>
          <?php endif; ?></td>
        <td><?= e($product['category_name']) ?></td>
        <td><?= e(money($product['price'])) ?></td>
        <td>
          <form method="post" class="row-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="stock">
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <label class="visually-hidden" for="stock-<?= (int)$product['id'] ?>">Stock for <?= e($product['name']) ?></label>
            <input type="number" id="stock-<?= (int)$product['id'] ?>" name="stock" min="0" value="<?= (int)$product['stock'] ?>" style="width:5.5rem">
            <button type="submit" class="button button-small button-quiet">Save</button>
          </form>
          <?php if ((int)$product['stock'] <= (int)$product['reorder_level']): ?>
            <span class="<?= (int)$product['stock'] === 0 ? 'stock-out' : 'stock-low' ?> small">Reorder at <?= (int)$product['reorder_level'] ?></span>
          <?php endif; ?>
        </td>
        <td><?= (int)$product['requires_prescription'] === 1 ? '<span class="rx-tag">Yes</span>' : 'No' ?></td>
        <td><?= (int)$product['is_active'] === 1 ? 'Yes' : 'Hidden' ?></td>
        <td class="row-actions">
          <a class="button button-small button-quiet" href="<?= url('/staff/product-edit.php?id=' . (int)$product['id']) ?>">Edit</a>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= (int)$product['is_active'] === 1 ? 'hide' : 'show' ?>">
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <button type="submit" class="button button-small button-quiet">
              <?= (int)$product['is_active'] === 1 ? 'Hide' : 'Show' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="small">Products are hidden, never deleted, so past orders still show what was bought.</p>

<?php include __DIR__ . '/../../app/footer.php'; ?>
