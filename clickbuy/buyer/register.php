<?php
session_start();
require_once '../includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['fname'] ?? '');
    $last_name = trim($_POST['lname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms = isset($_POST['terms']);

    if ($first_name === '' || $last_name === '' || $email === '' || $phone === '' || $password === '' || $confirm_password === '') {
        $error = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!$terms) {
        $error = 'You must accept the Terms of Use and Privacy Policy.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $check->execute(['email' => $email]);

        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (
                    role_id, first_name, last_name, email, phone,
                    password_hash, status, email_verified_at, created_at, updated_at
                ) VALUES (
                    1, :first_name, :last_name, :email, :phone,
                    :password_hash, 'active', NOW(), NOW(), NOW()
                )
            ");

            $stmt->execute([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'phone' => $phone,
                'password_hash' => $hash
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['role_id'] = 1;
            $_SESSION['role_name'] = 'buyer';
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            $_SESSION['user_email'] = $email;

            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Click&Buy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-page">
<main class="auth-main">
    <section class="auth-card">
        <h2>Create your account</h2>
        <p>Register to buy, sell, chat with sellers, and manage your Click&Buy activity.</p>

        <?php if ($error): ?>
            <p class="auth-error" style="color:red;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form class="auth-form" action="" method="post">
            <label for="fname">First Name</label>
            <input type="text" id="fname" name="fname" required autocomplete="given-name">

            <label for="lname">Last Name</label>
            <input type="text" id="lname" name="lname" required autocomplete="family-name">

            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required autocomplete="email">

            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" required autocomplete="tel">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="new-password">

            <label for="confirm-password">Confirm Password</label>
            <input type="password" id="confirm-password" name="confirm_password" required autocomplete="new-password">

            <label class="auth-consent">
                <input type="checkbox" name="terms" required>
                I agree to the <a href="#">Terms of Use</a> and <a href="#">Privacy Policy</a>
            </label>

            <button type="submit">Register</button>
        </form>

        <p class="auth-links">
            Already have an account? <a href="signin.php">Sign in here</a>
        </p>
    </section>
</main>
</body>
</html>