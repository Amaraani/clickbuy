<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$messageProfile  = '';
$messagePassword = '';

// Load current user
$stmt = $pdo->prepare("
    SELECT id, first_name, last_name, email, phone, created_at
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('User not found.');
}
$memberSince = !empty($user['created_at']) ? date('Y', strtotime($user['created_at'])) : date('Y');

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_profile'])) {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        $bio      = trim($_POST['bio'] ?? '');
        $language = $_POST['default_language'] ?? 'en';
        $newsletter   = isset($_POST['newsletter']) ? 1 : 0;
        $orderAlerts  = isset($_POST['order_alerts']) ? 1 : 0;

        if ($fullName === '' || $email === '') {
            $messageProfile = 'Name and email are required.';
        } else {
            [$firstName, $lastName] = array_pad(explode(' ', $fullName, 2), 2, '');

            $updateStmt = $pdo->prepare("
                UPDATE users
                SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, bio = ?, preferred_language = ?, newsletter_opt_in = ?, order_alerts_opt_in = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([
                $firstName,
                $lastName,
                $email,
                $phone,
                $address,
                $bio,
                $language,
                $newsletter,
                $orderAlerts,
                $userId
            ]);

            $messageProfile = 'Profile updated successfully.';

            // Refresh user data
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword === '' || $confirmPassword === '') {
            $messagePassword = 'Please enter and confirm your new password.';
        } elseif ($newPassword !== $confirmPassword) {
            $messagePassword = 'New passwords do not match.';
        } else {
            // Load password hash
            $pwdStmt = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $pwdStmt->execute([$userId]);
            $row = $pwdStmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || !password_verify($currentPassword, $row['password'])) {
                $messagePassword = 'Current password is incorrect.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updPwdStmt = $pdo->prepare("
                    UPDATE users
                    SET password = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $updPwdStmt->execute([$newHash, $userId]);
                $messagePassword = 'Password updated successfully.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>My Profile | Click&Buy</title>
</head>
<body class="dashboard-page">
<header class="container">
   <div class="brand">
        <a href="../index.php">
            <img src="../../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
   </div>

   <form action="../index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
   </form>

   <nav aria-label="Primary navigation">
        <ul>
            <li><a href="buyer-dashboard.php">My Account</a></li>
            <li><a href="../wishlist.php">Wishlist</a></li>
            <li><a href="../cart.php">Shopping Cart</a></li>
        </ul>
   </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="../index.php">Home</a> /
        <a href="buyer-dashboard.php">My Account</a> /
        <a href="profile.php">Profile</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Profile</h2>
            <p>Manage your personal information, contact details, and account preferences here.</p>
            <?php if ($messageProfile): ?>
                <p class="highlight"><?= htmlspecialchars($messageProfile) ?></p>
            <?php endif; ?>
        </article>

        <article class="card">
            <h3>Profile Summary</h3>
            <dl class="details-list">
                <dt>Full Name</dt>
                <dd><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></dd>

                <dt>Email</dt>
                <dd><?= htmlspecialchars($user['email']) ?></dd>

                <dt>Phone</dt>
                <dd><?= htmlspecialchars($user['phone'] ?? '') ?></dd>

                <dt>Member Since</dt>
                <dd><?= htmlspecialchars($memberSince) ?></dd>
            </dl>
        </article>

        <article class="card">
            <h3>Edit Profile</h3>
            <form action="profile.php" method="post" class="profile-form">
                <label for="full-name">Full Name</label>
                <input type="text" id="full-name" name="full_name"
                       value="<?= htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name'])) ?>" required>

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($user['email']) ?>" required>

                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone"
                       value="<?= htmlspecialchars($user['phone'] ?? '') ?>">

                <label for="address">Address</label>
                <textarea id="address" name="address" rows="4"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>

                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" rows="4" placeholder="Tell us a little about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>

                <h3>Account Preferences</h3>

                <label for="default-language">Preferred Language</label>
                <select id="default-language" name="default_language">
                    <option value="en">English</option>
                    <option value="af">Afrikaans</option>
                    <option value="zu">Zulu</option>
                </select>

                <label class="check-option" for="newsletter">
                    <input type="checkbox" id="newsletter" name="newsletter" <?= !empty($user['newsletter_opt_in']) ? 'checked' : '' ?>>
                    Receive updates and promotions
                </label>

                <label class="check-option" for="order-alerts">
                    <input type="checkbox" id="order-alerts" name="order_alerts" <?= !empty($user['order_alerts_opt_in']) ? 'checked' : '' ?>>
                    Receive order notifications
                </label>

                <button type="submit" name="save_profile">Save Changes</button>
            </form>
        </article>

        <article class="card">
            <h3>Security</h3>
            <?php if ($messagePassword): ?>
                <p class="highlight"><?= htmlspecialchars($messagePassword) ?></p>
            <?php endif; ?>
            <form action="profile.php" method="post" class="settings-form">
                <label for="buyer-current-password">Current Password</label>
                <input type="password" id="buyer-current-password" name="current_password">

                <label for="buyer-new-password">New Password</label>
                <input type="password" id="buyer-new-password" name="new_password">

                <label for="buyer-confirm-password">Confirm New Password</label>
                <input type="password" id="buyer-confirm-password" name="confirm_password">

                <button type="submit" name="update_password">Update Password</button>
            </form>
        </article>
    </section>

    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <div class="dashboard-user card">
            <img class="profile-avatar" src="../../assets/images/profile-placeholder.jpg" alt="Buyer profile picture">
            <h2><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <p class="highlight">Member since <?= htmlspecialchars($memberSince) ?></p>
        </div>

        <nav class="account-nav">
            <details>
                <summary>Dashboard</summary>
                <ul>
                    <li><a href="buyer-dashboard.php">Buyer Dashboard</a></li>
                    <li><a href="buyer-seller-registration.php">Seller Registration</a></li>
                </ul>
            </details>

            <details>
                <summary>Orders</summary>
                <ul>
                    <li><a href="buyer-orders.php">My Orders</a></li>
                    <li><a href="buyer-purchases.php">Purchases</a></li>
                </ul>
            </details>

            <details>
                <summary>Messages</summary>
                <ul>
                    <li><a href="messages.php">Inbox</a></li>
                    <li><a href="chat.php">Chats</a></li>
                </ul>
            </details>

            <details>
                <summary>Transactions</summary>
                <ul>
                    <li><a href="upload-proof.php">Upload Payment Proof</a></li>
                    <li><a href="rate-product.php">Rate Product</a></li>
                </ul>
            </details>

            <details>
                <summary>Saved Items</summary>
                <ul>
                    <li><a href="../wishlist.php">Wishlist</a></li>
                </ul>
            </details>

            <details open>
                <summary>Account</summary>
                <ul>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="help-centre.php">Help Centre</a></li>
                    <li><a href="signout.php">Log Out</a></li>
                </ul>
            </details>
        </nav>
    </aside>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>