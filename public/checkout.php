<?php
require __DIR__ . '/../app/bootstrap.php';

$user    = require_customer();                 // checkout is for signed-in customers
$summary = cart_summary();

if (!$summary['lines']) {
    // Say why, if the cart emptied because someone else took the last item.
    foreach ($summary['problems'] as $problem) {
        flash($problem, 'warning');
    }
    flash('Your cart is empty.', 'info');
    redirect('/cart.php');
}

if (is_post()) {
    csrf_check();
    $address = post('delivery_address');
    $phone   = post('contact_phone');

    // A prescription order must arrive with its file.
    $fileGiven = isset($_FILES['prescription']) && ($_FILES['prescription']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($summary['needs_prescription'] && !$fileGiven) {
        remember_input($_POST, ['prescription' => 'Attach the prescription for the medicines in your cart.']);
        flash('Please attach your prescription.', 'error');
        redirect('/checkout.php');
    }

    // The file is checked before the order is made, so a bad upload leaves nothing behind.
    if ($fileGiven) {
        [, $uploadProblem] = prescription_upload_problem($_FILES['prescription']);
        if ($uploadProblem !== '') {
            remember_input($_POST, ['prescription' => $uploadProblem]);
            flash($uploadProblem, 'error');
            redirect('/checkout.php');
        }
    }

    [$orderId, $errors] = place_order((int)$user['id'], $address, $phone);
    if ($errors) {
        remember_input($_POST, $errors);
        flash(reset($errors), 'error');
        redirect('/checkout.php');
    }

    if ($fileGiven) {
        [$prescriptionId, $uploadError] = store_prescription($_FILES['prescription'], $orderId, (int)$user['id']);
        if (!$prescriptionId) {
            // The order stands, but the customer must try the file again.
            flash('Order #' . $orderId . ' was saved, but the prescription did not upload: ' . $uploadError, 'error');
            redirect('/account/order.php?id=' . $orderId);
        }
    }

    flash('Thank you. Order #' . $orderId . ' was placed.');
    redirect('/account/order.php?id=' . $orderId);
}

$page_title = 'Checkout';
include __DIR__ . '/../app/header.php';
?>

<h1>Checkout</h1>

<div class="layout-two" style="grid-template-columns: 1fr 20rem;">
  <form method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>

    <fieldset>
      <legend>Deliver to</legend>
      <div class="field <?= error_for('delivery_address') ? 'field-error' : '' ?>">
        <label for="delivery_address">Delivery address</label>
        <textarea id="delivery_address" name="delivery_address" required data-min-length="5"><?= e(old('delivery_address', (string)$user['address'])) ?></textarea>
        <?php if ($message = error_for('delivery_address')): ?><p class="error-text"><?= e($message) ?></p><?php endif; ?>
      </div>
      <div class="field <?= error_for('contact_phone') ? 'field-error' : '' ?>">
        <label for="contact_phone">Phone number</label>
        <input type="tel" id="contact_phone" name="contact_phone" required value="<?= e(old('contact_phone', (string)$user['phone'])) ?>">
        <p class="hint">Our pharmacist may call you about the prescription.</p>
        <?php if ($message = error_for('contact_phone')): ?><p class="error-text"><?= e($message) ?></p><?php endif; ?>
      </div>
    </fieldset>

    <?php if ($summary['needs_prescription']): ?>
      <fieldset>
        <legend>Prescription</legend>
        <p>Your cart has prescription-only medicine, so we need a photo or PDF of the prescription. A pharmacist checks it before you pay.</p>
        <div class="field <?= error_for('prescription') ? 'field-error' : '' ?>">
          <label for="prescription">Prescription file</label>
          <input type="file" id="prescription" name="prescription" accept=".jpg,.jpeg,.png,.pdf" data-max-mb="5" required>
          <p class="hint" id="upload-note">JPG, PNG or PDF, up to 5 MB.</p>
          <?php if ($message = error_for('prescription')): ?><p class="error-text"><?= e($message) ?></p><?php endif; ?>
        </div>
        <p class="small">Your file is stored privately, outside the public website folder, and only our pharmacists can open it.</p>
      </fieldset>
    <?php endif; ?>

    <button type="submit">Place order</button>
    <p class="small">No payment is taken yet.<?= $summary['needs_prescription'] ? ' You pay once the prescription is approved.' : '' ?></p>
  </form>

  <aside class="panel">
    <h2>Your order</h2>
    <?php foreach ($summary['lines'] as $line): ?>
      <div class="summary-row">
        <span><?= e($line['product']['name']) ?> &times; <?= (int)$line['quantity'] ?></span>
        <span><?= e(money($line['line_total'])) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="summary-row"><span>Delivery</span>
      <span><?= $summary['delivery'] > 0 ? e(money($summary['delivery'])) : 'Free' ?></span></div>
    <div class="summary-row total"><span>Total</span><span><?= e(money($summary['total'])) ?></span></div>
    <p class="small">Every price here is read from our database, not from your browser.</p>
  </aside>
</div>

<?php include __DIR__ . '/../app/footer.php'; ?>
