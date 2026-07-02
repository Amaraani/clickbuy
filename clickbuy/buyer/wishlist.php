<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

if (isset($_GET['add'])) {
    $productId = (int)$_GET['add'];
    $check = $pdo->prepare("SELECT id FROM wishlist_items WHERE user_id = ? AND product_id = ?");
    $check->execute([$userId, $productId]);

    if (!$check->fetch()) {
        $ins = $pdo->prepare("INSERT INTO wishlist_items (user_id, product_id) VALUES (?, ?)");
        $ins->execute([$userId, $productId]);
    }

    header('Location: wishlist.php');
    exit;
}

if (isset($_GET['remove'])) {
    $wishlistItemId = (int)$_GET['remove'];
    $del = $pdo->prepare("DELETE FROM wishlist_items WHERE id = ? AND user_id = ?");
    $del->execute([$wishlistItemId, $userId]);
    header('Location: wishlist.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        wi.id AS wishlist_item_id,
        p.id AS product_id,
        p.name,
        p.price,
        p.stock,
        c.name AS category_name,
        u.first_name AS seller_first_name,
        u.last_name AS seller_last_name
    FROM wishlist_items wi
    INNER JOIN products p ON wi.product_id = p.id
    INNER JOIN categories c ON p.category_id = c.id
    INNER JOIN users u ON p.seller_id = u.id
    WHERE wi.user_id = ?
    ORDER BY wi.created_at DESC
");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

$prices = array_map(fn($x) => (float)$x['price'], $wishlistItems);
$totalSaved = count($wishlistItems);
$highestPrice = $prices ? max($prices) : 0;
$lowestPrice = $prices ? min($prices) : 0;

$me = $pdo->prepare("SELECT first_name, last_name, email, created_at FROM users WHERE id = ?");
$me->execute([$userId]);
$user = $me->fetch(PDO::FETCH_ASSOC);

$memberSince = !empty($user['created_at']) ? date('Y', strtotime($user['created_at'])) : date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist | Click&Buy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="dashboard-page">
<header class="container">
    <div class="brand">
        <a href="index.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="Account/buyer-dashboard.php">My Account</a></li>
            <li><a href="wishlist.php">Wishlist</a></li>
            <li><a href="cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="index.php">Home</a> /
        <a href="Account/buyer-dashboard.php">My Account</a> /
        <a href="wishlist.php">Wishlist</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Wishlist</h2>
            <p>Save products you like and return to them later when you are ready to buy.</p>
        </article>

        <article class="card">
            <h3>Saved Products</h3>
            <div class="wishlist-grid">
                <?php if ($wishlistItems): ?>
                    <?php foreach ($wishlistItems as $item): ?>
                        <section class="wishlist-item">
                            <h4><?= htmlspecialchars($item['name']) ?></h4>
                            <p>Seller: <?= htmlspecialchars($item['seller_first_name'] . ' ' . $item['seller_last_name']) ?></p>
                            <p>Category: <?= htmlspecialchars($item['category_name']) ?></p>
                            <p>Price: R<?= number_format((float)$item['price'], 2) ?></p>
                            <div class="wishlist-actions">
                                <a href="product-details.php?id=<?= (int)$item['product_id'] ?>">View Product</a>
                                <a href="cart.php?add=<?= (int)$item['product_id'] ?>">Add to Cart</a>
                                <a href="wishlist.php?remove=<?= (int)$item['wishlist_item_id'] ?>">Remove</a>
                            </div>
                        </section>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Your wishlist is empty.</p>
                <?php endif; ?>
            </div>
        </article>

        <article class="card">
            <h3>Wishlist Summary</h3>
            <dl class="details-list">
                <dt>Total Saved Items</dt>
                <dd><?= $totalSaved ?></dd>

                <dt>Highest Price</dt>
                <dd>R<?= number_format($highestPrice, 2) ?></dd>

                <dt>Lowest Price</dt>
                <dd>R<?= number_format($lowestPrice, 2) ?></dd>
            </dl>
        </article>
    </section>

    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <div class="dashboard-user card">
            <img class="profile-avatar" src="../assets/images/profile-placeholder.jpg" alt="Buyer profile picture">
            <h2><?= htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></h2>
            <p><?= htmlspecialchars($user['email'] ?? '') ?></p>
            <p class="highlight">Member since <?= htmlspecialchars($memberSince) ?></p>
        </div>

        <nav class="account-nav">
            <details>
                <summary>Dashboard</summary>
                <ul>
                    <li><a href="Account/buyer-dashboard.php">Buyer Dashboard</a></li>
                    <li><a href="Account/buyer-seller-registration.php">Seller Registration</a></li>
                </ul>
            </details>

            <details>
                <summary>Orders</summary>
                <ul>
                    <li><a href="Account/buyer-orders.php">My Orders</a></li>
                    <li><a href="Account/buyer-purchases.php">Purchases</a></li>
                </ul>
            </details>

            <details>
                <summary>Messages</summary>
                <ul>
                    <li><a href="Account/messages.php">Inbox</a></li>
                    <li><a href="Account/chat.php">Chats</a></li>
                </ul>
            </details>

            <details>
                <summary>Transactions</summary>
                <ul>
                    <li><a href="Account/upload-proof.php">Upload Payment Proof</a></li>
                    <li><a href="Account/rate-product.php">Rate Product</a></li>
                </ul>
            </details>

            <details open>
                <summary>Saved Items</summary>
                <ul>
                    <li><a href="wishlist.php">Wishlist</a></li>
                </ul>
            </details>

            <details>
                <summary>Account</summary>
                <ul>
                    <li><a href="Account/profile.php">Profile</a></li>
                    <li><a href="Account/help-centre.php">Help Centre</a></li>
                    <li><a href="signout.php">Log Out</a></li>
                </ul>
            </details>
        </nav>
    </aside>
</main>
</body>
</html>