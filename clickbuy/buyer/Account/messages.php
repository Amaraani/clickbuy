<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../signin.php');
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

// IMPORTANT: real table name is `conversations`
$inboxStmt = $pdo->prepare("
    SELECT
        c.id,
        c.order_id,
        c.product_id,
        c.updated_at,
        s.first_name AS seller_first_name,
        s.surname AS seller_surname,
        (
            SELECT cm.message
            FROM conversation_messages cm
            WHERE cm.conversation_id = c.id
            ORDER BY cm.created_at DESC
            LIMIT 1
        ) AS last_message
    FROM conversations c
    LEFT JOIN sellers s ON s.id = c.seller_id
    WHERE c.buyer_id = ?
    ORDER BY c.updated_at DESC
");
$inboxStmt->execute([$userId]);
$conversations = $inboxStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Messages | Click&Buy</title>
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
        <a href="messages.php">Messages</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Messages</h2>
            <p>Keep track of conversations with sellers, support, and order-related updates.</p>
        </article>

        <article class="card">
            <h3>Inbox</h3>
            <div class="message-list">
                <?php if ($conversations): ?>
                    <?php foreach ($conversations as $conv): ?>
                        <?php
                        $sellerName = trim(($conv['seller_first_name'] ?? '') . ' ' . ($conv['seller_surname'] ?? '')) ?: 'Seller';
                        $orderLabel = $conv['order_id'] ? 'Order #' . (int)$conv['order_id'] : 'Product Conversation';
                        $lastTime = date('d M Y H:i', strtotime($conv['updated_at']));
                        $lastMessage = $conv['last_message'] ?? '';
                        ?>
                        <a class="message-item"
                           href="chat.php?conversation_id=<?= (int)$conv['id'] ?>">
                            <strong><?= htmlspecialchars($sellerName) ?></strong>
                            <span><?= htmlspecialchars($orderLabel) ?></span>
                            <small>Last message: <?= htmlspecialchars($lastTime) ?></small>
                            <p><?= htmlspecialchars($lastMessage) ?></p>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>You have no messages yet.</p>
                <?php endif; ?>
            </div>
        </article>

        <article class="card">
            <h3>Inbox Tips</h3>
            <ul class="activity-list">
                <li>Open a conversation to continue the thread.</li>
                <li>Unread messages are highlighted in the inbox.</li>
                <li>Order-related chats can be linked directly from your orders.</li>
            </ul>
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

            <details open>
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