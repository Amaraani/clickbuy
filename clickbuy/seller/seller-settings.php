<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$userStmt = $pdo->prepare("
    SELECT id, first_name, last_name, email, phone, password_hash, created_at
    FROM users
    WHERE id = ?
    LIMIT 1
");
$userStmt->execute([$userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('User not found.');
}

$sellerStmt = $pdo->prepare("
    SELECT id, user_id, first_name, surname, email, phone, status, created_at, bio
    FROM sellers
    WHERE user_id = ?
      AND status IN ('approved','active')
    LIMIT 1
");
$sellerStmt->execute([$userId]);
$seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    http_response_code(403);
    exit('No seller account found.');
}

$sellerSince = !empty($seller['created_at'])
    ? date('Y', strtotime($seller['created_at']))
    : date('Y');

$profileMessage = '';
$profileError = '';
$securityMessage = '';
$securityError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if ($name === '' || $email === '') {
            $profileError = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileError = 'Please enter a valid email address.';
        } else {
            $parts = explode(' ', $name, 2);
            $firstName = $parts[0];
            $lastName = $parts[1] ?? '';

            try {
                $pdo->beginTransaction();

                $userUpdateStmt = $pdo->prepare("
                    UPDATE users
                    SET first_name = ?, last_name = ?, email = ?, phone = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $userUpdateStmt->execute([
                    $firstName,
                    $lastName,
                    $email,
                    $phone,
                    $userId
                ]);

                $sellerUpdateStmt = $pdo->prepare("
                    UPDATE sellers
                    SET first_name = ?, surname = ?, email = ?, phone = ?, bio = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $sellerUpdateStmt->execute([
                    $firstName,
                    $lastName,
                    $email,
                    $phone,
                    $bio,
                    $seller['id']
                ]);

                $pdo->commit();
                $profileMessage = 'Profile updated successfully.';

                $user['first_name'] = $firstName;
                $user['last_name'] = $lastName;
                $user['email'] = $email;
                $user['phone'] = $phone;

                $seller['first_name'] = $firstName;
                $seller['surname'] = $lastName;
                $seller['email'] = $email;
                $seller['phone'] = $phone;
                $seller['bio'] = $bio;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $profileError = 'Unable to update profile.';
            }
        }
    } elseif ($formType === 'security') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $securityError = 'Please fill in all password fields.';
        } elseif ($newPassword !== $confirmPassword) {
            $securityError = 'New passwords do not match.';
        } elseif (!password_verify($currentPassword, $user['password_hash'])) {
            $securityError = 'Current password is incorrect.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

            $passStmt = $pdo->prepare("
                UPDATE users
                SET password_hash = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $passStmt->execute([$newHash, $userId]);

            $securityMessage = 'Password updated successfully.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/style.css">
    <title>Account Settings | Click&Buy</title>
</head>
<body class="dashboard-page">

<header class="container">
    <div class="brand">
        <a href="../Buyer/index.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="../Buyer/index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="seller-dashboard.php">My Account</a></li>
            <li><a href="../Buyer/Account/wishlist.php">Wishlist</a></li>
            <li><a href="../Buyer/cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="../Buyer/index.php">Home</a> /
        <a href="seller-dashboard.php">My Account</a> /
        <a href="seller-settings.php">Account Settings</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Account Settings</h2>
            <p>Manage your seller profile, contact details, store preferences, and security options.</p>
        </article>

        <article class="card">
            <h3>Profile Summary</h3>
            <dl class="details-list">
                <dt>Name</dt>
                <dd><?= htmlspecialchars(trim($seller['first_name'] . ' ' . $seller['surname'])) ?></dd>

                <dt>Email</dt>
                <dd><?= htmlspecialchars($seller['email']) ?></dd>

                <dt>Phone</dt>
                <dd><?= htmlspecialchars($seller['phone'] ?? '') ?></dd>

                <dt>Store Bio</dt>
                <dd><?= htmlspecialchars($seller['bio'] ?? '') ?></dd>
            </dl>
        </article>

        <article class="card">
            <h3>Edit Profile</h3>
            <?php if ($profileError): ?>
                <p class="error-message"><?= htmlspecialchars($profileError) ?></p>
            <?php endif; ?>
            <?php if ($profileMessage): ?>
                <p class="success-message"><?= htmlspecialchars($profileMessage) ?></p>
            <?php endif; ?>
            <?php
            $currentName = trim(($seller['first_name'] ?? '') . ' ' . ($seller['surname'] ?? ''));
            ?>
            <form action="seller-settings.php" method="post" class="settings-form">
                <input type="hidden" name="form_type" value="profile">

                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($currentName) ?>">

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($seller['email']) ?>">

                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($seller['phone'] ?? '') ?>">

                <label for="bio">Store Bio</label>
                <textarea id="bio" name="bio" rows="5"><?= htmlspecialchars($seller['bio'] ?? '') ?></textarea>

                <button type="submit">Save Changes</button>
            </form>
        </article>

        <article class="card">
            <h3>Store Preferences</h3>
            <form action="#" method="post" class="settings-form">
                <label for="delivery-zone">Delivery Zone</label>
                <input type="text" id="delivery-zone" name="delivery_zone" value="Benoni &amp; nearby areas">

                <label class="check-option" for="eft-payment">
                    <input type="checkbox" id="eft-payment" name="eft_payment" checked>
                    Accept EFT payments
                </label>

                <label class="check-option" for="cod-payment">
                    <input type="checkbox" id="cod-payment" name="cod_payment" checked>
                    Accept Cash on Delivery
                </label>

                <label class="check-option" for="holiday-hours">
                    <input type="checkbox" id="holiday-hours" name="holiday_hours">
                    Show holiday hours
                </label>

                <button type="submit" disabled>Save Preferences (not yet wired)</button>
            </form>
        </article>

        <article class="card">
            <h3>Security</h3>
            <?php if ($securityError): ?>
                <p class="error-message"><?= htmlspecialchars($securityError) ?></p>
            <?php endif; ?>
            <?php if ($securityMessage): ?>
                <p class="success-message"><?= htmlspecialchars($securityMessage) ?></p>
            <?php endif; ?>
            <form action="seller-settings.php" method="post" class="settings-form">
                <input type="hidden" name="form_type" value="security">

                <label for="seller-current-password">Current Password</label>
                <input type="password" id="seller-current-password" name="current_password">

                <label for="seller-new-password">New Password</label>
                <input type="password" id="seller-new-password" name="new_password">

                <label for="seller-confirm-password">Confirm New Password</label>
                <input type="password" id="seller-confirm-password" name="confirm_password">

                <button type="submit">Update Password</button>
            </form>
        </article>
    </section>

    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <nav class="account-nav">
            <div class="dashboard-user card">
                <img class="profile-avatar" src="../../assets/images/profile-placeholder.jpg" alt="Seller profile picture">
                <h2><?= htmlspecialchars($currentName) ?></h2>
                <p><?= htmlspecialchars($seller['email']) ?></p>
                <p class="highlight">Seller since <?= htmlspecialchars($sellerSince) ?></p>
            </div>

            <details open>
                <summary>Dashboard</summary>
                <ul>
                    <li><a href="seller-dashboard.php">Seller Dashboard</a></li>
                    <li><a href="../Buyer/Account/buyer-dashboard.php">Buyer Dashboard</a></li>
                </ul>
            </details>

            <details open>
                <summary>Seller Overview</summary>
                <ul>
                    <li><a href="sell-product.php">Sell a Product</a></li>
                    <li><a href="seller-sales.php">My Sales</a></li>
                    <li><a href="seller-messages.php">Messages</a></li>
                </ul>
            </details>

            <details open>
                <summary>Account Settings</summary>
                <ul>
                    <li><a href="seller-settings.php">Settings</a></li>
                    <li><a href="seller-settings.php">Profile</a></li>
                    <li>
                        <details>
                            <summary>Language</summary>
                            <ul>
                                <li><a href="?lang=en">English</a></li>
                                <li><a href="?lang=af">Afrikaans</a></li>
                                <li><a href="?lang=zu">Zulu</a></li>
                            </ul>
                        </details>
                    </li>
                    <li><a href="../Buyer/Account/help-centre.php">Help Centre</a></li>
                    <li><a href="../Buyer/Account/signout.php">Log Out</a></li>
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