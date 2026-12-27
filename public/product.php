<?php
require __DIR__ . '/../app/bootstrap.php';

$product = get_product((int)query('id', '0'));
if (!$product) {
    abort(404, 'That product is not on our shelves.');
}
$related    = find_products(['category' => $product['category_id'], 'per_page' => 3])['items'];
$page_title = $product['name'];
include __DIR__ . '/../app/header.php';
?>

<nav class="small" aria-label="Breadcrumb">
  <a href="<?= url('/products.php') ?>">Products</a> /
  <a href="<?= url('/products.php?category=' . (int)$product['category_id']) ?>"><?= e($product['category_name']) ?></a>
</nav>

<h1><?= e($product['name']) ?></h1>

<div class="layout-two" style="grid-template-columns: 1fr 18rem;">
  <div>
    <!-- The dispensing label: the one memorable element, used here and on orders -->
    <section class="label-panel" aria-label="Dispensing label">
      <div class="label-head">
        <strong><?= e($product['name']) ?></strong>
        <?php if ((int)$product['requires_prescription'] === 1): ?>
          <span class="rx-tag">Prescription needed</span>
        <?php else: ?>
          <span class="otc-tag">No prescription</span>
        <?php endif; ?>
      </div>
      <dl>
        <dt>How to take it</dt>
        <dd><?= e($product['dosage'] ?: 'Follow the directions on the pack, or ask our pharmacist.') ?></dd>
        <dt>What it is for</dt>
        <dd><?= e($product['description']) ?></dd>
        <dt>Category</dt>
        <dd><?= e($product['category_name']) ?></dd>
        <?php if ($product['expiry_date']): ?>
          <dt>Use before</dt>
          <dd><?= e(date('F Y', strtotime($product['expiry_date']))) ?></dd>
        <?php endif; ?>
      </dl>
      <?php if ($product['safety_info']): ?>
        <p class="label-warning"><strong>Safety:</strong> <?= e($product['safety_info']) ?></p>
      <?php endif; ?>
    </section>

    <?php if ($related): ?>
      <section class="shelf">
        <div class="shelf-head"><h2>Also in <?= e($product['category_name']) ?></h2></div>
        <?php foreach ($related as $other) { if ((int)$other['id'] !== (int)$product['id']) { product_row($other); } } ?>
      </section>
    <?php endif; ?>
  </div>

  <aside class="panel">
    <p class="price"><?= e(money($product['price'])) ?></p>
    <p><?= stock_note($product) ?></p>

    <?php if ((int)$product['stock'] > 0): ?>
      <form method="post" action="<?= url('/cart.php') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
        <div class="field">
          <label for="quantity">Quantity</label>
          <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= (int)$product['stock'] ?>">
        </div>
        <button type="submit">Add to cart</button>
      </form>
    <?php else: ?>
      <p class="small">We are waiting on new stock. Please check again soon or <a href="<?= url('/contact.php') ?>">ask us</a>.</p>
    <?php endif; ?>

    <?php if ((int)$product['requires_prescription'] === 1): ?>
      <p class="flash flash-warning" style="margin-top:1.5rem">A pharmacist must check your prescription before this order can be paid for.</p>
    <?php endif; ?>
  </aside>
</div>

<?php include __DIR__ . '/../app/footer.php'; ?>
