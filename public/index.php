<?php
require __DIR__ . '/../app/bootstrap.php';

$categories  = all_categories();
$popular     = find_products(['per_page' => 4, 'sort' => 'newest'])['items'];
$painRelief  = find_products(['category' => 1, 'per_page' => 3])['items'];
$page_title  = 'Medicines delivered across Sri Lanka';
include __DIR__ . '/../app/header.php';
?>

<section class="hero">
  <div class="wrap hero-inner">
    <div>
      <h1>Find your medicine, upload your prescription, and track it to your door.</h1>
      <p>MediQuick is a licensed community pharmacy in Colombo. Order everyday medicines, or send us a prescription and our pharmacists will check it before you pay.</p>
      <form class="search-big" method="get" action="<?= url('/products.php') ?>" role="search">
        <div class="search-wrapper">
          <label class="visually-hidden" for="q">Search for a medicine</label>
          <input type="search" id="q" name="search" placeholder="Search a medicine, e.g. Paracetamol"
                 data-live-search data-base="<?= e(config('base_path')) ?>" autocomplete="off">
        </div>
        <button type="submit">Search</button>
      </form>
      <p class="small">Over <?= count(find_products(['per_page' => 1000])['items']) ?> products in stock. Free delivery over <?= e(money(config('orders.free_delivery_over'))) ?>.</p>
    </div>

    <div class="hero-upload">
      <h2>Upload a prescription</h2>
      <p>Add your medicines to the cart, then attach a photo or PDF of the prescription at checkout. A pharmacist checks it before any payment is taken.</p>
      <p><a class="button" href="<?= url('/products.php?prescription=1') ?>">Prescription medicines</a></p>
      <p class="small">JPG, PNG or PDF, up to 5 MB. Your file is stored privately and seen only by our pharmacists.</p>
    </div>
  </div>
</section>

<section class="shelf">
  <div class="shelf-head"><h2>Shop by category</h2><a href="<?= url('/products.php') ?>">All products</a></div>
  <div class="tip-list">
    <?php foreach ($categories as $category): ?>
      <a class="panel" style="text-decoration:none;display:block" href="<?= url('/products.php?category=' . (int)$category['id']) ?>">
        <strong><?= e($category['name']) ?></strong>
        <p class="small" style="margin:0"><?= e($category['description']) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="shelf">
  <div class="shelf-head"><h2>New on the shelf</h2><a href="<?= url('/products.php?sort=newest') ?>">See more</a></div>
  <?php foreach ($popular as $product) { product_row($product); } ?>
</section>

<section class="shelf">
  <div class="shelf-head"><h2>Pain relief</h2><a href="<?= url('/products.php?category=1') ?>">See all pain relief</a></div>
  <?php foreach ($painRelief as $product) { product_row($product); } ?>
</section>

<section class="panel panel-tint">
  <h2>How ordering works</h2>
  <ol>
    <li>Search the catalogue and add what you need to the cart.</li>
    <li>At checkout, give your delivery address. If any item needs a prescription, attach it there.</li>
    <li>A pharmacist checks the prescription, usually within a few hours.</li>
    <li>Once it is approved you pay online, and you can follow the order to your door.</li>
  </ol>
</section>

<?php include __DIR__ . '/../app/footer.php'; ?>
