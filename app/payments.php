<?php
/** Payment start and the verified result from the gateway. */

function payment_for_order(int $orderId): ?array
{
    return fetch_one('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$orderId]);
}

/** An order can be paid only when staff have cleared it. */
function order_is_payable(array $order): bool
{
    return $order['status'] === 'awaiting_payment';
}

/** Reuse the pending attempt for this order, so a page refresh does not pile up rows. */
function get_or_start_payment(array $order): array
{
    $existing = fetch_one(
        "SELECT * FROM payments WHERE order_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1",
        [$order['id']]
    );
    if ($existing && round((float)$existing['amount'], 2) === round((float)$order['total'], 2)) {
        return [
            'id'           => (int)$existing['id'],
            'provider_ref' => $existing['provider_ref'],
            'amount'       => $existing['amount'],
        ];
    }
    return start_payment($order);
}

/** A reference the gateway sends back; it is unique, so a repeat notice cannot pay twice. */
function start_payment(array $order): array
{
    $reference = 'MQ-' . $order['id'] . '-' . strtoupper(bin2hex(random_bytes(4)));
    q('INSERT INTO payments (order_id, provider_ref, amount, status, method) VALUES (?,?,?,?,?)',
        [$order['id'], $reference, $order['total'], 'pending', config('payments.mode')]);
    return [
        'id'           => (int)db()->lastInsertId(),
        'provider_ref' => $reference,
        'amount'       => $order['total'],
    ];
}

/** PayHere checks this hash, so it is built on the server with the merchant secret. */
function payhere_hash(string $orderRef, $amount, string $currency): string
{
    $merchantId = (string)config('payments.merchant_id');
    $secret     = strtoupper(md5((string)config('payments.merchant_secret')));
    $amount     = number_format((float)$amount, 2, '.', '');
    return strtoupper(md5($merchantId . $orderRef . $amount . $currency . $secret));
}

/** The signature PayHere sends with a result notice. */
function payhere_notification_hash(string $orderRef, $amount, string $currency, string $statusCode): string
{
    $merchantId = (string)config('payments.merchant_id');
    $secret     = strtoupper(md5((string)config('payments.merchant_secret')));
    $amount     = number_format((float)$amount, 2, '.', '');
    return strtoupper(md5($merchantId . $orderRef . $amount . $currency . $statusCode . $secret));
}

function payhere_fields(array $order, string $reference): array
{
    $base = rtrim((string)config('payments.public_base'), '/');
    $user = current_user();
    [$first, $last] = array_pad(explode(' ', (string)$user['name'], 2), 2, '');

    return [
        'merchant_id'  => (string)config('payments.merchant_id'),
        'return_url'   => $base . '/account/order.php?id=' . $order['id'],
        'cancel_url'   => $base . '/account/order.php?id=' . $order['id'],
        'notify_url'   => $base . '/api/payment-notify.php',
        'order_id'     => $reference,
        'items'        => 'MediQuick order #' . $order['id'],
        'currency'     => 'LKR',
        'amount'       => number_format((float)$order['total'], 2, '.', ''),
        'first_name'   => $first,
        'last_name'    => $last ?: '-',
        'email'        => (string)$user['email'],
        'phone'        => (string)($order['contact_phone'] ?: $user['phone']),
        'address'      => (string)$order['delivery_address'],
        'city'         => 'Colombo',
        'country'      => 'Sri Lanka',
        'hash'         => payhere_hash($reference, $order['total'], 'LKR'),
    ];
}

/**
 * Mark an order paid. Called only after the signature has been checked.
 * Safe to call twice: the second call changes nothing.
 */
function confirm_payment(string $reference, $amount, string $method = ''): string
{
    $payment = fetch_one('SELECT * FROM payments WHERE provider_ref = ?', [$reference]);
    if (!$payment) {
        return 'unknown reference';
    }
    if ($payment['status'] === 'paid') {
        return 'already paid';                       // a repeated notice is ignored
    }
    if (round((float)$amount, 2) !== round((float)$payment['amount'], 2)) {
        return 'amount does not match';
    }
    $order = get_order((int)$payment['order_id']);
    if (!$order || !order_is_payable($order)) {
        return 'order is not awaiting payment';
    }

    q("UPDATE payments SET status = 'paid', paid_at = NOW(), method = ? WHERE id = ? AND status = 'pending'",
        [$method ?: $payment['method'], $payment['id']]);
    set_order_status((int)$order['id'], 'paid', null, 'Payment received and verified');
    return 'ok';
}

function fail_payment(string $reference, string $status): void
{
    q("UPDATE payments SET status = ? WHERE provider_ref = ? AND status = 'pending'",
        [$status === 'cancelled' ? 'cancelled' : 'failed', $reference]);
}

/**
 * The one place a gateway result is trusted or refused.
 * Both the real PayHere notice and the local test gateway go through it,
 * so the signature check is exercised either way.
 * @return array{ok:bool,message:string}
 */
function handle_gateway_notification(array $data): array
{
    $reference  = (string)($data['order_id'] ?? '');
    $amount     = (string)($data['payhere_amount'] ?? '');
    $currency   = (string)($data['payhere_currency'] ?? 'LKR');
    $statusCode = (string)($data['status_code'] ?? '');
    $signature  = strtoupper((string)($data['md5sig'] ?? ''));
    $merchant   = (string)($data['merchant_id'] ?? '');

    if ($reference === '' || $signature === '') {
        return ['ok' => false, 'message' => 'missing fields'];
    }
    if ($merchant !== (string)config('payments.merchant_id')) {
        return ['ok' => false, 'message' => 'wrong merchant'];
    }

    $expected = payhere_notification_hash($reference, $amount, $currency, $statusCode);
    if (!hash_equals($expected, $signature)) {
        return ['ok' => false, 'message' => 'signature does not match'];
    }

    if ($statusCode === '2') {                      // 2 = payment received
        $result = confirm_payment($reference, $amount, (string)($data['method'] ?? 'card'));
        return ['ok' => in_array($result, ['ok', 'already paid'], true), 'message' => $result];
    }
    if ($statusCode === '-1') {
        fail_payment($reference, 'cancelled');
        return ['ok' => true, 'message' => 'cancelled'];
    }
    if ($statusCode === '-2' || $statusCode === '-3') {
        fail_payment($reference, 'failed');
        return ['ok' => true, 'message' => 'failed'];
    }
    return ['ok' => true, 'message' => 'pending'];
}
