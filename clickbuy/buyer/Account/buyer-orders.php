<?php
session_start();
require_once '../../includes/db.php';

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

$memberSince = !empty($user['created_at']) ? date('Y', strtotime($user['created_at'])) : date('Y');

$stmt = $pdo->prepare("
    SELECT
        o.id,
        o.order_number,
        o.created_at,
        o.total_amount,
        o.order_status,
        COUNT(oi.id) AS item_count
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.buyer_id = ?
    GROUP BY o.id, o.order_number, o.created_at, o.total_amount, o.order_status
    ORDER BY o.created_at DESC
");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

function orderStatusLabel(string $status): string {
    return match ($status) {
        'pending' => 'Awaiting EFT Proof',
        'paid' => 'Seller Confirmed',
        'processing' => 'Processing',
        'ready_to_deliver' => 'Ready to Deliver',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'disputed' => 'Disputed',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>My Orders | Click&Buy</title>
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
        <a href="buyer-orders.php">Orders</a>
    </div>
</nav>

<main class="orders-layout container">
    <section class="dashboard-content">
        <article class="card">
            <h2>My Orders</h2>
            <p>View your purchase history, payment status, and delivery progress below.</p>
        </article>

        <article class="card">
            <h3>Order History</h3>
            <div class="orders-table-wrap">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th scope="col">Order ID</th>
                            <th scope="col">Date</th>
                            <th scope="col">Items</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders): ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><?= htmlspecialchars($order['order_number']) ?></td>
                                    <td><?= htmlspecialchars(date('d M Y', strtotime($order['created_at']))) ?></td>
                                    <td><?= (int)$order['item_count'] ?></td>
                                    <td>R<?= number_format((float)$order['total_amount'], 2) ?></td>
                                    <td><?= htmlspecialchars(orderStatusLabel($order['order_status'])) ?></td>
                                    <td>
                                        <a href="order-details.php?id=<?= (int)$order['id'] ?>">View Details</a>
                                        <br>
                                        <a href="../seller/seller-messages.php?order_id=<?= (int)$order['id'] ?>">Message Seller</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">You have no orders yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card orders-status-guide">
            <h3>Order Status Guide</h3>
            <dl>
                <dt>Awaiting EFT Proof</dt>
                <dd>The buyer still needs to upload payment proof.</dd>

                <dt>Seller Confirmed</dt>
                <dd>The seller has confirmed receiving the payment.</dd>

                <dt>Ready to Deliver</dt>
                <dd>The order is ready for pickup or delivery.</dd>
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