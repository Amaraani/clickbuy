<?php
session_start();
require_once 'includes/db.php';

if (isset($_SESSION['user_id']) && in_array(($_SESSION['role_name'] ?? ''), ['admin', 'super_admin', 'moderator', 'support'], true)) {
    header('Location: admin-dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $sql = "
            SELECT
                u.id,
                u.role_id,
                u.first_name,
                u.last_name,
                u.email,
                u.password_hash,
                u.status,
                r.name AS role_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = :email
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            if (!in_array($user['role_name'], ['admin', 'super_admin', 'moderator', 'support'], true)) {
                $error = 'Your role is not allowed to access this area.';
            } else {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role_name'] = $user['role_name'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_email'] = $user['email'];

                switch ($user['role_name']) {
                    case 'super_admin':
                        header('Location: admin-dashboard.php');
                        exit;
                    case 'admin':
                        header('Location: admin-dashboard.php');
                        exit;
                    case 'moderator':
                        header('Location: moderator-dashboard.php');
                        exit;
                    case 'support':
                        header('Location: support-dashboard.php');
                        exit;
                }
            }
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
    <title>Login | Click&Buy</title>
    <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
</head>
<body class="auth-page">
<main class="auth-main">
    <section class="admin-auth-card">
        <div class="brand">
            <a href="admin-dashboard.php">
                <img src="/clickbuy/assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
            </a>
            <h1>Admin Log In</h1>
        </div>

        <?php if ($error): ?>
            <p class="error" style="color:red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form class="auth-form" action="" method="post">
            <label for="admin-email">Email Address</label>
            <input type="email" id="admin-email" name="email" required autocomplete="email">

            <label for="admin-password">Password</label>
            <input type="password" id="admin-password" name="password" required autocomplete="current-password">

            <label class="auth-consent">
                <input type="checkbox" name="remember_me">
                Remember me
            </label>

            <button type="submit">Log In</button>
        </form>

        <p class="auth-links">
            Forgot your password? <a href="#">Reset it here</a>
        </p>
    </section>
</main>
</body>
</html>