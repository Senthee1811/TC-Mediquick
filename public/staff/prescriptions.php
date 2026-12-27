<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('verify_prescriptions');
$staff = current_user();

if (is_post()) {
    csrf_check();
    $prescriptionId = (int)post('prescription_id');
    $decision       = post('decision');
    $note           = post('note');

    if ($decision === 'reject' && strlen($note) < 5) {
        flash('Give the customer a reason before rejecting a prescription.', 'error');
        redirect('/staff/prescriptions.php');
    }
    review_prescription($prescriptionId, $decision === 'approve', (int)$staff['id'], $note)
        ? flash($decision === 'approve'
            ? 'Approved. The customer can now pay.'
            : 'Rejected. The customer was told why, and the stock went back.')
        : flash('That prescription was already dealt with.', 'warning');
    redirect('/staff/prescriptions.php');
}

cancel_expired_orders();
$queue      = pending_prescriptions();
$page_title = 'Prescription queue';
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/index.php') ?>">&larr; Staff overview</a></p>
<h1>Prescription queue</h1>
<p>Open the file, check it against the order, then approve or reject. Nothing is charged until you approve.</p>

<?php if (!$queue): ?>
  <div class="panel"><h2>The queue is clear</h2><p>No prescriptions are waiting.</p></div>
<?php endif; ?>

<?php foreach ($queue as $prescription): ?>
  <?php $items = order_items((int)$prescription['order_id']); ?>
  <section class="label-panel">
    <div class="label-head">
      <strong>Order #<?= (int)$prescription['order_id'] ?> &middot; <?= e($prescription['customer_name']) ?></strong>
      <span class="small">uploaded <?= e(pretty_date($prescription['created_at'])) ?></span>
    </div>

    <div class="layout-two" style="grid-template-columns: 1fr 1fr">
      <div>
        <dl>
          <dt>Items ordered</dt>
          <dd>
            <?php foreach ($items as $item): ?>
              <div class="summary-row"><span><?= e($item['product_name']) ?> &times; <?= (int)$item['quantity'] ?></span>
                <span><?= e(money($item['unit_price'] * $item['quantity'])) ?></span></div>
            <?php endforeach; ?>
            <div class="summary-row total"><span>Total</span><span><?= e(money($prescription['total'])) ?></span></div>
          </dd>
          <dt>Prescription file</dt>
          <dd><a class="button button-small button-quiet" target="_blank" rel="noopener"
                 href="<?= url('/prescription-file.php?id=' . (int)$prescription['id']) ?>">
                Open <?= e($prescription['original_name']) ?></a>
            <span class="small"><?= e(round($prescription['file_size'] / 1024)) ?> KB, <?= e($prescription['mime_type']) ?></span></dd>
        </dl>
      </div>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="prescription_id" value="<?= (int)$prescription['id'] ?>">
        <div class="field">
          <label for="note-<?= (int)$prescription['id'] ?>">Note for the customer</label>
          <textarea id="note-<?= (int)$prescription['id'] ?>" name="note"
                    placeholder="Needed when you reject: say what was wrong."></textarea>
        </div>
        <div class="row-actions">
          <button type="submit" name="decision" value="approve">Approve</button>
          <button type="submit" name="decision" value="reject" class="button button-danger"
                  data-confirm="Reject this prescription? The order is cancelled and the stock goes back.">Reject</button>
        </div>
      </form>
    </div>
  </section>
<?php endforeach; ?>

<?php include __DIR__ . '/../../app/footer.php'; ?>
