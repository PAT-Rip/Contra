<?php
// ──────────────────────────────────────────────────────────────────────
//  logout.php
//  Handles both:
//    - Normal logout (GET/POST → redirect to login)
//    - Auto logout from sendBeacon (?auto=1 → no redirect, no HTML)
// ──────────────────────────────────────────────────────────────────────

ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']
    );
}
session_destroy();

// If triggered by sendBeacon (?auto=1), return 204 — no body, no redirect
if (!empty($_GET['auto'])) {
    http_response_code(204);
    exit;
}

// Normal logout → redirect to login
header('Location: ../login.php');
exit;