<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        u.created_at
    FROM users u
    WHERE u.id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('User not found.');
}

$memberSince = !empty($user['created_at']) ? date('Y', strtotime($user['created_at'])) : date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Seller Registration | Click&Buy</title>
</head>
<body class="dashboard-page">

<header>
    <div class="brand">
        <a href="../index.php">
           <img src="../../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="#" method="get" role="search">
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
        <a href="buyer-seller-registration.php">Seller Registration</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <div class="dashboard-user card">
            <img class="profile-avatar" src="../../assets/images/profile-placeholder.jpg" alt="Buyer profile picture">
            <h2><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <p class="highlight">Member since <?= htmlspecialchars($memberSince) ?></p>
        </div>

        <nav class="account-nav">
            <details open>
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

            <details>
                <summary>Account</summary>
                <ul>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="help-centre.php">Help Centre</a></li>
                    <li><a href="signout.php">Log Out</a></li>
                </ul>
            </details>
        </nav>
    </aside>

    <section class="dashboard-content">
        <article class="card registration-hero">
            <h2>Seller Registration</h2>
            <p>Would you like to become a seller on Click&Buy?</p>
            <a class="btn" href="../../seller/seller-registration.php">Register here</a>
        </article>

        <article class="card">
            <h3>Registration Requirements</h3>
            <p>Only applicants with a Gauteng address can register as sellers on Click&Buy. Your application will be reviewed by the admin team before approval.</p>
        </article>

        <article class="card">
            <h3>What Happens Next</h3>
            <ul class="activity-list">
                <li>Submit your seller application form.</li>
                <li>The admin team reviews your details.</li>
                <li>You receive approval or rejection.</li>
            </ul>
        </article>
    </section>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>

</body>
</html>


