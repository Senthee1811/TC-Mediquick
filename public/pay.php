<?php
/**
 * Payment page. Two modes, set in settings.php:
 *   payhere   - the real sandbox form is posted to PayHere.
 *   simulated - a local test gateway that signs its result exactly as PayHere
 *               would, so the same verification code runs.
 */
require __DIR__ . '/../app/bootstrap.php';

$user  = require_customer();
$order = get_order((int)query('id', '0'), (int)$user['id']);   // own orders only
if (!$order) {
    abort(404, 'We could not find that order.');
}

if (!order_is_payable($order)) {
    flash('Order #' . $order['id'] . ' cannot be paid right now (' . strtolower(status_label($order['status'])) . ').', 'warning');
    redirect('/account/order.php?id=' . $order['id']);
}

$mode = (string)config('payments.mode');

// The local test gateway posts its signed result back here.
if (is_post() && post('action') === 'simulate') {
    csrf_check();
    $reference  = post('provider_ref');
    $statusCode = post('status_code') === '2' ? '2' : '-2';
    $amount     = number_format((float)$order['total'], 2, '.', '');

    $result = handle_gateway_notification([
        'merchant_id'      => config('payments.merchant_id'),
        'order_id'         => $reference,
        'payhere_amount'   => $amount,
        'payhere_currency' => 'LKR',
        'status_code'      => $statusCode,
        'method'           => 'TEST CARD',
        'md5sig'           => payhere_notification_hash($reference, $amount, 'LKR', $statusCode),
    ]);

    if ($statusCode === '2' && $result['ok']) {
        flash('Payment received. Thank you.');
    } elseif ($statusCode === '2') {
        flash('The payment could not be confirmed: ' . $result['message'], 'error');
    } else {
        flash('The payment was declined. Your order is still waiting for payment, so you can try again.', 'warning');
    }
    redirect('/account/order.php?id=' . $order['id']);
}

$payment    = get_or_start_payment($order);
$page_title = 'Pay for order #' . $order['id'];
include __DIR__ . '/../app/header.php';
?>

<h1>Pay for order #<?= (int)$order['id'] ?></h1>

<div class="layout-two" style="grid-template-columns: 1fr 20rem;">
  <div>
    <?php if ($mode === 'payhere'): ?>
      <div class="panel">
        <h2>PayHere sandbox</h2>
        <p>You will be taken to PayHere to pay <?= e(money($order['total'])) ?>. No real money moves in sandbox mode.</p>
        <form method="post" action="<?= e(config('payments.payhere_url')) ?>">
          <?php foreach (payhere_fields($order, $payment['provider_ref']) as $field => $value): ?>
            <input type="hidden" name="<?= e($field) ?>" value="<?= e($value) ?>">
          <?php endforeach; ?>
          <button type="submit">Pay <?= e(money($order['total'])) ?> with PayHere</button>
        </form>
        <p class="small">The result is accepted only from PayHere's own server notice, after its signature is checked.</p>
      </div>
    <?php else: ?>
      <div class="panel">
        <h2>Test payment gateway</h2>
        <p>This stands in for PayHere while the project runs on a local computer with no public address. It signs its result with the merchant secret, so the site checks it in exactly the same way.</p>
        <p><strong>Reference:</strong> <?= e($payment['provider_ref']) ?></p>

        <form method="post" class="row-actions">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="simulate">
          <input type="hidden" name="provider_ref" value="<?= e($payment['provider_ref']) ?>">
          <button type="submit" name="status_code" value="2">Pay <?= e(money($order['total'])) ?></button>
          <button type="submit" name="status_code" value="-2" class="button button-quiet">Decline the card</button>
        </form>
      </div>
      <p class="small">To use the real PayHere sandbox, set <code>payments.mode</code> to <code>payhere</code> in <code>app/settings.php</code> and expose the site with ngrok.</p>
    <?php endif; ?>
  </div>

  <aside class="panel">
    <h2>Order summary</h2>
    <?php foreach (order_items((int)$order['id']) as $item): ?>
      <div class="summary-row">
        <span><?= e($item['product_name']) ?> &times; <?= (int)$item['quantity'] ?></span>
        <span><?= e(money($item['unit_price'] * $item['quantity'])) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="summary-row total"><span>To pay</span><span><?= e(money($order['total'])) ?></span></div>
    <p class="small">Deliver to: <?= e($order['delivery_address']) ?></p>
  </aside>
</div>

<?php include __DIR__ . '/../app/footer.php'; ?>
