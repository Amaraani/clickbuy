<?php
session_start();
require_once __DIR__ . '/../../includes/db.php';

// Require logged-in buyer (shared signin)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Load buyer user record
$stmt = $pdo->prepare("
    SELECT
        id,
        first_name,
        last_name,
        email,
        created_at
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

$memberSince = !empty($user['created_at'])
    ? date('Y', strtotime($user['created_at']))
    : date('Y');

$buyerId = $user['id'];

// Check if this user is also a registered seller
// Assumes sellers.user_id references users.id
$sellerCheckStmt = $pdo->prepare("
    SELECT id
    FROM sellers
    WHERE user_id = ?
    LIMIT 1
");
$sellerCheckStmt->execute([$buyerId]);
$isSeller = (bool)$sellerCheckStmt->fetch(PDO::FETCH_ASSOC);

// Buyer metrics
$pendingOrdersStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM orders
    WHERE buyer_id = ?
      AND order_status = 'pending'
");
$pendingOrdersStmt->execute([$buyerId]);
$pendingOrders = (int)$pendingOrdersStmt->fetchColumn();

$wishlistStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM wishlist_items
    WHERE user_id = ?
");
$wishlistStmt->execute([$buyerId]);
$wishlistCount = (int)$wishlistStmt->fetchColumn();

$messageCount = 0;
if (!empty($user['email'])) {
    $messagesStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM messages
        WHERE sender_email = ?
    ");
    $messagesStmt->execute([$user['email']]);
    $messageCount = (int)$messagesStmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buyer Dashboard | Click&Buy</title>
    <link rel="stylesheet" href="../../assets/style.css">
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
        <a href="buyer-dashboard.php">My Account</a>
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
                    <?php if ($isSeller): ?>
                        <li><a href="../../seller/seller-dashboard.php">Seller Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="buyer-seller-registration.php">Seller Registration</a></li>
                    <?php endif; ?>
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

    <section class="dashboard-content" aria-label="Dashboard content">
        <article class="card dashboard-hero">
            <h2>Buyer Dashboard</h2>
            <p>Welcome back, <?= htmlspecialchars($user['first_name']) ?>. Select an option from the sidebar to manage your account.</p>
        </article>

        <section class="overview-grid" aria-label="Overview metrics">
            <article class="metric card">
                <h3>Pending Orders</h3>
                <p class="metric-value"><?= (int)$pendingOrders ?></p>
            </article>
            <article class="metric card">
                <h3>Messages</h3>
                <p class="metric-value"><?= (int)$messageCount ?></p>
            </article>
            <article class="metric card">
                <h3>Wishlist Items</h3>
                <p class="metric-value"><?= (int)$wishlistCount ?></p>
            </article>
        </section>

        <article class="card" id="buyer-dashboard-panel">
            <h3>Buyer Dashboard Panel</h3>
            <p>This panel will show buyer account activity, summaries, and order updates.</p>
        </article>

        <article class="card">
            <h3>Recent Activity</h3>
            <ul class="activity-list">
                <li>Proof uploaded for ORDER_123.</li>
                <li>Seller confirmed payment for ORDER_124.</li>
                <li>Review submitted for Women's Dress.</li>
            </ul>
        </article>

        <?php if (!$isSeller): ?>
            <article class="card" id="seller-register-panel">
                <h3>Seller Registration</h3>
                <p>If you would like to become a seller on Click&Buy, click the link below.</p>
                <a class="btn" href="buyer-seller-registration.php">Register as Seller</a>
            </article>
        <?php else: ?>
            <article class="card" id="seller-register-panel">
                <h3>Seller Account</h3>
                <p>You are already registered as a seller. Use the Seller Dashboard link in the sidebar to manage your listings and sales.</p>
            </article>
        <?php endif; ?>
    </section>
</main>

<footer class="site-footer">
    <small>&copy; 2026 Click&Buy</small>
</footer>
</body>
</html>