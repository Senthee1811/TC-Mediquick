<?php
require __DIR__ . '/../app/bootstrap.php';

$filters = [
    'search'       => query('search'),
    'category'     => query('category'),
    'min_price'    => query('min_price'),
    'max_price'    => query('max_price'),
    'prescription' => query('prescription'),
    'sort'         => query('sort', 'name'),
    'page'         => (int)query('page', '1'),
    'per_page'     => 8,
];
$result     = find_products($filters);
$categories = all_categories();
$page_title = $filters['search'] !== '' ? 'Search: ' . $filters['search'] : 'All products';

$queryParams = array_filter([
    'search'       => $filters['search'],
    'category'     => $filters['category'],
    'min_price'    => $filters['min_price'],
    'max_price'    => $filters['max_price'],
    'prescription' => $filters['prescription'],
    'sort'         => $filters['sort'],
], fn($value) => $value !== '' && $value !== null);

include __DIR__ . '/../app/header.php';
?>

<h1>Products</h1>

<div class="layout-two">
  <form class="panel" method="get" action="<?= url('/products.php') ?>">
    <h2 class="h3">Filter</h2>

    <div class="field">
      <label for="search">Search</label>
      <input type="search" id="search" name="search" value="<?= e($filters['search']) ?>"
             data-live-search data-base="<?= e(config('base_path')) ?>" autocomplete="off">
    </div>

    <div class="field">
      <label for="category">Category</label>
      <select id="category" name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= (int)$category['id'] ?>" <?= (string)$filters['category'] === (string)$category['id'] ? 'selected' : '' ?>>
            <?= e($category['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="min_price">Price from (<?= e(config('currency')) ?>)</label>
      <input type="number" id="min_price" name="min_price" min="0" step="1" value="<?= e($filters['min_price']) ?>">
    </div>
    <div class="field">
      <label for="max_price">Price up to (<?= e(config('currency')) ?>)</label>
      <input type="number" id="max_price" name="max_price" min="0" step="1" value="<?= e($filters['max_price']) ?>">
    </div>

    <div class="field">
      <label for="prescription">Prescription</label>
      <select id="prescription" name="prescription">
        <option value="">Any</option>
        <option value="0" <?= $filters['prescription'] === '0' ? 'selected' : '' ?>>No prescription needed</option>
        <option value="1" <?= $filters['prescription'] === '1' ? 'selected' : '' ?>>Prescription only</option>
      </select>
    </div>

    <div class="field">
      <label for="sort">Sort by</label>
      <select id="sort" name="sort">
        <option value="name"       <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Name A to Z</option>
        <option value="price_low"  <?= $filters['sort'] === 'price_low' ? 'selected' : '' ?>>Price, low to high</option>
        <option value="price_high" <?= $filters['sort'] === 'price_high' ? 'selected' : '' ?>>Price, high to low</option>
        <option value="newest"     <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
      </select>
    </div>

    <button type="submit">Apply filters</button>
    <p><a href="<?= url('/products.php') ?>">Clear all</a></p>
  </form>

  <div>
    <p class="small" role="status">
      <?= (int)$result['total'] ?> product<?= $result['total'] === 1 ? '' : 's' ?> found<?php
        if ($filters['search'] !== '') { echo ' for &ldquo;' . e($filters['search']) . '&rdquo;'; } ?>.
    </p>

    <?php if (!$result['items']): ?>
      <div class="panel">
        <h2>Nothing matched</h2>
        <p>Try a shorter search word, or <a href="<?= url('/products.php') ?>">clear the filters</a>.</p>
      </div>
    <?php endif; ?>

    <?php foreach ($result['items'] as $product) { product_row($product); } ?>
    <?php pagination((int)$result['page'], (int)$result['pages'], $queryParams); ?>
  </div>
</div>

<?php include __DIR__ . '/../app/footer.php'; ?>
