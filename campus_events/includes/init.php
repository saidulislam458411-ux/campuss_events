<?php
// Every page starts here: settings, database, session, security checks, current user.
date_default_timezone_set('Asia/Dhaka');

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/registrations.php';
require __DIR__ . '/events.php';
require __DIR__ . '/accounts.php';

session_name('campus_events');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// CSRF protection: other websites cannot submit forms on a user's behalf
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !hash_equals($_SESSION['csrf_token'], input('csrf_token'))) {
    http_response_code(400);
    exit('Your form expired. Go back, refresh the page and try again.');
}

// The logged in user, or null. Blocked users are logged out.
$user = null;
if (isset($_SESSION['user_id'])) {
    $user = query('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
    if ($user && $user['status'] === 'blocked') {
        $_SESSION = [];
        $user = null;
    }
}
