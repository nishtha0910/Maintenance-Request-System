<?php
// Never expose internal failures to clients or log submitted credentials.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (Throwable $error): void {
    error_log('Unhandled application failure: ' . get_class($error) . ' code=' . $error->getCode());
    http_response_code(503);
    header('Cache-Control: no-store');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH);
    if (is_string($path) && str_contains($path, '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'The service is temporarily unavailable. Please try again later.']);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<h1>Temporarily unavailable</h1><p>Please try again later.</p>';
    }
});
