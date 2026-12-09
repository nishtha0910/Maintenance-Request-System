<?php
// Configure before starting a session; preserve the hosted database session handler.
function startApplicationSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $existing = session_get_cookie_params();
    $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_cookies', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_set_cookie_params([
        'lifetime' => $existing['lifetime'],
        'path' => $existing['path'],
        'domain' => $existing['domain'],
        'secure' => $existing['secure'] || $https || (bool) getenv('VERCEL'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.gc_maxlifetime', '1800');
    session_start();
    $now = time();
    if (isset($_SESSION['user_id'])) {
        $lastActivity = $_SESSION['last_activity'] ?? $now;
        if (!is_int($lastActivity) || $now - $lastActivity >= 1800) {
            $_SESSION = [];
            session_regenerate_id(true);
        } else {
            $_SESSION['last_activity'] = $now;
        }
    }
    header('Cache-Control: no-store');
}
