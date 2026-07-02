<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Load user for sidebar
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

$memberSince = !empty($user['created_at']) ? date('Y', strtotime($user['created_at'])) : date('Y');

// Purchase history: one row per order
$purchasesStmt = $pdo->prepare("
    SELECT
        o.id,
        o.order_number,
        o.created_at,
        o.total_amount,
        o.order_status,
        MIN(oi.product_name) AS first_product,
        SUM(oi.qty) AS total_qty
    FROM orders o
    INNER JOIN order_items oi ON oi.order_id = o.id
    WHERE o.buyer_id = ?
    GROUP BY o.id, o.order_number, o.created_at, o.total_amount, o.order_status
    ORDER BY o.created_at DESC
");
$purchasesStmt->execute([$userId]);
$purchases = $purchasesStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Purchases | Click&Buy</title>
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
        <a href="buyer-purchases.php">Purchases</a>
    </div>
</nav>

<main class="orders-layout container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Purchases</h2>
            <p>Track your completed and in-progress purchases here.</p>
        </article>

        <article class="card">
            <h3>Purchase History</h3>
            <div class="orders-table-wrap">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th scope="col">Purchase ID</th>
                            <th scope="col">Date</th>
                            <th scope="col">Product</th>
                            <th scope="col">Qty</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($purchases): ?>
                        <?php foreach ($purchases as $purchase): ?>
                            <tr>
                                <td><?= htmlspecialchars($purchase['order_number']) ?></td>
                                <td><?= htmlspecialchars(date('d M Y', strtotime($purchase['created_at']))) ?></td>
                                <td><?= htmlspecialchars($purchase['first_product']) ?></td>
                                <td><?= (int)$purchase['total_qty'] ?></td>
                                <td>R<?= number_format((float)$purchase['total_amount'], 2) ?></td>
                                <td><?= htmlspecialchars(ucfirst($purchase['order_status'])) ?></td>
                                <td>
                                    <a href="order-details.php?id=<?= (int)$purchase['id'] ?>">View Details</a>
                                    <br>
                                    <a href="../seller/seller-messages.php?order_id=<?= (int)$purchase['id'] ?>">Message Seller</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">You have no purchases yet.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card orders-status-guide">
            <h3>Purchase Status Guide</h3>
            <dl>
                <dt>Completed</dt>
                <dd>The purchase has been fulfilled and closed.</dd>

                <dt>Pending</dt>
                <dd>The order is placed but not yet processed.</dd>

                <dt>Ready to Deliver / Pending Delivery</dt>
                <dd>The seller is preparing the order or delivery is in progress.</dd>

                <dt>Seller Confirmed</dt>
                <dd>The seller has confirmed payment and is processing the order.</dd>
            </dl>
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

            <details open>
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
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>