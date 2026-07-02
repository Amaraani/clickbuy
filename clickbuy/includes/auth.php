<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role_name']);
}

function hasRole(array $allowedRoles): bool
{
    if (!isLoggedIn()) {
        return false;
    }

    return in_array($_SESSION['role_name'], $allowedRoles, true);
}

function redirectToLogin(): void
{
    header('Location: login.php');
    exit;
}

function renderRestrictedAccess(): void
{
    http_response_code(403);
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restricted access</title>
    <link rel="stylesheet" href="../assets/admin-stylesheet.css">
</head>
<body class="auth-page">
    <main class="auth-main">
        <section class="admin-auth-card">
            <h1>Restricted access</h1>
            <p>You do not have permission to view this page.</p>
            <p><a href="login.php">Go to login</a></p>
        </section>
    </main>
</body>
</html>';
    exit;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirectToLogin();
    }
}

function requireRole(array $allowedRoles): void
{
    if (!isLoggedIn()) {
        redirectToLogin();
    }

    if (!hasRole($allowedRoles)) {
        renderRestrictedAccess();
    }
}