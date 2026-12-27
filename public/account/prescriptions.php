<?php
require __DIR__ . '/../../app/bootstrap.php';

$user          = require_customer();
$prescriptions = customer_prescriptions((int)$user['id']);
$page_title    = 'My prescriptions';
include __DIR__ . '/../../app/header.php';
?>

<h1>My prescriptions</h1>
<p class="small">Files are stored privately. Only you and our pharmacists can open them.</p>

<?php if (!$prescriptions): ?>
  <div class="panel">
    <h2>Nothing uploaded yet</h2>
    <p>You attach a prescription at checkout when your cart has prescription-only medicine.</p>
    <p><a class="button" href="<?= url('/products.php?prescription=1') ?>">Prescription medicines</a></p>
  </div>
<?php else: ?>
  <div class="table-scroll">
    <table>
      <caption><?= count($prescriptions) ?> file<?= count($prescriptions) === 1 ? '' : 's' ?></caption>
      <thead><tr><th scope="col">File</th><th scope="col">Order</th><th scope="col">Uploaded</th>
                 <th scope="col">Result</th><th scope="col">Pharmacist's note</th></tr></thead>
      <tbody>
      <?php foreach ($prescriptions as $prescription): ?>
        <tr>
          <td><a href="<?= url('/prescription-file.php?id=' . (int)$prescription['id']) ?>" target="_blank" rel="noopener"><?= e($prescription['original_name']) ?></a></td>
          <td><a href="<?= url('/account/order.php?id=' . (int)$prescription['order_id']) ?>">#<?= (int)$prescription['order_id'] ?></a></td>
          <td><?= e(pretty_date($prescription['created_at'])) ?></td>
          <td><span class="status status-<?= $prescription['status'] === 'approved' ? 'paid' : ($prescription['status'] === 'rejected' ? 'rejected' : 'pending_review') ?>"><?= e(ucfirst($prescription['status'])) ?></span></td>
          <td><?= e($prescription['review_note'] ?: '-') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../../app/footer.php'; ?>
