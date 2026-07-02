<?php
session_start();
require_once '../includes/db.php';

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role_name'] ?? '') === 'admin' || ($_SESSION['role_name'] ?? '') === 'super_admin' || ($_SESSION['role_name'] ?? '') === 'moderator' || ($_SESSION['role_name'] ?? '') === 'support') {
        header('Location: ../admin/login.php');
        exit;
    }
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare("
            SELECT u.id, u.role_id, u.first_name, u.last_name, u.email, u.password_hash, u.status, r.name AS role_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = :email
            LIMIT 1
        ");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_email'] = $user['email'];

            if ($user['role_name'] === 'admin' || $user['role_name'] === 'super_admin' || $user['role_name'] === 'moderator' || $user['role_name'] === 'support') {
                header('Location: ../admin/admin-dashboard.php');
                exit;
            }

            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Click&Buy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-page">
<main class="auth-main">
    <section class="auth-card">
        <h2>Sign in to continue</h2>
        <p>Log in to buy, sell, manage your account, and track your activity on Click&Buy.</p>

        <?php if ($error): ?>
            <p class="auth-error" style="color:red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form class="auth-form" action="" method="post">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required autocomplete="email">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <label class="auth-consent">
                <input type="checkbox" name="remember_me">
                Remember me
            </label>

            <button type="submit">Sign In</button>
        </form>

        <p class="auth-links">
            Forgot your password? <a href="#">Reset it here</a>
        </p>

        <p class="auth-links">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </section>
</main>
</body>
</html>