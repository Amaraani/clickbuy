<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$conversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;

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

$conversation = null;
$messages = [];

if ($conversationId > 0) {
    $convStmt = $pdo->prepare("
        SELECT
            c.id,
            c.buyer_id,
            c.seller_id,
            c.product_id,
            c.order_id,
            c.created_at,
            c.updated_at,
            s.first_name AS seller_first_name,
            s.surname AS seller_surname
        FROM conversations c
        LEFT JOIN sellers s ON s.id = c.seller_id
        WHERE c.id = ? AND c.buyer_id = ?
        LIMIT 1
    ");
    $convStmt->execute([$conversationId, $userId]);
    $conversation = $convStmt->fetch(PDO::FETCH_ASSOC);

    if ($conversation) {
        $msgStmt = $pdo->prepare("
            SELECT sender_type, sender_id, message, is_read, created_at
            FROM conversation_messages
            WHERE conversation_id = ?
            ORDER BY created_at ASC
        ");
        $msgStmt->execute([$conversationId]);
        $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conversation) {
    $body = trim($_POST['chat_message'] ?? '');

    if ($body !== '') {
        $insertStmt = $pdo->prepare("
            INSERT INTO conversation_messages (
                conversation_id,
                sender_type,
                sender_id,
                message,
                is_read,
                created_at
            ) VALUES (?, 'buyer', ?, ?, 0, NOW())
        ");
        $insertStmt->execute([$conversationId, $userId, $body]);

        $updateStmt = $pdo->prepare("
            UPDATE conversations
            SET updated_at = NOW()
            WHERE id = ?
        ");
        $updateStmt->execute([$conversationId]);

        header('Location: chat.php?conversation_id=' . $conversationId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Chat | Click&Buy</title>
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
        <a href="messages.php">Messages</a> /
        <a href="chat.php?conversation_id=<?= (int)$conversationId ?>">Chat</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Chat</h2>
            <p>Keep your conversations with sellers in one place.</p>
        </article>

        <section class="card chat-layout" aria-label="Chat conversation">
            <article class="chat-thread">
                <?php if (!$conversation): ?>
                    <h3>No chats yet</h3>
                    <p>You have no chats yet. Open a conversation from Messages to start chatting.</p>
                <?php else: ?>
                    <?php
                    $sellerName = trim(($conversation['seller_first_name'] ?? '') . ' ' . ($conversation['seller_surname'] ?? '')) ?: 'Seller';
                    $orderLabel = !empty($conversation['order_id'])
                        ? 'Order #' . (int)$conversation['order_id']
                        : 'Product Conversation';
                    ?>
                    <h3><?= htmlspecialchars($sellerName) ?></h3>
                    <p><strong>Order:</strong> <?= htmlspecialchars($orderLabel) ?></p>

                    <section aria-label="Messages thread" class="chat-messages">
                        <?php if ($messages): ?>
                            <?php foreach ($messages as $msg): ?>
                                <div class="message<?= $msg['sender_type'] === 'buyer' ? ' me' : '' ?>">
                                    <p>
                                        <strong><?= $msg['sender_type'] === 'buyer' ? 'You' : 'Seller' ?>:</strong>
                                        <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                    </p>
                                    <small><?= htmlspecialchars(date('d M Y H:i', strtotime($msg['created_at']))) ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No messages yet. Start the conversation.</p>
                        <?php endif; ?>
                    </section>

                    <form action="chat.php?conversation_id=<?= (int)$conversationId ?>" method="post" class="chat-form">
                        <label for="chat-message">Type your message</label>
                        <textarea id="chat-message" name="chat_message" rows="5" placeholder="Write a message..."></textarea>
                        <button type="submit">Send</button>
                    </form>
                <?php endif; ?>
            </article>
        </section>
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