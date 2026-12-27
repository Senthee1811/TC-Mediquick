<?php
/** Shared page top: skip link, header, navigation and flash messages. */
$current_user = function_exists('current_user') ? current_user() : null;
$cart_items   = function_exists('cart_count') ? cart_count() : 0;
$unread       = $current_user ? unread_count((int)$current_user['id']) : 0;
$page_title   = $page_title ?? config('app_name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?> &middot; <?= e(config('app_name')) ?></title>
<meta name="description" content="MediQuick Pharmacy: order medicines online in Sri Lanka, upload a prescription and track delivery.">
<link rel="stylesheet" href="<?= url('/assets/style.css') ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
  <div class="wrap header-row">
    <a class="brand" href="<?= url('/index.php') ?>">
      <span class="brand-mark" aria-hidden="true">Rx</span>
      <span class="brand-text">MediQuick<span class="brand-sub">Pharmacy</span></span>
    </a>

    <nav class="main-nav" aria-label="Main">
      <a href="<?= url('/products.php') ?>">Products</a>
      <a href="<?= url('/health-tips.php') ?>">Health tips</a>
      <a href="<?= url('/about.php') ?>">About</a>
      <a href="<?= url('/contact.php') ?>">Contact</a>
      <?php if ($current_user && has_permission('view_staff_area')): ?>
        <a class="nav-staff" href="<?= url('/staff/index.php') ?>">Staff area</a>
      <?php endif; ?>
    </nav>

    <div class="header-actions">
      <a class="cart-link" href="<?= url('/cart.php') ?>">Cart<span class="badge"><?= (int)$cart_items ?></span></a>
      <?php if ($current_user): ?>
        <a href="<?= url('/account/notifications.php') ?>">Alerts<?php if ($unread): ?><span class="badge badge-alert"><?= (int)$unread ?></span><?php endif; ?></a>
        <a href="<?= url('/account/orders.php') ?>"><?= e(explode(' ', $current_user['name'])[0]) ?></a>
        <a class="button button-small" href="<?= url('/logout.php') ?>">Log out</a>
      <?php else: ?>
        <a href="<?= url('/login.php') ?>">Log in</a>
        <a class="button button-small" href="<?= url('/register.php') ?>">Register</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main id="main" class="wrap">
<?php foreach (take_flashes() as $message): ?>
  <p class="flash flash-<?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></p>
<?php endforeach; ?>
