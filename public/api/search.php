<?php
/** Live search for the JavaScript box. Read-only, so no CSRF token is needed. */
require __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$term = query('q');
echo json_encode(['items' => search_suggestions($term)], JSON_UNESCAPED_UNICODE);
