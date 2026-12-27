<?php
require __DIR__ . '/../app/bootstrap.php';

// A signed-in customer's message becomes a tracked inquiry.
if (is_post()) {
    csrf_check();
    if (!is_logged_in()) {
        flash('Please log in or register, so we can reply to you and you can follow the answer.', 'info');
        redirect('/login.php');
    }
    $user = current_user();
    [$id, $errors] = create_inquiry((int)$user['id'], post('subject'), post('message'));
    if ($errors) {
        remember_input($_POST, $errors);
        flash('Please correct the highlighted fields.', 'error');
        redirect('/contact.php');
    }
    flash('Thank you. Your question was sent, and you can follow it in My inquiries.');
    redirect('/account/inquiry.php?id=' . $id);
}

$page_title = 'Contact us';
include __DIR__ . '/../app/header.php';
?>
<h1>Contact us</h1>
<div class="layout-two" style="grid-template-columns: 1fr 20rem;">
  <form method="post" class="panel" data-validate>
    <?= csrf_field() ?>
    <h2>Send us a question</h2>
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
    <p class="small">You need an account so that we can reply to you and you can read the answer here.</p>
  </form>
  <aside class="panel panel-tint">
    <h2>The counter</h2>
    <p>14 Galle Road<br>Colombo 03<br>Sri Lanka</p>
    <p>Telephone 011 234 5678<br>Open 8.00am to 9.00pm, every day</p>
    <p class="small">For urgent medical advice, call your doctor or 1990 Suwa Seriya. Please do not use this form in an emergency.</p>
  </aside>
</div>
<?php include __DIR__ . '/../app/footer.php'; ?>
