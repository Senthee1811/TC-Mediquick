<?php
/** Cart, checkout, the order status rules and stock movements. */

const ORDER_STATUSES = [
    'pending_review'   => 'Pending review',
    'awaiting_payment' => 'Awaiting payment',
    'rejected'         => 'Rejected',
    'paid'             => 'Paid',
    'packed'           => 'Packed',
    'dispatched'       => 'Dispatched',
    'delivered'        => 'Delivered',
    'cancelled'        => 'Cancelled',
];

/** The server decides what may follow what, so no step can be skipped. */
const ALLOWED_NEXT = [
    'pending_review'   => ['awaiting_payment', 'rejected', 'cancelled'],
    'awaiting_payment' => ['paid', 'cancelled'],
    'rejected'         => [],
    'paid'             => ['packed', 'cancelled'],
    'packed'           => ['dispatched'],
    'dispatched'       => ['delivered'],
    'delivered'        => [],
    'cancelled'        => [],
];

function status_label(string $status): string
{
    return ORDER_STATUSES[$status] ?? $status;
}

/* ----------------------------------------------------------------- cart */

function cart(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return array_sum(cart());
}

function cart_add(int $productId, int $quantity = 1): bool
{
    $product = get_product($productId);
    if (!$product) {
        return false;
    }
    $cart = cart();
    $new  = ($cart[$productId] ?? 0) + max(1, $quantity);
    $cart[$productId] = min($new, max(1, (int)$product['stock']));
    $_SESSION['cart'] = $cart;
    return true;
}

