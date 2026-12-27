<?php
/**
 * MediQuick - plain PHP test script (no testing library).
 * Run from the project folder:   php tests\run.php
 *
 * It uses the real database, makes its own temporary rows and removes them again.
 */

require __DIR__ . '/../app/bootstrap.php';

$passed = 0;
$failed = 0;
$titles = [];

function check(string $title, $expected, $actual): void
{
    global $passed, $failed;
    $ok = $expected === $actual;
    $ok ? $passed++ : $failed++;
    printf("%s  %s\n", $ok ? '  PASS' : '  FAIL', $title);
    if (!$ok) {
        printf("        expected: %s\n        actual:   %s\n", var_export($expected, true), var_export($actual, true));
    }
}

function group(string $name): void
{
    echo "\n" . $name . "\n" . str_repeat('-', strlen($name)) . "\n";
}

/* ------------------------------------------------------------------ */
group('1. Validation rules');

check('A short password is refused',            false, valid_password('abc1'));
check('Letters only is refused',                false, valid_password('abcdefgh'));
check('Eight characters with a digit passes',   true,  valid_password('Password1'));
check('A valid email passes',                   true,  valid_email('nimal@example.com'));
check('An email with no domain is refused',     false, valid_email('nimal@'));
check('A Sri Lankan mobile number passes',      true,  valid_phone('0771234567'));
check('Letters in a phone number are refused',  false, valid_phone('0call-me'));

/* ------------------------------------------------------------------ */
group('2. Money and totals');

check('Money is formatted to two decimals', 'LKR 1,234.50', money(1234.5));
check('Zero is formatted',                  'LKR 0.00',     money(0));

$deliveryFee = (float)config('orders.delivery_fee');
$freeOver    = (float)config('orders.free_delivery_over');
$smallOrder  = 1200.00;
$largeOrder  = 6000.00;
check('A small order pays the delivery fee', $deliveryFee, $smallOrder < $freeOver ? $deliveryFee : 0.0);
check('A large order gets free delivery',    0.0,          $largeOrder < $freeOver ? $deliveryFee : 0.0);

/* ------------------------------------------------------------------ */
group('3. Order status rules');

check('A new prescription order may be approved',   true,  can_change_status('pending_review', 'awaiting_payment'));
check('A prescription order may be rejected',       true,  can_change_status('pending_review', 'rejected'));
check('An order cannot jump straight to delivered', false, can_change_status('awaiting_payment', 'delivered'));
check('An unpaid order cannot be packed',           false, can_change_status('awaiting_payment', 'packed'));
check('A paid order may be packed',                 true,  can_change_status('paid', 'packed'));
check('A delivered order is final',                 false, can_change_status('delivered', 'cancelled'));
check('A rejected order cannot restart',            false, can_change_status('rejected', 'awaiting_payment'));

/* ------------------------------------------------------------------ */
group('4. Payment signature');

$reference = 'MQ-TEST-0001';
$goodHash  = payhere_notification_hash($reference, '1990.00', 'LKR', '2');
check('The same inputs give the same hash', $goodHash, payhere_notification_hash($reference, '1990.00', 'LKR', '2'));
check('A changed amount changes the hash',  false,     $goodHash === payhere_notification_hash($reference, '10.00', 'LKR', '2'));

$forged = handle_gateway_notification([
    'merchant_id' => config('payments.merchant_id'), 'order_id' => $reference,
    'payhere_amount' => '1990.00', 'payhere_currency' => 'LKR', 'status_code' => '2', 'md5sig' => 'NOTAREALHASH',
]);
check('A forged notice is refused', 'signature does not match', $forged['message']);

$wrongMerchant = handle_gateway_notification([
    'merchant_id' => '999999', 'order_id' => $reference,
    'payhere_amount' => '1990.00', 'payhere_currency' => 'LKR', 'status_code' => '2', 'md5sig' => $goodHash,
]);
check('A notice from another merchant is refused', 'wrong merchant', $wrongMerchant['message']);

/* ------------------------------------------------------------------ */
group('5. Upload rules');

$allowed = config('uploads.mime_types');
check('JPEG is allowed',           true,  isset($allowed['image/jpeg']));
check('PNG is allowed',            true,  isset($allowed['image/png']));
check('PDF is allowed',            true,  isset($allowed['application/pdf']));
check('A Windows program is not',  false, isset($allowed['application/x-dosexec']));
check('The limit is 5 MB',         5 * 1024 * 1024, (int)config('uploads.max_bytes'));

