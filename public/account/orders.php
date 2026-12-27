<?php
require __DIR__ . '/../../app/bootstrap.php';

$user       = require_customer();
$orders     = customer_orders((int)$user['id']);
$page_title = 'My orders';
include __DIR__ . '/../../app/header.php';
?>

<h1>My orders</h1>
<p><a href="<?= url('/account/profile.php') ?>">Profile</a> &middot;
   <a href="<?= url('/account/prescriptions.php') ?>">My prescriptions</a> &middot;
   <a href="<?= url('/account/inquiries.php') ?>">My inquiries</a> &middot;
   <a href="<?= url('/account/notifications.php') ?>">Notifications</a></p>

<?php if (!$orders): ?>
  <div class="panel">
    <h2>No orders yet</h2>
    <p>When you place an order it will appear here with its delivery status.</p>
    <p><a class="button" href="<?= url('/products.php') ?>">Start shopping</a></p>
  </div>
<?php else: ?>
  <div class="table-scroll">
    <table>
      <caption><?= count($orders) ?> order<?= count($orders) === 1 ? '' : 's' ?></caption>
      <thead><tr>
        <th scope="col">Order</th><th scope="col">Placed</th><th scope="col">Total</th>
        <th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th>
      </tr></thead>
      <tbody>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td>#<?= (int)$order['id'] ?><?= $order['requires_prescription'] ? '<br><span class="rx-tag">Prescription</span>' : '' ?></td>
          <td><?= e(pretty_date($order['created_at'])) ?></td>
          <td><?= e(money($order['total'])) ?></td>
          <td><span class="status status-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span></td>
          <td class="row-actions">
            <a class="button button-small button-quiet" href="<?= url('/account/order.php?id=' . (int)$order['id']) ?>">View</a>
            <?php if ($order['status'] === 'awaiting_payment'): ?>
              <a class="button button-small" href="<?= url('/pay.php?id=' . (int)$order['id']) ?>">Pay now</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../../app/footer.php'; ?>
