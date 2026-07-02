<?php
session_start();

$isAdmin = in_array(($_SESSION['role_name'] ?? ''), ['admin', 'super_admin', 'moderator', 'support'], true);

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

if ($isAdmin) {
    header('Location: ../admin/login.php');
    exit;
}

header('Location: ../signin.php');
exit;