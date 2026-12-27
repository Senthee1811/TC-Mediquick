<?php
require __DIR__ . '/../../app/bootstrap.php';

require_login();
$user   = current_user();
$items  = recent_notifications((int)$user['id']);
mark_notifications_read((int)$user['id']);     // reading the page clears the badge

$page_title = 'Notifications';
include __DIR__ . '/../../app/header.php';
?>

<h1>Notifications</h1>

<?php if (!$items): ?>
  <div class="panel"><h2>Nothing yet</h2><p>We will tell you here when an order or a prescription changes.</p></div>
<?php else: ?>
  <ul class="timeline">
    <?php foreach ($items as $item): ?>
      <li class="<?= $item['is_read'] ? 'done' : 'now' ?>">
        <?php if ($item['link']): ?>
          <a href="<?= url(e($item['link'])) ?>"><?= e($item['message']) ?></a>
        <?php else: ?>
          <?= e($item['message']) ?>
        <?php endif; ?>
        <br><span class="when"><?= e(pretty_date($item['created_at'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php include __DIR__ . '/../../app/footer.php'; ?>
