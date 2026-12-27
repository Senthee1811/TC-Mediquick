<?php
/**
 * Prescriptions live outside public/, so the only way to one is through here,
 * and only the owner, staff and admin get past the check.
 */
require __DIR__ . '/../app/bootstrap.php';

require_login();
$prescription = get_prescription((int)query('id', '0'));
if (!$prescription) {
    abort(404, 'That prescription could not be found.');
}
if (!may_open_prescription($prescription, current_user())) {
    abort(403, 'This prescription belongs to another customer.');
}

$path = prescription_dir() . '/' . basename($prescription['file_name']);
if (!is_file($path)) {
    abort(404, 'The file is missing from storage.');
}

header('Content-Type: ' . $prescription['mime_type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="prescription-' . (int)$prescription['id'] . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
