<?php
/** Output escaping, URLs, flash messages, validation, CSRF and error handling. */

/** Escape everything that is printed into HTML. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return config('base_path') . $path;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function money($amount): string
{
    return config('currency') . ' ' . number_format((float)$amount, 2);
}

function pretty_date(?string $value): string
{
    return $value ? date('j M Y, g:ia', strtotime($value)) : '-';
}

/* ---------------------------------------------------------------- flash */

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Keep what the user typed when a form fails validation. */
function remember_input(array $input, array $errors): void
{
    unset($input['password'], $input['password_confirm'], $input['csrf_token']);
    $_SESSION['old']    = $input;
    $_SESSION['errors'] = $errors;
}

function old(string $field, string $default = ''): string
{
    static $old;
    if ($old === null) {
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return (string)($old[$field] ?? $default);
}

function errors(): array
{
    static $errors;
    if ($errors === null) {
        $errors = $_SESSION['errors'] ?? [];
        unset($_SESSION['errors']);
    }
    return $errors;
}

function error_for(string $field): string
{
    $all = errors();
    return $all[$field] ?? '';
}

/* ----------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Every form that changes data calls this first. */
function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(403, 'Your form session expired. Please go back and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ----------------------------------------------------------- validation */

function post(string $field, string $default = ''): string
{
    $value = $_POST[$field] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function query(string $field, string $default = ''): string
{
    $value = $_GET[$field] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function valid_email(string $value): bool
{
    return (bool)filter_var($value, FILTER_VALIDATE_EMAIL);
}

/** At least 8 characters with a letter and a number. */
function valid_password(string $value): bool
{
    return strlen($value) >= 8 && preg_match('/[A-Za-z]/', $value) && preg_match('/\d/', $value);
}

function valid_phone(string $value): bool
{
    return (bool)preg_match('/^[0-9 +()-]{9,20}$/', $value);
}

/* --------------------------------------------------------- error pages */

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $title = [403 => 'Not allowed', 404 => 'Page not found', 500 => 'Something went wrong'][$code] ?? 'Error';
    $text  = $message ?: [
        403 => 'You do not have permission to open this page.',
        404 => 'We could not find that page.',
        500 => 'The problem has been logged. Please try again.',
    ][$code] ?? 'Unexpected error.';

    $page_title = $title;
    include __DIR__ . '/header.php';
    echo '<section class="panel error-page">';
    echo '<p class="error-code">' . e($code) . '</p>';
    echo '<h1>' . e($title) . '</h1><p>' . e($text) . '</p>';
    echo '<p><a class="button" href="' . url('/index.php') . '">Back to the shop</a></p>';
    echo '</section>';
    include __DIR__ . '/footer.php';
    exit;
}

function log_problem(Throwable $error): void
{
    $dir = config('storage') . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $line = sprintf(
        "[%s] %s: %s in %s:%d\n%s\n\n",
        date('Y-m-d H:i:s'),
        get_class($error),
        $error->getMessage(),
        $error->getFile(),
        $error->getLine(),
        $error->getTraceAsString()
    );
    @file_put_contents($dir . '/error.log', $line, FILE_APPEND);
}

/** One handler for every uncaught failure (see register_handlers in bootstrap). */
function handle_error(Throwable $error): void
{
    log_problem($error);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (config('display_errors')) {
        echo '<pre>' . e($error) . '</pre>';
        exit;
    }
    abort(500);
}
