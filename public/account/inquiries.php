<?php
require __DIR__ . '/../../app/bootstrap.php';

$user = require_customer();

if (is_post()) {
    csrf_check();
    [$id, $errors] = create_inquiry((int)$user['id'], post('subject'), post('message'));
    if ($errors) {
        remember_input($_POST, $errors);
        flash('Please correct the highlighted fields.', 'error');
    } else {
        flash('Your question was sent. Staff usually reply within one working day.');
    }
    redirect('/account/inquiries.php');
}

$inquiries  = customer_inquiries((int)$user['id']);
$page_title = 'My inquiries';
include __DIR__ . '/../../app/header.php';
?>

<h1>My inquiries</h1>

<div class="layout-two" style="grid-template-columns: 1fr 22rem;">
  <div>
    <?php if (!$inquiries): ?>
      <div class="panel"><h2>No questions yet</h2><p>Ask us anything about a medicine, an order or delivery.</p></div>
    <?php else: ?>
      <?php foreach ($inquiries as $inquiry): ?>
        <article class="product-row">
          <div>
            <h3><a href="<?= url('/account/inquiry.php?id=' . (int)$inquiry['id']) ?>"><?= e($inquiry['subject']) ?></a></h3>
            <p class="small"><?= e(mb_strimwidth($inquiry['message'], 0, 110, '...')) ?></p>
            <p class="small"><?= e(pretty_date($inquiry['created_at'])) ?></p>
          </div>
          <div class="product-buy"><span class="status status-<?= $inquiry['status'] === 'answered' ? 'paid' : 'awaiting_payment' ?>"><?= e(ucfirst($inquiry['status'])) ?></span></div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <form method="post" class="panel" data-validate>
    <?= csrf_field() ?>
    <h2>Ask a question</h2>
    <div class="field <?= error_for('subject') ? 'field-error' : '' ?>">
      <label for="subject">Subject</label>
      <input type="text" id="subject" name="subject" required data-min-length="4" value="<?= e(old('subject')) ?>">
      <?php if ($m = error_for('subject')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <div class="field <?= error_for('message') ? 'field-error' : '' ?>">
      <label for="message">Your question</label>
      <textarea id="message" name="message" required data-min-length="10"><?= e(old('message')) ?></textarea>
      <?php if ($m = error_for('message')): ?><p class="error-text"><?= e($m) ?></p><?php endif; ?>
    </div>
    <button type="submit">Send</button>
  </form>
</div>

<?php include __DIR__ . '/../../app/footer.php'; ?>
