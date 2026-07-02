<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$userStmt = $pdo->prepare("
    SELECT id, first_name, last_name, email, created_at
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
    SELECT id, user_id, first_name, surname, email, phone, status, created_at
    FROM sellers
    WHERE user_id = ?
      AND status IN ('approved', 'active')
    LIMIT 1
");
$sellerStmt->execute([$userId]);
$seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    http_response_code(403);
    exit('No seller session found.');
}

$sellerSince = !empty($seller['created_at'])
    ? date('Y', strtotime($seller['created_at']))
    : date('Y');

$activeListingsStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM products
    WHERE seller_id = ?
      AND status = 'active'
");
$activeListingsStmt->execute([$userId]);
$activeListings = (int)$activeListingsStmt->fetchColumn();

$totalSalesStmt = $pdo->prepare("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE seller_id = ?
      AND order_status IN ('paid', 'processing', 'ready_to_deliver', 'delivered')
");
$totalSalesStmt->execute([$userId]);
$totalSalesAmount = (float)$totalSalesStmt->fetchColumn();

$pendingOrdersStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM orders
    WHERE seller_id = ?
      AND order_status = 'pending'
");
$pendingOrdersStmt->execute([$userId]);
$pendingOrders = (int)$pendingOrdersStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/style.css">
    <title>Seller Dashboard | Click&Buy</title>
</head>
<body class="dashboard-page">

<header class="container">
    <div class="brand">
        <a href="../index.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="../index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="../buyer/Account/buyer-dashboard.php">My Account</a></li>
            <li><a href="../buyer/wishlist.php">Wishlist</a></li>
            <li><a href="../buyer/cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="../index.php">Home</a> /
        <a href="seller-dashboard.php">Seller Dashboard</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Seller Dashboard</h2>
            <p>Welcome, <?= htmlspecialchars($seller['first_name']) ?>. Manage your listings, track sales, and view your payout status here.</p>
        </article>

        <article class="card">
            <h3>Sales Overview</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-label">Active Listings</span>
                    <strong class="stat-value"><?= (int)$activeListings ?></strong>
                </div>

                <div class="stat-card">
                    <span class="stat-label">Total Sales</span>
                    <strong class="stat-value">R <?= number_format($totalSalesAmount, 2) ?></strong>
                </div>

                <div class="stat-card">
                    <span class="stat-label">Pending Orders</span>
                    <strong class="stat-value"><?= (int)$pendingOrders ?></strong>
                </div>
            </div>
        </article>

        <article class="card">
            <h3>Quick Actions</h3>
            <ul class="activity-list">
                <li><a href="sell-product.php">Add a new product listing</a></li>
                <li><a href="seller-sales.php">Review your recent sales</a></li>
                <li><a href="seller-messages.php">Check buyer messages</a></li>
            </ul>
        </article>
    </section>

    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <nav class="account-nav">
            <div class="dashboard-user card">
                <img class="profile-avatar" src="../assets/images/profile-placeholder.jpg" alt="Seller profile picture">
                <h2><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['surname']) ?></h2>
                <p><?= htmlspecialchars($seller['email']) ?></p>
                <p class="highlight">Seller since <?= htmlspecialchars($sellerSince) ?></p>
            </div>

            <details open>
                <summary>Dashboard</summary>
                <ul>
                    <li><a href="seller-dashboard.php">Seller Dashboard</a></li>
                    <li><a href="../buyer/Account/buyer-dashboard.php">Buyer Dashboard</a></li>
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

            <details>
                <summary>Account Settings</summary>
                <ul>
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
                    <li><a href="../buyer/Account/help-centre.php">Help Centre</a></li>
                    <li><a href="../buyer/Account/signout.php">Log Out</a></li>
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