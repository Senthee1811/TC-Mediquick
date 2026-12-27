<?php
/**
 * Every public page starts with this file.
 * It sets up the session, the error handler and the shared functions.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

ini_set('display_errors', config('display_errors') ? '1' : '0');
error_reporting(E_ALL);

// One handler catches every failure; details go to the log, not to the user.
set_exception_handler('handle_error');
set_error_handler(function (int $severity, string $message, string $file, int $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
register_shutdown_function(function () {
    $last = error_get_last();
    if ($last && in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        log_problem(new ErrorException($last['message'], 0, $last['type'], $last['file'], $last['line']));
    }
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                                   // JavaScript cannot read it
        'samesite' => 'Lax',                                  // blocks most cross-site posts
        'secure'   => !empty($_SERVER['HTTPS']),               // on when the site uses HTTPS
    ]);
    session_name('mediquick_session');
    session_start();
}

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/products.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/prescriptions.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/inquiries.php';
require_once __DIR__ . '/views.php';
