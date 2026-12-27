<?php
/**
 * PayHere posts the payment result here, server to server.
 * Nothing the browser says is trusted: the signature decides.
 */
require __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');

if (!is_post()) {
    http_response_code(405);
    echo 'POST only';
    exit;
}

$result = handle_gateway_notification($_POST);

// A failed signature is logged; the customer never sees this page.
if (!$result['ok']) {
    log_problem(new RuntimeException('Payment notice refused: ' . $result['message'] .
        ' ref=' . (string)($_POST['order_id'] ?? '')));
    http_response_code(400);
    echo 'refused';
    exit;
}

echo 'ok';
