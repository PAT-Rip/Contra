<?php
// ══════════════════════════════════════════════════════════════════
//  backend/session_helper.php — Centralized session management
//  Compatible: PHP 7.1+
//
//  Lokasi file ini: contra/backend/session_helper.php
//  (sejajar dengan config.php)
//
//  USAGE — sesuaikan path require_once dengan posisi file pemanggil:
//
//  Dari contra/API/login.php            (1 level di atas backend/):
//    require_once __DIR__ . '/../backend/session_helper.php';
//
//  Dari contra/API/admin/*.php          (2 level di atas backend/):
//    require_once __DIR__ . '/../../backend/session_helper.php';
//
//  Dari contra/API/baut/*.php           (2 level di atas backend/):
//    require_once __DIR__ . '/../../backend/session_helper.php';
//
//  Dari contra/pages/admin/*.php        (2 level di atas backend/):
//    require_once __DIR__ . '/../../backend/session_helper.php';
//
//  Dari contra/pages/baut/*.php         (2 level di atas backend/):
//    require_once __DIR__ . '/../../backend/session_helper.php';
//
//  Kemudian panggil:
//    session_guard('Admin', '../../login.php');
//    session_guard('BAUT',  '../../login.php');
//    session_guard(['Admin', 'fiber'], '../login.php');  // multi-role
// ══════════════════════════════════════════════════════════════════

// ── Polyfills for PHP < 8.0 ──────────────────────────────────────
// str_contains / str_starts_with / str_ends_with — added in PHP 8.0
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

define('SESSION_TIMEOUT', 900);   // 15 minutes inactivity (seconds)

/**
 * Configure, start, and validate the session in one call.
 *
 * FIX: Parameter type changed from  string|array  (PHP 8.0 union type)
 *      to plain  $required_access  with no type hint — compatible PHP 7.1+.
 *      Runtime type is still validated correctly via is_array().
 *
 * @param string|string[] $required_access  Role(s) allowed on this page.
 * @param string          $login_url        Redirect target on failure.
 */
function session_guard($required_access, $login_url = '/login.php')
{
    // ── 1. Harden cookie settings BEFORE session_start ──────────────
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
             || (int)(isset($_SERVER['SERVER_PORT']) ? $_SERVER['SERVER_PORT'] : 80) === 443;

    session_set_cookie_params([
        'lifetime' => 0,            // Session cookie — expires on browser close
        'path'     => '/',
        'domain'   => '',
        'secure'   => $is_https,    // HTTPS-only when available
        'httponly' => true,         // No JS access to cookie
        'samesite' => 'Strict',     // CSRF protection
    ]);

    ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
    ini_set('session.use_strict_mode', '1');  // Reject uninitialized session IDs

    session_start();

    // ── 2. Regenerate ID periodically to prevent fixation ───────────
    if (empty($_SESSION['_created'])) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    } elseif (time() - $_SESSION['_created'] > 300) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }

    // ── 3. Check authentication ──────────────────────────────────────
    if (empty($_SESSION['user_id'])) {
        _redirect_to_login($login_url, 'unauthenticated');
    }

    // ── 4. Check inactivity timeout (server-side) ────────────────────
    if (!empty($_SESSION['_last_active'])) {
        if (time() - $_SESSION['_last_active'] > SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            _redirect_to_login($login_url, 'timeout');
        }
    }
    $_SESSION['_last_active'] = time();

    // ── 5. Validate required access role ────────────────────────────
    $allowed = is_array($required_access) ? $required_access : [$required_access];
    $current = isset($_SESSION['access']) ? $_SESSION['access'] : '';
    if (!in_array($current, $allowed, true)) {
        _redirect_to_login($login_url, 'forbidden');
    }
}

/**
 * Call this immediately after setting $_SESSION on successful login.
 * Seeds the server-side inactivity clock and regenerates the session ID
 * to prevent session fixation attacks.
 */
function session_on_login()
{
    session_regenerate_id(true);
    $_SESSION['_last_active'] = time();
    $_SESSION['_created']     = time();
}

/**
 * Redirect to login and halt execution.
 *
 * FIX: Return type changed from  never  (PHP 8.1+) to no type hint,
 *      compatible with PHP 7.1+. Behaviour is identical — exit() ensures
 *      the function never returns.
 */
function _redirect_to_login($url, $reason = '')
{
    // Prevent caching of protected pages
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    $sep = str_contains($url, '?') ? '&' : '?';
    header('Location: ' . $url . ($reason ? $sep . 'reason=' . urlencode($reason) : ''));
    exit;
}