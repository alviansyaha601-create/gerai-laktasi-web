<?php
// Keluar: hapus session lalu kembali ke halaman login.
require __DIR__ . '/includes/auth.php';
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
}
session_destroy();
header('Location: ' . app_url() . '/login.php');
exit;