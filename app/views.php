<?php
/** Small reusable pieces of HTML. */

function stock_note(array $product): string
{
    $stock = (int)$product['stock'];
    if ($stock === 0) {
        return '<span class="stock-out">Out of stock</span>';
    }
    if ($stock <= (int)$product['reorder_level']) {
        return '<span class="stock-low">Only ' . $stock . ' left</span>';
    }
    return '<span class="stock-ok">In stock</span>';
}

/** One shelf row in the catalogue. */
function product_row(array $product): void
{
    $id = (int)$product['id'];
    ?>
    <article class="product-row">
      <div>
        <h3><a href="<?= url('/product.php?id=' . $id) ?>"><?= e($product['name']) ?></a></h3>
        <p class="product-meta">
          <?php if ((int)$product['requires_prescription'] === 1): ?>
            <span class="rx-tag">Prescription needed</span>
          <?php else: ?>
            <span class="otc-tag">No prescription</span>
          <?php endif; ?>
          <span><?= e($product['category_name'] ?? '') ?></span>
          <?= stock_note($product) ?>
        </p>
        <p class="small"><?= e(mb_strimwidth((string)$product['description'], 0, 120, '...')) ?></p>
      </div>
      <div class="product-buy">
        <span class="price"><?= e(money($product['price'])) ?></span>
        <?php if ((int)$product['stock'] > 0): ?>
          <form method="post" action="<?= url('/cart.php') ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= $id ?>">
            <button type="submit" class="button button-small">Add to cart</button>
          </form>
        <?php else: ?>
          <span class="button button-small button-quiet" aria-disabled="true">Out of stock</span>
        <?php endif; ?>
      </div>
    </article>
    <?php
}

/** Page numbers that keep the current filters. */
function pagination(int $page, int $pages, array $queryParams): void
{
    if ($pages < 2) {
        return;
    }
    $link = function (int $target) use ($queryParams) {
        $queryParams['page'] = $target;
        return url('/products.php?' . http_build_query($queryParams));
    };
    ?>
    <nav aria-label="Pages of results">
      <ul class="pagination">
        <?php if ($page > 1): ?>
          <li><a href="<?= e($link($page - 1)) ?>" rel="prev">Previous</a></li>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <li>
            <?php if ($i === $page): ?>
              <span class="current" aria-current="page"><?= $i ?></span>
            <?php else: ?>
              <a href="<?= e($link($i)) ?>"><?= $i ?></a>
            <?php endif; ?>
          </li>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
          <li><a href="<?= e($link($page + 1)) ?>" rel="next">Next</a></li>
        <?php endif; ?>
      </ul>
    </nav>
    <?php
}

/** The status timeline shown on an order page. */
function order_timeline(array $order, array $history): void
{
    $steps = $order['requires_prescription']
        ? ['pending_review', 'awaiting_payment', 'paid', 'packed', 'dispatched', 'delivered']
        : ['awaiting_payment', 'paid', 'packed', 'dispatched', 'delivered'];

    if (in_array($order['status'], ['rejected', 'cancelled'], true)) {
        $steps = array_slice($steps, 0, array_search('awaiting_payment', $steps, true) ?: 1);
        $steps[] = $order['status'];
    }

    $reached = [];
    foreach ($history as $entry) {
        $reached[$entry['status']] = $entry['changed_at'];
    }
    ?>
    <ol class="timeline">
      <?php foreach ($steps as $step): ?>
        <?php
        $isDone = isset($reached[$step]);
        $isNow  = $order['status'] === $step;
        $class  = $isNow ? 'now' : ($isDone ? 'done' : '');
        ?>
        <li class="<?= $class ?>">
          <strong><?= e(status_label($step)) ?></strong>
          <?php if ($isDone): ?>
            <span class="when"><?= e(pretty_date($reached[$step])) ?></span>
          <?php else: ?>
            <span class="when">Not yet</span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
    <?php
}
