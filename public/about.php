<?php
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'About MediQuick';
include __DIR__ . '/../app/header.php';
?>
<h1>About MediQuick</h1>
<div class="layout-two" style="grid-template-columns: 1fr 20rem;">
  <div>
    <p>MediQuick is a community pharmacy on Galle Road, Colombo. We opened the counter in 2012 and added online ordering so that regular customers, and anyone who cannot easily get to a pharmacy, can order the same medicines and have them delivered.</p>
    <h2>How we handle prescriptions</h2>
    <p>Prescription-only medicine is never released on a customer's word alone. You attach a photo or a PDF of the prescription, a registered pharmacist reads it against the order, and only then can the order be paid for. If something does not match, we reject the order with a reason and nothing is charged.</p>
    <h2>Your prescription file</h2>
    <p>Prescription files are health records. They are stored outside the website folder, so nobody can reach one by guessing a web address, and every request for a file is checked against the account that owns it.</p>
    <h2>Delivery</h2>
    <p>We deliver across Sri Lanka. Delivery is <?= e(money(config('orders.delivery_fee'))) ?>, and free over <?= e(money(config('orders.free_delivery_over'))) ?>. Orders that are not paid within <?= (int)config('orders.unpaid_hours') ?> hours are cancelled and the stock goes back on the shelf.</p>
  </div>
  <aside class="panel panel-tint">
    <h2>Please note</h2>
    <p>This site was built as a university coursework project. The products, prices, prescriptions and accounts are sample data, and payments run in test mode, so no real money moves and no real medicine is dispensed.</p>
  </aside>
</div>
<?php include __DIR__ . '/../app/footer.php'; ?>
