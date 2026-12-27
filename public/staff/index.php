<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('view_staff_area');
$expired = cancel_expired_orders();      // a live shop would do this on a schedule
if ($expired > 0) {
    flash($expired . ' unpaid order' . ($expired === 1 ? ' was' : 's were') . ' cancelled and the stock returned.', 'warning');
}

$counts     = order_counts();
$pending    = pending_prescriptions();
$lowStock   = low_stock_products();
$openInq    = all_inquiries('open');
$revenue    = (float)fetch_value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid'");
$page_title = 'Staff overview';
include __DIR__ . '/../../app/header.php';
?>

<h1>Staff overview</h1>
<p><a href="<?= url('/staff/prescriptions.php') ?>">Prescription queue</a> &middot;
   <a href="<?= url('/staff/orders.php') ?>">Orders</a> &middot;
   <a href="<?= url('/staff/products.php') ?>">Products and stock</a> &middot;
   <a href="<?= url('/staff/inquiries.php') ?>">Inquiries</a>
   <?php if (has_permission('manage_users')): ?>
     &middot; <a href="<?= url('/admin/users.php') ?>">Users</a>
     &middot; <a href="<?= url('/admin/roles.php') ?>">Roles</a>
     &middot; <a href="<?= url('/admin/categories.php') ?>">Categories</a>
   <?php endif; ?>
</p>

<section class="stat-grid">
  <div class="stat"><span class="figure"><?= count($pending) ?></span><span class="caption">Prescriptions to check</span></div>
  <div class="stat"><span class="figure"><?= (int)$counts['awaiting_payment'] ?></span><span class="caption">Awaiting payment</span></div>
  <div class="stat"><span class="figure"><?= (int)$counts['paid'] + (int)$counts['packed'] ?></span><span class="caption">To pack and send</span></div>
  <div class="stat"><span class="figure"><?= count($lowStock) ?></span><span class="caption">Low on stock</span></div>
  <div class="stat"><span class="figure"><?= count($openInq) ?></span><span class="caption">Open inquiries</span></div>
  <div class="stat"><span class="figure"><?= e(number_format($revenue)) ?></span><span class="caption">Paid, <?= e(config('currency')) ?></span></div>
</section>

<div class="layout-two" style="grid-template-columns: 1fr 1fr; margin-top:2rem">
  <section class="panel">
    <h2>Prescriptions waiting</h2>
    <?php if (!$pending): ?>
      <p>The queue is clear.</p>
    <?php else: ?>
      <?php foreach (array_slice($pending, 0, 5) as $prescription): ?>
        <div class="summary-row">
          <span>Order #<?= (int)$prescription['order_id'] ?> &middot; <?= e($prescription['customer_name']) ?>
            <br><span class="small"><?= e(pretty_date($prescription['created_at'])) ?></span></span>
          <a class="button button-small" href="<?= url('/staff/prescriptions.php') ?>">Check</a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2>Low stock</h2>
    <?php if (!$lowStock): ?>
      <p>Every product is above its reorder level.</p>
    <?php else: ?>
      <?php foreach (array_slice($lowStock, 0, 6) as $product): ?>
        <div class="summary-row">
          <span><?= e($product['name']) ?></span>
          <span class="<?= (int)$product['stock'] === 0 ? 'stock-out' : 'stock-low' ?>">
            <?= (int)$product['stock'] ?> left (reorder at <?= (int)$product['reorder_level'] ?>)</span>
        </div>
      <?php endforeach; ?>
      <p style="margin-top:1rem"><a class="button button-small button-quiet" href="<?= url('/staff/products.php?low_stock=1') ?>">Manage stock</a></p>
    <?php endif; ?>
  </section>
</div>

<section class="panel">
  <h2>Orders by status</h2>
  <div class="table-scroll">
    <table>
      <thead><tr><?php foreach (ORDER_STATUSES as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
      <tbody><tr><?php foreach (ORDER_STATUSES as $key => $label): ?>
        <td><a href="<?= url('/staff/orders.php?status=' . e($key)) ?>"><?= (int)$counts[$key] ?></a></td>
      <?php endforeach; ?></tr></tbody>
    </table>
  </div>
</section>

<?php include __DIR__ . '/../../app/footer.php'; ?>
