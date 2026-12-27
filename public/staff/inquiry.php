<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('answer_inquiries');
$staff   = current_user();
$inquiry = get_inquiry((int)query('id', '0'));
if (!$inquiry) {
    abort(404, 'We could not find that inquiry.');
}

if (is_post()) {
    csrf_check();
    if (post('action') === 'close') {
        q('UPDATE inquiries SET status = ? WHERE id = ?', ['closed', $inquiry['id']]);
        flash('Inquiry closed.');
    } else {
        add_reply((int)$inquiry['id'], (int)$staff['id'], (string)($_POST['message'] ?? ''), true)
            ? flash('Your reply was sent to the customer.')
            : flash('Write a reply first.', 'error');
    }
    redirect('/staff/inquiry.php?id=' . (int)$inquiry['id']);
}

$replies    = inquiry_replies((int)$inquiry['id']);
$page_title = $inquiry['subject'];
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/inquiries.php') ?>">&larr; All inquiries</a></p>
<h1><?= e($inquiry['subject']) ?></h1>
<p class="small">From <?= e($inquiry['customer_name']) ?> (<?= e($inquiry['customer_email']) ?>) on <?= e(pretty_date($inquiry['created_at'])) ?></p>

<section class="panel"><p><?= nl2br(e($inquiry['message'])) ?></p></section>

<?php foreach ($replies as $reply): ?>
  <section class="panel <?= $reply['author_role'] === 'customer' ? '' : 'panel-tint' ?>">
    <p class="small"><strong><?= e($reply['author_name']) ?></strong> &middot; <?= e(pretty_date($reply['created_at'])) ?></p>
    <p><?= nl2br(e($reply['message'])) ?></p>
  </section>
<?php endforeach; ?>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <div class="field">
    <label for="message">Reply to the customer</label>
    <textarea id="message" name="message" required></textarea>
  </div>
  <div class="row-actions">
    <button type="submit">Send reply</button>
    <button type="submit" name="action" value="close" class="button button-quiet">Close this inquiry</button>
  </div>
</form>

<?php include __DIR__ . '/../../app/footer.php'; ?>