function cart_set(int $productId, int $quantity): void
{
    $cart = cart();
    if ($quantity < 1) {
        unset($cart[$productId]);
    } else {
        $cart[$productId] = $quantity;
    }
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * Prices always come from the database, never from the browser.
 * @return array{lines:array,subtotal:float,delivery:float,total:float,needs_prescription:bool,problems:array}
 */
function cart_summary(): array
{
    $lines = [];
    $subtotal = 0.0;
    $needsPrescription = false;
    $problems = [];

    foreach (cart() as $productId => $quantity) {
        $product = get_product((int)$productId);
        if (!$product) {
            $problems[] = 'An item was removed because it is no longer sold.';
            cart_set((int)$productId, 0);
            continue;
        }
        $quantity = max(1, (int)$quantity);
        if ($quantity > $product['stock']) {
            $problems[] = sprintf('Only %d left of %s, so the quantity was reduced.', $product['stock'], $product['name']);
            $quantity   = (int)$product['stock'];
            cart_set((int)$productId, $quantity);
            if ($quantity === 0) {
                continue;
            }
        }
        $lineTotal = round($product['price'] * $quantity, 2);
        $subtotal += $lineTotal;
        $needsPrescription = $needsPrescription || (int)$product['requires_prescription'] === 1;
        $lines[] = ['product' => $product, 'quantity' => $quantity, 'line_total' => $lineTotal];
    }

    $delivery = 0.0;
    if ($subtotal > 0 && $subtotal < (float)config('orders.free_delivery_over')) {
        $delivery = (float)config('orders.delivery_fee');
    }

    return [
        'lines'    => $lines,
        'subtotal' => round($subtotal, 2),
        'delivery' => $delivery,
        'total'    => round($subtotal + $delivery, 2),
        'needs_prescription' => $needsPrescription,
        'problems' => $problems,
    ];
}

/* ------------------------------------------------------------ checkout */

/**
 * Save the order in one transaction and reserve stock atomically.
 * @return array{0:?int,1:array} order id and errors
 */
function place_order(int $customerId, string $address, string $phone): array
{
    $summary = cart_summary();
    if (!$summary['lines']) {
        return [null, ['cart' => 'Your cart is empty.']];
    }
    if (strlen($address) < 5) {
        return [null, ['delivery_address' => 'Give the full delivery address.']];
    }
    if (!valid_phone($phone)) {
        return [null, ['contact_phone' => 'Give a phone number we can call.']];
    }

    $status = $summary['needs_prescription'] ? 'pending_review' : 'awaiting_payment';
    $pdo    = db();
    $pdo->beginTransaction();
    try {
        q('INSERT INTO orders (customer_id, total, delivery_address, contact_phone, requires_prescription, status)
           VALUES (?,?,?,?,?,?)',
            [$customerId, $summary['total'], $address, $phone, $summary['needs_prescription'] ? 1 : 0, $status]);
        $orderId = (int)$pdo->lastInsertId();

        foreach ($summary['lines'] as $line) {
            $product = $line['product'];

            // Atomic reservation: the row changes only if the stock is really there.
            $taken = q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                [$line['quantity'], $product['id'], $line['quantity']])->rowCount();
            if ($taken === 0) {
                $pdo->rollBack();
                return [null, ['cart' => 'Someone bought the last ' . $product['name'] . '. Please check your cart.']];
            }

            q('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity)
               VALUES (?,?,?,?,?)',
                [$orderId, $product['id'], $product['name'], $product['price'], $line['quantity']]);
        }

        q('INSERT INTO order_status_history (order_id, changed_by, status, note) VALUES (?,?,?,?)',
            [$orderId, $customerId, $status, 'Order placed, stock reserved']);

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    notify($customerId,
        $status === 'pending_review'
            ? 'Order #' . $orderId . ' was placed. Upload your prescription so staff can check it.'
            : 'Order #' . $orderId . ' was placed and is waiting for payment.',
        '/account/order.php?id=' . $orderId);

    cart_clear();
    return [$orderId, []];
}

/* -------------------------------------------------------------- orders */

function get_order(int $id, ?int $customerId = null): ?array
{
    $sql    = 'SELECT o.*, u.name AS customer_name, u.email AS customer_email
                 FROM orders o JOIN users u ON u.id = o.customer_id
                WHERE o.id = ?';
    $params = [$id];
    if ($customerId !== null) {           // customers only ever see their own rows
        $sql     .= ' AND o.customer_id = ?';
        $params[] = $customerId;
    }
    return fetch_one($sql, $params);
}

function order_items(int $orderId): array
{
    return fetch_all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
}

function order_history(int $orderId): array
{
    return fetch_all(
        'SELECT h.*, u.name AS changed_by_name
           FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by
          WHERE h.order_id = ? ORDER BY h.changed_at, h.id',
        [$orderId]
    );
}

function customer_orders(int $customerId): array
{
    return fetch_all('SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC', [$customerId]);
}

function staff_orders(?string $status = null): array
{
    if ($status && isset(ORDER_STATUSES[$status])) {
        return fetch_all(
            'SELECT o.*, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.customer_id
              WHERE o.status = ? ORDER BY o.created_at DESC', [$status]);
    }
    return fetch_all(
        'SELECT o.*, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.customer_id
          ORDER BY o.created_at DESC LIMIT 200');
}

function can_change_status(string $from, string $to): bool
{
    return in_array($to, ALLOWED_NEXT[$from] ?? [], true);
}

/** The single place where an order status changes. */
function set_order_status(int $orderId, string $newStatus, ?int $byUserId, string $note = ''): bool
{
    $order = get_order($orderId);
    if (!$order || !isset(ORDER_STATUSES[$newStatus]) || !can_change_status($order['status'], $newStatus)) {
        return false;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('UPDATE orders SET status = ? WHERE id = ? AND status = ?', [$newStatus, $orderId, $order['status']]);
        q('INSERT INTO order_status_history (order_id, changed_by, status, note) VALUES (?,?,?,?)',
            [$orderId, $byUserId, $newStatus, $note ?: null]);

        if (in_array($newStatus, ['rejected', 'cancelled'], true)) {
            return_stock($orderId);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    notify((int)$order['customer_id'],
        'Order #' . $orderId . ' is now ' . strtolower(status_label($newStatus)) . '.' . ($note ? ' ' . $note : ''),
        '/account/order.php?id=' . $orderId);
    return true;
}

/** Put reserved stock back when an order is rejected or cancelled. */
function return_stock(int $orderId): void
{
    foreach (order_items($orderId) as $item) {
        q('UPDATE products SET stock = stock + ? WHERE id = ?', [$item['quantity'], $item['product_id']]);
    }
}

/**
 * Unpaid orders are cancelled after the time limit in settings.
 * A live shop would run this on a schedule; here it runs when staff open their pages.
 */
function cancel_expired_orders(): int
{
    $hours = (int)config('orders.unpaid_hours');
    $rows  = fetch_all(
        "SELECT id FROM orders
          WHERE status IN ('awaiting_payment','pending_review')
            AND created_at < (NOW() - INTERVAL ? HOUR)",
        [$hours]
    );
    $count = 0;
    foreach ($rows as $row) {
        if (set_order_status((int)$row['id'], 'cancelled', null,
                'Cancelled automatically after ' . $hours . ' hours without payment')) {
            $count++;
        }
    }
    return $count;
}

function order_counts(): array
{
    $rows   = fetch_all('SELECT status, COUNT(*) AS total FROM orders GROUP BY status');
    $counts = array_fill_keys(array_keys(ORDER_STATUSES), 0);
    foreach ($rows as $row) {
        $counts[$row['status']] = (int)$row['total'];
    }
    return $counts;
}
