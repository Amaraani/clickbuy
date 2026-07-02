<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT id, first_name, last_name, email, created_at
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Help Centre | Click&Buy</title>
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
        <a href="help-centre.php">Help Centre</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Help Centre</h2>
            <p>Find answers to common questions about orders, payments, delivery, and account settings.</p>
        </article>

        <article class="card">
            <h3>Search Help</h3>
            <form action="#" method="get" class="help-search-form">
                <label for="help-search">Search for a topic</label>
                <input type="search" id="help-search" name="help_search" placeholder="Search help articles...">
                <button type="submit">Search</button>
            </form>
        </article>

        <article class="card">
            <h3>Frequently Asked Questions</h3>
            <div class="faq-list">
                <details>
                    <summary>How do I upload payment proof?</summary>
                    <p>Go to My Account, open Upload Payment Proof, select your order, attach your EFT screenshot or PDF, and submit the form.</p>
                </details>

                <details>
                    <summary>How do I contact a seller?</summary>
                    <p>Use the Messages section in your account dashboard to send a message directly to the seller.</p>
                </details>

                <details>
                    <summary>How do I change my profile details?</summary>
                    <p>Open the Profile page in My Account and update your personal information, contact details, or preferences.</p>
                </details>

                <details>
                    <summary>How do I rate a product?</summary>
                    <p>Open a completed order or the Rate Product page and submit your rating and review after delivery.</p>
                </details>
            </div>
        </article>

        <article class="card">
            <h3>Support Topics</h3>
            <ul class="topic-links">
                <li><a href="#orders">Orders and Deliveries</a></li>
                <li><a href="#payments">Payments and Proof Uploads</a></li>
                <li><a href="#account">Account and Profile Settings</a></li>
                <li><a href="#messages">Messages and Seller Contact</a></li>
            </ul>
        </article>

        <article class="card">
            <h3>Contact Support</h3>
            <p>Email: support@clickbuy.co.za</p>
            <p>Phone: 0800 123 456</p>
            <p>Support Hours: Monday to Friday, 08:00 to 17:00</p>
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
    <small>C
opyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>