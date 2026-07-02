<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$sellerStmt = $pdo->prepare("
    SELECT id, user_id, first_name, surname, email, status, created_at
    FROM sellers
    WHERE user_id = ?
      AND status IN ('approved', 'active')
    LIMIT 1
");
$sellerStmt->execute([$userId]);
$seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    http_response_code(403);
    exit('No seller account found.');
}

$sellerId = (int)$seller['id'];
$sellerSince = !empty($seller['created_at']) ? date('Y', strtotime($seller['created_at'])) : date('Y');

function getOrCreateConversation(PDO $pdo, int $buyerId, int $sellerId, ?int $orderId = null, ?int $productId = null): int
{
    $check = $pdo->prepare("
        SELECT id
        FROM conversations
        WHERE buyer_id = ? AND seller_id = ?
          AND ((order_id IS NULL AND ? IS NULL) OR order_id = ?)
          AND ((product_id IS NULL AND ? IS NULL) OR product_id = ?)
        LIMIT 1
    ");
    $check->execute([$buyerId, $sellerId, $orderId, $orderId, $productId, $productId]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        return (int)$existing['id'];
    }

    $insert = $pdo->prepare("
        INSERT INTO conversations (buyer_id, seller_id, product_id, order_id, created_at, updated_at)
        VALUES (?, ?, ?, ?, NOW(), NOW())
    ");
    $insert->execute([$buyerId, $sellerId, $productId, $orderId]);

    return (int)$pdo->lastInsertId();
}

$activeConversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId > 0 && $activeConversationId <= 0) {
    $orderStmt = $pdo->prepare("
        SELECT id, buyer_id, seller_id
        FROM orders
        WHERE id = ? AND seller_id = ?
        LIMIT 1
    ");
    $orderStmt->execute([$orderId, $sellerId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $activeConversationId = getOrCreateConversation(
            $pdo,
            (int)$order['buyer_id'],
            (int)$order['seller_id'],
            (int)$order['id'],
            null
        );
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conversation_id'], $_POST['chat_message'])) {
    $conversationId = (int)$_POST['conversation_id'];
    $chatMessage = trim($_POST['chat_message']);

    if ($conversationId > 0 && $chatMessage !== '') {
        $convStmt = $pdo->prepare("
            SELECT id
            FROM conversations
            WHERE id = ? AND seller_id = ?
            LIMIT 1
        ");
        $convStmt->execute([$conversationId, $sellerId]);
        $conv = $convStmt->fetch(PDO::FETCH_ASSOC);

        if ($conv) {
            $insertMsg = $pdo->prepare("
                INSERT INTO conversation_messages (conversation_id, sender_type, sender_id, message, is_read, created_at)
                VALUES (?, 'seller', ?, ?, 0, NOW())
            ");
            $insertMsg->execute([$conversationId, $sellerId, $chatMessage]);

            $updateConv = $pdo->prepare("
                UPDATE conversations
                SET updated_at = NOW()
                WHERE id = ?
            ");
            $updateConv->execute([$conversationId]);
        }
    }

    header('Location: seller-messages.php?conversation_id=' . $conversationId);
    exit;
}

$conversationsStmt = $pdo->prepare("
    SELECT
        c.id,
        c.order_id,
        c.product_id,
        c.buyer_id,
        c.updated_at,
        u.first_name AS buyer_first_name,
        u.last_name AS buyer_last_name
    FROM conversations c
    JOIN users u ON u.id = c.buyer_id
    WHERE c.seller_id = ?
    ORDER BY c.updated_at DESC
");
$conversationsStmt->execute([$sellerId]);
$conversations = $conversationsStmt->fetchAll(PDO::FETCH_ASSOC);

$activeConversation = null;
$messages = [];

if ($activeConversationId > 0) {
    $convDetailStmt = $pdo->prepare("
        SELECT
            c.id,
            c.order_id,
            c.product_id,
            c.buyer_id,
            c.updated_at,
            u.first_name AS buyer_first_name,
            u.last_name AS buyer_last_name
        FROM conversations c
        JOIN users u ON u.id = c.buyer_id
        WHERE c.id = ? AND c.seller_id = ?
        LIMIT 1
    ");
    $convDetailStmt->execute([$activeConversationId, $sellerId]);
    $activeConversation = $convDetailStmt->fetch(PDO::FETCH_ASSOC);

    if ($activeConversation) {
        $msgStmt = $pdo->prepare("
            SELECT
                cm.id,
                cm.sender_type,
                cm.sender_id,
                cm.message,
                cm.is_read,
                cm.created_at
            FROM conversation_messages cm
            WHERE cm.conversation_id = ?
            ORDER BY cm.created_at ASC
        ");
        $msgStmt->execute([$activeConversationId]);
        $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);

        $markRead = $pdo->prepare("
            UPDATE conversation_messages
            SET is_read = 1
            WHERE conversation_id = ? AND sender_type = 'buyer'
        ");
        $markRead->execute([$activeConversationId]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/style.css">
    <title>Messages | Click&Buy</title>
</head>
<body class="dashboard-page">

<header class="container">
    <div class="brand">
        <a href="../Buyer/index.php"><img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo"></a>
    </div>

    <form action="../Buyer/index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="../Buyer/Account/buyer-dashboard.php">My Account</a></li>
            <li><a href="../Buyer/Account/wishlist.php">Wishlist</a></li>
            <li><a href="../Buyer/cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="../Buyer/index.php">Home</a> /
        <a href="seller-dashboard.php">My Account</a> /
        <a href="seller-messages.php">Messages</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <nav class="account-nav">
            <div class="dashboard-user card">
                <img class="profile-avatar" src="../../assets/images/profile-placeholder.jpg" alt="Seller profile picture">
                <h2><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['surname']) ?></h2>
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

            <details>
                <summary>Account Settings</summary>
                <ul>
                    <li><a href="seller-settings.php">Profile</a></li>
                    <li><a href="../Buyer/Account/help-centre.php">Help Centre</a></li>
                    <li><a href="../Buyer/Account/signout.php">Log Out</a></li>
                </ul>
            </details>
        </nav>
    </aside>

    <section class="dashboard-content">
        <article class="card">
            <h2>Messages</h2>
            <p>Manage conversations with buyers about orders, payment proof, collection, and delivery updates.</p>
        </article>

        <section class="chat-layout">
            <aside class="card conversation-panel" aria-label="Conversations">
                <h3>Conversations</h3>
                <ul class="conversation-list">
                    <?php if ($conversations): ?>
                        <?php foreach ($conversations as $conv): ?>
                            <?php
                            $isActive = ((int)$conv['id'] === (int)$activeConversationId);
                            $buyerName = trim($conv['buyer_first_name'] . ' ' . $conv['buyer_last_name']);
                            $label = $conv['order_id']
                                ? 'Order #' . (int)$conv['order_id']
                                : ($conv['product_id'] ? 'Product #' . (int)$conv['product_id'] : 'General');
                            ?>
                            <li class="conversation-item <?= $isActive ? 'active' : '' ?>">
                                <a href="seller-messages.php?conversation_id=<?= (int)$conv['id'] ?>">
                                    <strong><?= htmlspecialchars($buyerName) ?></strong>
                                    <p><?= htmlspecialchars($label) ?></p>
                                    <small>Last update: <?= htmlspecialchars(date('d M Y H:i', strtotime($conv['updated_at']))) ?></small>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="conversation-item">No conversations yet.</li>
                    <?php endif; ?>
                </ul>
            </aside>

            <article class="card message-thread">
                <?php if ($activeConversation): ?>
                    <?php
                    $buyerFullName = trim($activeConversation['buyer_first_name'] . ' ' . $activeConversation['buyer_last_name']);
                    $threadLabel = $activeConversation['order_id']
                        ? 'Order #' . (int)$activeConversation['order_id']
                        : 'No order linked';
                    ?>
                    <h3><?= htmlspecialchars($buyerFullName) ?></h3>
                    <p><strong>Thread:</strong> <?= htmlspecialchars($threadLabel) ?></p>

                    <section aria-label="Messages thread" class="thread-box">
                        <?php if ($messages): ?>
                            <?php foreach ($messages as $msg): ?>
                                <?php
                                $isSeller = $msg['sender_type'] === 'seller';
                                $cssClass = $isSeller ? 'seller-message' : 'buyer-message';
                                $who = $isSeller ? 'You' : 'Buyer';
                                ?>
                                <p class="message-bubble <?= $cssClass ?>">
                                    <strong><?= $who ?>:</strong>
                                    <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                    <br>
                                    <small><?= htmlspecialchars(date('d M Y H:i', strtotime($msg['created_at']))) ?></small>
                                </p>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No messages yet. Start the conversation below.</p>
                        <?php endif; ?>
                    </section>

                    <form action="seller-messages.php" method="post" class="message-form">
                        <input type="hidden" name="conversation_id" value="<?= (int)$activeConversation['id'] ?>">
                        <label for="chat-message">Type your message</label>
                        <textarea id="chat-message" name="chat_message" rows="5" placeholder="Write a message..." required></textarea>
                        <button type="submit">Send</button>
                    </form>
                <?php else: ?>
                    <h3>No conversation selected</h3>
                    <p>Select a conversation on the left or open a specific order thread from My Sales.</p>
                <?php endif; ?>
            </article>
        </section>
    </section>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>