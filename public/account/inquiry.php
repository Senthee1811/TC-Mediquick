<?php
require __DIR__ . '/../../app/bootstrap.php';

$user    = require_customer();
$inquiry = get_inquiry((int)query('id', '0'), (int)$user['id']);
if (!$inquiry) {
    abort(404, 'We could not find that inquiry.');
}

if (is_post()) {
    csrf_check();
    add_reply((int)$inquiry['id'], (int)$user['id'], (string)($_POST['message'] ?? ''), false)
        ? flash('Your reply was sent.')
        : flash('Please write a reply first.', 'error');
    redirect('/account/inquiry.php?id=' . (int)$inquiry['id']);
}

$replies    = inquiry_replies((int)$inquiry['id']);
$page_title = $inquiry['subject'];
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/account/inquiries.php') ?>">&larr; My inquiries</a></p>
<h1><?= e($inquiry['subject']) ?></h1>

<section class="panel">
  <p class="small">You asked on <?= e(pretty_date($inquiry['created_at'])) ?></p>
  <p><?= nl2br(e($inquiry['message'])) ?></p>
</section>

<?php foreach ($replies as $reply): ?>
  <section class="panel <?= $reply['author_role'] === 'customer' ? '' : 'panel-tint' ?>">
    <p class="small"><strong><?= e($reply['author_name']) ?></strong>
      <?= $reply['author_role'] === 'customer' ? '' : '(MediQuick)' ?> &middot; <?= e(pretty_date($reply['created_at'])) ?></p>
    <p><?= nl2br(e($reply['message'])) ?></p>
  </section>
<?php endforeach; ?>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <div class="field">
    <label for="message">Add a reply</label>
    <textarea id="message" name="message" required></textarea>
  </div>
  <button type="submit">Send reply</button>
</form>

<?php include __DIR__ . '/../../app/footer.php'; ?>
