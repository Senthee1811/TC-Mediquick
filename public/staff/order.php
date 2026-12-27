<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('manage_orders');
$order = get_order((int)query('id', '0'));
if (!$order) {
    abort(404, 'We could not find that order.');
}

$items         = order_items((int)$order['id']);
$history       = order_history((int)$order['id']);
$prescriptions = order_prescriptions((int)$order['id']);
$payment       = payment_for_order((int)$order['id']);
$page_title    = 'Order #' . $order['id'];
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/orders.php') ?>">&larr; All orders</a></p>
<h1>Order #<?= (int)$order['id'] ?>
  <span class="status status-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span></h1>

<div class="layout-two" style="grid-template-columns: 1fr 20rem;">
  <div>
    <section class="label-panel">
      <div class="label-head"><strong><?= e($order['customer_name']) ?></strong>
        <span class="small"><?= e($order['customer_email']) ?></span></div>
      <dl>
        <dt>Deliver to</dt><dd><?= nl2br(e($order['delivery_address'])) ?></dd>
        <dt>Phone</dt><dd><?= e($order['contact_phone']) ?></dd>
        <dt>Items</dt>
        <dd><?php foreach ($items as $item): ?>
              <div class="summary-row"><span><?= e($item['product_name']) ?> &times; <?= (int)$item['quantity'] ?></span>
              <span><?= e(money($item['unit_price'] * $item['quantity'])) ?></span></div>
            <?php endforeach; ?>
            <div class="summary-row total"><span>Total</span><span><?= e(money($order['total'])) ?></span></div></dd>
      </dl>
    </section>

    <?php if ($prescriptions): ?>
      <section class="panel">
        <h2>Prescriptions</h2>
        <?php foreach ($prescriptions as $prescription): ?>
          <div class="summary-row">
            <span><a target="_blank" rel="noopener" href="<?= url('/prescription-file.php?id=' . (int)$prescription['id']) ?>"><?= e($prescription['original_name']) ?></a>
              <br><span class="small"><?= e(pretty_date($prescription['created_at'])) ?><?= $prescription['review_note'] ? ' &middot; ' . e($prescription['review_note']) : '' ?></span></span>
            <span class="status status-<?= $prescription['status'] === 'approved' ? 'paid' : ($prescription['status'] === 'rejected' ? 'rejected' : 'pending_review') ?>"><?= e(ucfirst($prescription['status'])) ?></span>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <section class="panel">
      <h2>History</h2>
      <div class="table-scroll">
        <table>
          <thead><tr><th scope="col">When</th><th scope="col">Status</th><th scope="col">By</th><th scope="col">Note</th></tr></thead>
          <tbody>
          <?php foreach ($history as $entry): ?>
            <tr><td><?= e(pretty_date($entry['changed_at'])) ?></td>
                <td><?= e(status_label($entry['status'])) ?></td>
                <td><?= e($entry['changed_by_name'] ?: 'System') ?></td>
                <td><?= e($entry['note'] ?: '-') ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <aside>
    <div class="panel"><h2>Progress</h2><?php order_timeline($order, $history); ?></div>
    <div class="panel">
      <h2>Payment</h2>
      <?php if ($payment): ?>
        <p><?= e(ucfirst($payment['status'])) ?> &middot; <?= e(money($payment['amount'])) ?><br>
           <span class="small">Reference <?= e($payment['provider_ref']) ?><?= $payment['paid_at'] ? ', paid ' . e(pretty_date($payment['paid_at'])) : '' ?></span></p>
      <?php else: ?>
        <p class="small">No payment attempt yet.</p>
      <?php endif; ?>
    </div>
  </aside>
</div>

<?php include __DIR__ . '/../../app/footer.php'; ?>
