<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('manage_orders');
$staff = current_user();

if (is_post()) {
    csrf_check();
    $orderId   = (int)post('order_id');
    $newStatus = post('status');
    set_order_status($orderId, $newStatus, (int)$staff['id'], post('note'))
        ? flash('Order #' . $orderId . ' is now ' . strtolower(status_label($newStatus)) . '.')
        : flash('That status change is not allowed from the order\'s current step.', 'error');
    redirect('/staff/orders.php' . (query('status') ? '?status=' . urlencode(query('status')) : ''));
}

$expired = cancel_expired_orders();
if ($expired > 0) {
    flash($expired . ' unpaid order(s) were cancelled and the stock returned.', 'warning');
}

$filter     = query('status');
$orders     = staff_orders($filter ?: null);
$page_title = 'Orders';
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/index.php') ?>">&larr; Staff overview</a></p>
<h1>Orders</h1>

<p class="row-actions">
  <a class="button button-small <?= $filter === '' ? '' : 'button-quiet' ?>" href="<?= url('/staff/orders.php') ?>">All</a>
  <?php foreach (ORDER_STATUSES as $key => $label): ?>
    <a class="button button-small <?= $filter === $key ? '' : 'button-quiet' ?>"
       href="<?= url('/staff/orders.php?status=' . e($key)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</p>

<div class="table-scroll">
  <table>
    <caption><?= count($orders) ?> order<?= count($orders) === 1 ? '' : 's' ?></caption>
    <thead><tr>
      <th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Placed</th>
      <th scope="col">Total</th><th scope="col">Status</th><th scope="col">Next step</th>
    </tr></thead>
    <tbody>
    <?php foreach ($orders as $order): ?>
      <tr>
        <td><a href="<?= url('/staff/order.php?id=' . (int)$order['id']) ?>">#<?= (int)$order['id'] ?></a>
          <?= $order['requires_prescription'] ? '<br><span class="rx-tag">Rx</span>' : '' ?></td>
        <td><?= e($order['customer_name']) ?></td>
        <td><?= e(pretty_date($order['created_at'])) ?></td>
        <td><?= e(money($order['total'])) ?></td>
        <td><span class="status status-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span></td>
        <td>
          <?php $next = ALLOWED_NEXT[$order['status']] ?? []; ?>
          <?php if (!$next): ?>
            <span class="small">Finished</span>
          <?php else: ?>
            <form method="post" class="row-actions">
              <?= csrf_field() ?>
              <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
              <?php foreach ($next as $status): ?>
                <?php if ($status === 'paid') { continue; }   // only a verified payment sets this ?>
                <button type="submit" name="status" value="<?= e($status) ?>"
                        class="button button-small <?= in_array($status, ['cancelled', 'rejected'], true) ? 'button-quiet' : '' ?>"
                        <?= in_array($status, ['cancelled', 'rejected'], true) ? 'data-confirm="This returns the stock. Continue?"' : '' ?>>
                  <?= e(status_label($status)) ?>
                </button>
              <?php endforeach; ?>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="small">Payment is never set by hand here: an order becomes paid only when the gateway's signed notice is verified.</p>

<?php include __DIR__ . '/../../app/footer.php'; ?>
