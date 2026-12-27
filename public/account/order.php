<?php
require __DIR__ . '/../../app/bootstrap.php';

$user  = require_customer();
$order = get_order((int)query('id', '0'), (int)$user['id']);     // the customer id is in the query
if (!$order) {
    abort(404, 'We could not find that order.');
}

// Upload a prescription later, or replace a rejected one.
if (is_post() && post('action') === 'upload') {
    csrf_check();
    if (!in_array($order['status'], ['pending_review', 'awaiting_payment'], true)) {
        abort(403, 'This order can no longer take a new prescription.');
    }
    [$id, $uploadError] = store_prescription($_FILES['prescription'] ?? [], (int)$order['id'], (int)$user['id']);
    flash($id ? 'Your prescription was uploaded. A pharmacist will check it.' : $uploadError, $id ? 'success' : 'error');
    redirect('/account/order.php?id=' . (int)$order['id']);
}

if (is_post() && post('action') === 'cancel') {
    csrf_check();
    set_order_status((int)$order['id'], 'cancelled', (int)$user['id'], 'Cancelled by the customer')
        ? flash('Order #' . (int)$order['id'] . ' was cancelled and the stock returned.')
        : flash('That order can no longer be cancelled.', 'error');
    redirect('/account/order.php?id=' . (int)$order['id']);
}

$items         = order_items((int)$order['id']);
$history       = order_history((int)$order['id']);
$prescriptions = order_prescriptions((int)$order['id']);
$payment       = payment_for_order((int)$order['id']);
$page_title    = 'Order #' . $order['id'];
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/account/orders.php') ?>">&larr; All my orders</a></p>
<h1>Order #<?= (int)$order['id'] ?>
  <span class="status status-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span>
</h1>

<div class="layout-two" style="grid-template-columns: 1fr 20rem;">
  <div>
    <section class="label-panel" aria-label="Order label">
      <div class="label-head">
        <strong>Order #<?= (int)$order['id'] ?></strong>
        <span class="small"><?= e(pretty_date($order['created_at'])) ?></span>
      </div>
      <dl>
        <dt>Deliver to</dt><dd><?= nl2br(e($order['delivery_address'])) ?></dd>
        <dt>Contact</dt><dd><?= e($order['contact_phone']) ?></dd>
        <dt>Items</dt>
        <dd>
          <?php foreach ($items as $item): ?>
            <div class="summary-row">
              <span><?= e($item['product_name']) ?> &times; <?= (int)$item['quantity'] ?>
                <span class="small">at <?= e(money($item['unit_price'])) ?> each</span></span>
              <span><?= e(money($item['unit_price'] * $item['quantity'])) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="summary-row total"><span>Total paid or due</span><span><?= e(money($order['total'])) ?></span></div>
        </dd>
      </dl>
      <p class="small">Item names and prices are the ones recorded when you ordered, so later price changes never alter this order.</p>
    </section>

    <?php if ($order['requires_prescription']): ?>
      <section class="panel">
        <h2>Prescription</h2>
        <?php if (!$prescriptions): ?>
          <p class="flash flash-warning">This order needs a prescription before a pharmacist can clear it.</p>
        <?php endif; ?>

        <?php foreach ($prescriptions as $prescription): ?>
          <div class="summary-row">
            <span>
              <a href="<?= url('/prescription-file.php?id=' . (int)$prescription['id']) ?>" target="_blank" rel="noopener">
                <?= e($prescription['original_name']) ?></a>
              <span class="small">uploaded <?= e(pretty_date($prescription['created_at'])) ?></span>
              <?php if ($prescription['review_note']): ?>
                <br><span class="small">Pharmacist: <?= e($prescription['review_note']) ?></span>
              <?php endif; ?>
            </span>
            <span class="status status-<?= $prescription['status'] === 'approved' ? 'paid' : ($prescription['status'] === 'rejected' ? 'rejected' : 'pending_review') ?>">
              <?= e(ucfirst($prescription['status'])) ?></span>
          </div>
        <?php endforeach; ?>

        <?php if (in_array($order['status'], ['pending_review', 'awaiting_payment'], true)): ?>
          <form method="post" enctype="multipart/form-data" style="margin-top:1rem">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <div class="field">
              <label for="prescription">Upload<?= $prescriptions ? ' another' : '' ?> prescription</label>
              <input type="file" id="prescription" name="prescription" accept=".jpg,.jpeg,.png,.pdf" data-max-mb="5" required>
              <p class="hint" id="upload-note">JPG, PNG or PDF, up to 5 MB.</p>
            </div>
            <button type="submit">Upload</button>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>

  <aside>
    <div class="panel">
      <h2>Progress</h2>
      <?php order_timeline($order, $history); ?>
    </div>

    <?php if ($order['status'] === 'awaiting_payment'): ?>
      <div class="panel panel-tint">
        <h2>Payment</h2>
        <p>Your order is cleared and ready to pay.</p>
        <p><a class="button" href="<?= url('/pay.php?id=' . (int)$order['id']) ?>">Pay <?= e(money($order['total'])) ?></a></p>
        <p class="small">Unpaid orders are cancelled after <?= (int)config('orders.unpaid_hours') ?> hours and the stock is returned.</p>
      </div>
    <?php elseif ($payment && $payment['status'] === 'paid'): ?>
      <div class="panel panel-tint">
        <h2>Payment</h2>
        <p>Paid <?= e(money($payment['amount'])) ?> on <?= e(pretty_date($payment['paid_at'])) ?>.</p>
        <p class="small">Reference <?= e($payment['provider_ref']) ?></p>
      </div>
    <?php elseif ($order['status'] === 'rejected'): ?>
      <div class="panel">
        <h2>Prescription not accepted</h2>
        <p>A pharmacist could not accept this prescription, so nothing was charged and the stock was returned. Please check the note above, or <a href="<?= url('/contact.php') ?>">ask us</a>.</p>
      </div>
    <?php endif; ?>

    <?php if (in_array($order['status'], ['pending_review', 'awaiting_payment'], true)): ?>
      <form method="post" class="panel">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <button type="submit" class="button button-quiet button-small"
                data-confirm="Cancel this order? The items go back on the shelf.">Cancel this order</button>
      </form>
    <?php endif; ?>
  </aside>
</div>

<?php include __DIR__ . '/../../app/footer.php'; ?>
