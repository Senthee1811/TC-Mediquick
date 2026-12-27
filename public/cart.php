<?php
require __DIR__ . '/../app/bootstrap.php';

if (is_post()) {
    csrf_check();                                   // every form that changes data
    $action    = post('action');
    $productId = (int)post('product_id');

    if ($action === 'add') {
        $quantity = max(1, (int)post('quantity', '1'));
        cart_add($productId, $quantity) ? flash('Added to your cart.') : flash('That product is no longer sold.', 'error');
    } elseif ($action === 'update') {
        cart_set($productId, (int)post('quantity'));
        flash('Cart updated.');
    } elseif ($action === 'remove') {
        cart_set($productId, 0);
        flash('Item removed.');
    } elseif ($action === 'clear') {
        cart_clear();
        flash('Cart emptied.');
    }
    redirect('/cart.php');                          // redirect stops a refresh resending the form
}

$summary    = cart_summary();
$page_title = 'Your cart';
include __DIR__ . '/../app/header.php';
?>

<h1>Your cart</h1>

<?php foreach ($summary['problems'] as $problem): ?>
  <p class="flash flash-warning"><?= e($problem) ?></p>
<?php endforeach; ?>

<?php if (!$summary['lines']): ?>
  <div class="panel">
    <h2>Your cart is empty</h2>
    <p>Browse the shelves and add what you need.</p>
    <p><a class="button" href="<?= url('/products.php') ?>">Start shopping</a></p>
  </div>
<?php else: ?>

<div class="layout-two" style="grid-template-columns: 1fr 20rem;">
  <div class="table-scroll">
    <table>
      <caption>Items in your cart</caption>
      <thead>
        <tr><th scope="col">Product</th><th scope="col">Price</th><th scope="col">Quantity</th>
            <th scope="col" class="numeric">Line total</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr>
      </thead>
      <tbody>
      <?php foreach ($summary['lines'] as $line): ?>
        <?php $product = $line['product']; ?>
        <tr>
          <td>
            <a href="<?= url('/product.php?id=' . (int)$product['id']) ?>"><?= e($product['name']) ?></a>
            <?php if ((int)$product['requires_prescription'] === 1): ?>
              <br><span class="rx-tag">Prescription needed</span>
            <?php endif; ?>
          </td>
          <td><?= e(money($product['price'])) ?></td>
          <td>
            <form method="post" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
              <label class="visually-hidden" for="qty-<?= (int)$product['id'] ?>">Quantity of <?= e($product['name']) ?></label>
              <input type="number" id="qty-<?= (int)$product['id'] ?>" name="quantity" value="<?= (int)$line['quantity'] ?>"
                     min="1" max="<?= (int)$product['stock'] ?>" style="width:5.5rem" data-autosubmit>
            </form>
          </td>
          <td class="numeric"><?= e(money($line['line_total'])) ?></td>
          <td>
            <form method="post" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
              <button class="button button-small button-quiet" type="submit">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <form method="post" class="inline-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="clear">
      <button class="button button-small button-quiet" type="submit" data-confirm="Empty the whole cart?">Empty cart</button>
    </form>
    <a class="button button-small button-quiet" href="<?= url('/products.php') ?>">Keep shopping</a>
  </div>

  <aside class="panel">
    <h2>Summary</h2>
    <div class="summary-row"><span>Subtotal</span><span><?= e(money($summary['subtotal'])) ?></span></div>
    <div class="summary-row"><span>Delivery</span>
      <span><?= $summary['delivery'] > 0 ? e(money($summary['delivery'])) : 'Free' ?></span></div>
    <div class="summary-row total"><span>Total</span><span><?= e(money($summary['total'])) ?></span></div>

    <?php if ($summary['needs_prescription']): ?>
      <p class="flash flash-warning">Your cart has prescription-only medicine. You will attach the prescription at checkout, and a pharmacist checks it before you pay.</p>
    <?php endif; ?>

    <p style="margin-top:1rem"><a class="button" href="<?= url('/checkout.php') ?>">Go to checkout</a></p>
    <p class="small">Prices are confirmed from our database at checkout.</p>
  </aside>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../app/footer.php'; ?>