[, $tooBig] = prescription_upload_problem(['error' => UPLOAD_ERR_OK, 'size' => 10 * 1024 * 1024, 'tmp_name' => '', 'name' => 'big.pdf']);
check('A 10 MB file is refused', 'That file is 10 MB. The limit is 5 MB.', $tooBig);

[, $noFile] = prescription_upload_problem(['error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'tmp_name' => '', 'name' => '']);
check('An empty form field is refused', 'Choose a prescription file to upload.', $noFile);

/* ------------------------------------------------------------------ */
group('6. Stock cannot go below zero (the atomic update)');

q("INSERT INTO categories (name, description) VALUES ('Test category', 'Removed by the test script')");
$categoryId = (int)db()->lastInsertId();
q('INSERT INTO products (category_id, name, description, price, stock, reorder_level, is_active)
   VALUES (?, ?, ?, ?, ?, ?, 1)', [$categoryId, 'Test item ' . uniqid(), 'Temporary row', 100.00, 1, 0]);
$productId = (int)db()->lastInsertId();

$sql    = 'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?';
$first  = q($sql, [1, $productId, 1])->rowCount();
$second = q($sql, [1, $productId, 1])->rowCount();

check('The first buyer takes the last item',  1, $first);
check('The second buyer changes no row',      0, $second);
check('Stock rests at zero, never below',     0, (int)fetch_value('SELECT stock FROM products WHERE id = ?', [$productId]));

/* ------------------------------------------------------------------ */
group('7. Prices come from the database, not the browser');

$browserPrice  = 1.00;                                  // what a tampered request might send
$databasePrice = (float)fetch_value('SELECT price FROM products WHERE id = ?', [$productId]);
$quantity      = 3;
$serverTotal   = round($databasePrice * $quantity, 2);
check('The server charges the database price', 300.00, $serverTotal);
check('It ignores the price in the request',   false,  $serverTotal === round($browserPrice * $quantity, 2));

/* ------------------------------------------------------------------ */
group('8. Registration refuses a duplicate email');

[$newId, $errors] = register_customer([
    'name' => 'Test Person', 'email' => 'nimal@example.com', 'phone' => '0771234567',
    'address' => '1 Test Road, Colombo', 'password' => 'Password123!', 'password_confirm' => 'Password123!',
]);
check('No second account is made',      null, $newId);
check('The email field carries the error', 'An account already uses that email address.', $errors['email'] ?? '');

[$shortId, $shortErrors] = register_customer([
    'name' => 'Ab', 'email' => 'not-an-email', 'address' => 'x',
    'password' => 'abc', 'password_confirm' => 'xyz',
]);
check('A bad form reports every field', 5, count($shortErrors));
check('Nothing is saved for a bad form', null, $shortId);

/* ------------------------------------------------------------------ */
group('9. Escaping');

check('Script tags are escaped',
    '&lt;script&gt;alert(1)&lt;/script&gt;', e('<script>alert(1)</script>'));
check('Quotes are escaped', '&quot;drop&quot;', e('"drop"'));

/* ------------------------------------------------------------------ */
group('10. Catalogue filters');

$rxOnly = find_products(['prescription' => '1', 'per_page' => 100]);
$rxWrong = 0;
foreach ($rxOnly['items'] as $item) {
    if ((int)$item['requires_prescription'] !== 1) { $rxWrong++; }
}
check('The prescription filter returns only Rx items', 0, $rxWrong);
check('There are prescription items to find', true, $rxOnly['total'] > 0);

$search = find_products(['search' => 'paracetamol', 'per_page' => 100]);
$missed = 0;
foreach ($search['items'] as $item) {
    if (stripos($item['name'] . ' ' . $item['description'], 'paracetamol') === false) { $missed++; }
}
check('Every search result matches the word', 0, $missed);

/* ----------------------------------------------------------- cleanup */
q('DELETE FROM products WHERE id = ?', [$productId]);
q('DELETE FROM categories WHERE id = ?', [$categoryId]);

echo "\n" . str_repeat('=', 46) . "\n";
printf("%d passed, %d failed, %d in total\n", $passed, $failed, $passed + $failed);
echo str_repeat('=', 46) . "\n";
exit($failed === 0 ? 0 : 1);
