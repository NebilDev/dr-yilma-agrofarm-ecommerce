<?php
// Keep sessions alive for 8 hours (28800 seconds) — or use 86400 for 24 hours
$session_lifetime = 28800; //8hrs

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string)$session_lifetime);
    session_set_cookie_params([
        'lifetime' => $session_lifetime,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$login_url = str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '../login.php' : 'login.php';

// 1. Check if logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $login_url);
    exit;
}

// 2. Check inactivity timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $session_lifetime)) {
    $_SESSION = [];
    setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
    header('Location: ' . $login_url . '?timeout=1');
    exit;
}

// Refresh activity timestamp on each active request
$_SESSION['last_activity'] = time();

function require_role(array $allowed_roles): void {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles, true)) {
        http_response_code(403);
        require_once __DIR__ . '/403.php';
        exit;
    }
}