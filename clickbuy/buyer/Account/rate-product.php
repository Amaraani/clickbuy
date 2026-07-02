<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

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

$orderItem = null;
$message = '';

if ($orderId > 0 && $productId > 0) {
    $orderItemStmt = $pdo->prepare("
        SELECT
            o.id AS order_id,
            o.order_number,
            o.order_status,
            o.buyer_id,
            oi.product_id,
            oi.product_name,
            s.first_name AS seller_first_name,
            s.surname AS seller_surname
        FROM orders o
        INNER JOIN order_items oi ON oi.order_id = o.id
        LEFT JOIN sellers s ON s.id = o.seller_id
        WHERE o.buyer_id = ?
          AND o.id = ?
          AND oi.product_id = ?
          AND o.order_status = 'delivered'
        LIMIT 1
    ");
    $orderItemStmt->execute([$userId, $orderId, $productId]);
    $orderItem = $orderItemStmt->fetch(PDO::FETCH_ASSOC);
}

if ($orderItem && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)($_POST['rating'] ?? 0);
    $reviewTitle = trim($_POST['review_title'] ?? '');
    $reviewText = trim($_POST['review_text'] ?? '');
    $wouldRecommend = $_POST['would_recommend'] ?? '';

    if ($rating < 1 || $rating > 5) {
        $message = 'Please choose a rating between 1 and 5.';
    } elseif ($reviewTitle === '' || $reviewText === '' || ($wouldRecommend !== 'yes' && $wouldRecommend !== 'no')) {
        $message = 'Please fill in all required fields.';
    } else {
        $checkStmt = $pdo->prepare("
            SELECT id
            FROM product_reviews
            WHERE product_id = ? AND buyer_id = ? AND order_id = ?
            LIMIT 1
        ");
        $checkStmt->execute([$orderItem['product_id'], $userId, $orderItem['order_id']]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $message = 'You have already reviewed this product for this order.';
        } else {
            $insertStmt = $pdo->prepare("
                INSERT INTO product_reviews (
                    product_id,
                    buyer_id,
                    order_id,
                    rating,
                    title,
                    review_text,
                    would_recommend,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $insertStmt->execute([
                $orderItem['product_id'],
                $userId,
                $orderItem['order_id'],
                $rating,
                $reviewTitle,
                $reviewText,
                $wouldRecommend
            ]);

            $message = 'Thank you! Your review has been submitted.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Rate Product | Click&Buy</title>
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
        <a href="rate-product.php">Rate Product</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Rate Product</h2>
            <p>Share your feedback after receiving your order. Your rating helps other buyers and supports trusted sellers.</p>
            <?php if ($message): ?>
                <p class="highlight"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>
        </article>

        <?php if (!$orderItem): ?>
            <article class="card">
                <h3>No reviews yet</h3>
                <p>You have no delivered order selected for review yet. Open a completed purchase to leave a rating.</p>
            </article>
        <?php else: ?>
            <article class="card">
                <h3>Order Details</h3>
                <dl class="details-list">
                    <dt>Order Number</dt>
                    <dd><?= htmlspecialchars($orderItem['order_number']) ?></dd>

                    <dt>Product</dt>
                    <dd><?= htmlspecialchars($orderItem['product_name']) ?></dd>

                    <dt>Seller</dt>
                    <dd><?= htmlspecialchars(trim(($orderItem['seller_first_name'] ?? '') . ' ' . ($orderItem['seller_surname'] ?? ''))) ?: 'N/A' ?></dd>

                    <dt>Status</dt>
                    <dd><?= htmlspecialchars(ucfirst($orderItem['order_status'])) ?></dd>
                </dl>
            </article>

            <article class="card">
                <h3>Review Form</h3>
                <form action="rate-product.php?order_id=<?= (int)$orderItem['order_id'] ?>&product_id=<?= (int)$orderItem['product_id'] ?>" method="post" class="review-form">
                    <label for="rating">Rating</label>
                    <select id="rating" name="rating" required>
                        <option value="">Select rating</option>
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very Good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>

                    <label for="review-title">Review Title</label>
                    <input type="text" id="review-title" name="review_title" placeholder="Short review title" required>

                    <label for="review-text">Your Review</label>
                    <textarea id="review-text" name="review_text" rows="6" placeholder="Write your review here..." required></textarea>

                    <label for="would-recommend">Would you recommend this product?</label>
                    <select id="would-recommend" name="would_recommend" required>
                        <option value="">Choose one</option>
                        <option value="yes">Yes</option>
                        <option value="no">No</option>
                    </select>

                    <button type="submit">Submit Review</button>
                </form>
            </article>
        <?php endif; ?>

        <article class="card">
            <h3>Review Guidelines</h3>
            <ul class="activity-list">
                <li>Be honest and respectful.</li>
                <li>Focus on product quality, delivery, and seller service.</li>
                <li>Avoid sharing personal or payment information.</li>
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

            <details>
                <summary>Messages</summary>
                <ul>
                    <li><a href="messages.php">Inbox</a></li>
                    <li><a href="chat.php">Chats</a></li>
                </ul>
            </details>

            <details open>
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