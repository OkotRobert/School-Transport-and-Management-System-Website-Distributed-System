<?php
// logout.php - POST only, so another site cannot log you out with a link.
require_once __DIR__ . '/inc/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
csrf_check();
audit('LOGOUT', 'users', (string)($_SESSION['user_id'] ?? ''));

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

session_start();
flash('success', 'You have been logged out.');
redirect('login.php');
