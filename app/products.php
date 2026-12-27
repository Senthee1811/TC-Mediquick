<?php
/** Catalogue, search, filters and stock. */

function all_categories(): array
{
    return fetch_all('SELECT * FROM categories ORDER BY name');
}

function get_category(int $id): ?array
{
    return fetch_one('SELECT * FROM categories WHERE id = ?', [$id]);
}

function get_product(int $id, bool $includeHidden = false): ?array
{
    $sql = 'SELECT p.*, c.name AS category_name
              FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?';
    if (!$includeHidden) {
        $sql .= ' AND p.is_active = 1';
    }
    return fetch_one($sql, [$id]);
}

/**
 * Catalogue search with filters and page numbers.
 * $filters: search, category, min_price, max_price, prescription, sort, page, per_page, include_hidden
 * @return array{items:array,total:int,pages:int,page:int}
 */
function find_products(array $filters = []): array
{
    $where  = [];
    $params = [];

    if (empty($filters['include_hidden'])) {
        $where[] = 'p.is_active = 1';
    }
    if (!empty($filters['search'])) {
        $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
        $like     = '%' . $filters['search'] . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if (!empty($filters['category'])) {
        $where[]  = 'p.category_id = ?';
        $params[] = (int)$filters['category'];
    }
    if (isset($filters['min_price']) && $filters['min_price'] !== '') {
        $where[]  = 'p.price >= ?';
        $params[] = (float)$filters['min_price'];
    }
    if (isset($filters['max_price']) && $filters['max_price'] !== '') {
        $where[]  = 'p.price <= ?';
        $params[] = (float)$filters['max_price'];
    }
    if (isset($filters['prescription']) && $filters['prescription'] !== '') {
        $where[]  = 'p.requires_prescription = ?';
        $params[] = (int)$filters['prescription'];
    }
    if (!empty($filters['low_stock'])) {
        $where[] = 'p.stock <= p.reorder_level';
    }

    $sql = ' FROM products p JOIN categories c ON c.id = p.category_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sorts = [
        'name'       => 'p.name ASC',
        'price_low'  => 'p.price ASC',
        'price_high' => 'p.price DESC',
        'newest'     => 'p.created_at DESC',
    ];
    $order = $sorts[$filters['sort'] ?? 'name'] ?? $sorts['name'];

    $perPage = (int)($filters['per_page'] ?? 9);
    $page    = max(1, (int)($filters['page'] ?? 1));
    $total   = (int)fetch_value('SELECT COUNT(*)' . $sql, $params);
    $pages   = max(1, (int)ceil($total / $perPage));
    $page    = min($page, $pages);
    $offset  = ($page - 1) * $perPage;

    // LIMIT and OFFSET are whole numbers built here, never user text.
    $items = fetch_all(
        'SELECT p.*, c.name AS category_name' . $sql . ' ORDER BY ' . $order .
        ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
        $params
    );

    return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

/** Short list used by the live search box. */
function search_suggestions(string $term, int $limit = 6): array
{
    if (strlen($term) < 2) {
        return [];
    }
    return fetch_all(
        'SELECT id, name, price, requires_prescription
           FROM products
          WHERE is_active = 1 AND name LIKE ?
          ORDER BY name LIMIT ' . (int)$limit,
        [$term . '%']
    );
}

function low_stock_products(): array
{
    return fetch_all(
        'SELECT p.*, c.name AS category_name
           FROM products p JOIN categories c ON c.id = p.category_id
          WHERE p.is_active = 1 AND p.stock <= p.reorder_level
          ORDER BY p.stock ASC'
    );
}

/** @return array{0:?int,1:array} product id and errors */
function save_product(array $input, ?int $id = null): array
{
    $errors = [];
    $name   = trim($input['name'] ?? '');
    $price  = $input['price'] ?? '';
    $stock  = $input['stock'] ?? '';
    $reorder = $input['reorder_level'] ?? '10';
    $categoryId = (int)($input['category_id'] ?? 0);
    $expiry = trim($input['expiry_date'] ?? '');

    if (strlen($name) < 3)                       $errors['name']  = 'Give the product name.';
    if (!is_numeric($price) || $price < 0)       $errors['price'] = 'Price must be zero or more.';
    if (!ctype_digit((string)$stock))            $errors['stock'] = 'Stock must be a whole number.';
    if (!ctype_digit((string)$reorder))          $errors['reorder_level'] = 'Reorder level must be a whole number.';
    if (!get_category($categoryId))              $errors['category_id'] = 'Choose a category.';
    if ($expiry !== '' && !strtotime($expiry))   $errors['expiry_date'] = 'Use the date picker.';
    if ($errors) {
        return [null, $errors];
    }

    $values = [
        $categoryId, $name,
        trim($input['description'] ?? ''),
        trim($input['dosage'] ?? ''),
        trim($input['safety_info'] ?? ''),
        (float)$price, (int)$stock, (int)$reorder,
        !empty($input['requires_prescription']) ? 1 : 0,
        $expiry !== '' ? date('Y-m-d', strtotime($expiry)) : null,
        !empty($input['is_active']) ? 1 : 0,
    ];

    if ($id) {
        $values[] = $id;
        q('UPDATE products SET category_id=?, name=?, description=?, dosage=?, safety_info=?,
                  price=?, stock=?, reorder_level=?, requires_prescription=?, expiry_date=?, is_active=?
             WHERE id=?', $values);
        return [$id, []];
    }

    q('INSERT INTO products (category_id, name, description, dosage, safety_info,
              price, stock, reorder_level, requires_prescription, expiry_date, is_active)
       VALUES (?,?,?,?,?,?,?,?,?,?,?)', $values);
    return [(int)db()->lastInsertId(), []];
}

/** Hiding keeps the row, so past orders still show the product. */
function set_product_active(int $id, bool $active): void
{
    q('UPDATE products SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
}

function adjust_stock(int $id, int $newStock): void
{
    q('UPDATE products SET stock = ? WHERE id = ?', [max(0, $newStock), $id]);
}
