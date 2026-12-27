<?php
require __DIR__ . '/../../app/bootstrap.php';

require_permission('answer_inquiries');

$filter     = query('status');
$inquiries  = all_inquiries($filter ?: null);
$page_title = 'Inquiries';
include __DIR__ . '/../../app/header.php';
?>

<p class="small"><a href="<?= url('/staff/index.php') ?>">&larr; Staff overview</a></p>
<h1>Inquiries</h1>

<p class="row-actions">
  <a class="button button-small <?= $filter === '' ? '' : 'button-quiet' ?>" href="<?= url('/staff/inquiries.php') ?>">All</a>
  <?php foreach (['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'] as $key => $label): ?>
    <a class="button button-small <?= $filter === $key ? '' : 'button-quiet' ?>" href="<?= url('/staff/inquiries.php?status=' . $key) ?>"><?= $label ?></a>
  <?php endforeach; ?>
</p>

<div class="table-scroll">
  <table>
    <caption><?= count($inquiries) ?> inquir<?= count($inquiries) === 1 ? 'y' : 'ies' ?></caption>
    <thead><tr><th scope="col">Subject</th><th scope="col">Customer</th><th scope="col">Asked</th>
               <th scope="col">Status</th><th scope="col"></th></tr></thead>
    <tbody>
    <?php foreach ($inquiries as $inquiry): ?>
      <tr>
        <td><a href="<?= url('/staff/inquiry.php?id=' . (int)$inquiry['id']) ?>"><?= e($inquiry['subject']) ?></a></td>
        <td><?= e($inquiry['customer_name']) ?></td>
        <td><?= e(pretty_date($inquiry['created_at'])) ?></td>
        <td><span class="status status-<?= $inquiry['status'] === 'answered' ? 'paid' : 'awaiting_payment' ?>"><?= e(ucfirst($inquiry['status'])) ?></span></td>
        <td><a class="button button-small button-quiet" href="<?= url('/staff/inquiry.php?id=' . (int)$inquiry['id']) ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../../app/footer.php'; ?>
