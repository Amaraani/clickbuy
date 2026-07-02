<?php
session_start();
require_once '../includes/db.php';

$sellerId = (int)($_GET['seller_id'] ?? 0);

if ($sellerId <= 0) {
    http_response_code(400);
    exit('Invalid seller.');
}

$stmt = $pdo->prepare("
    SELECT
        s.id,
        s.first_name,
        s.surname,
        s.email,
        s.phone,
        s.status
    FROM sellers s
    WHERE s.id = ?
    LIMIT 1
");
$stmt->execute([$sellerId]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    http_response_code(404);
    exit('Seller not found.');
}

$sellerName = $seller['first_name'] . ' ' . $seller['surname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat | Click&Buy</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>

<header>
    <div class="brand">
        <a href="../Buyer/index.php">
            <img src="../../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="#" method="get" role="search">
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

<nav class="category-nav">
    <div class="container">
        <ul>
            <li><a href="../Buyer/food.php">Food &amp; Drinks</a></li>
            <li><a href="../Buyer/handcrafts.php">Hand crafts</a></li>
            <li><a href="../Buyer/home-living.php">Home &amp; Living</a></li>
            <li><a href="../Buyer/clothes.php">Clothes</a></li>
            <li><a href="../Buyer/accessories.php">Accessories</a></li>
        </ul>
    </div>
</nav>

<main class="page-shell">
    <nav aria-label="Breadcrumb" class="breadcrumb">
        <a href="../Buyer/index.php">Home</a> / <a href="#">Product</a> / <a href="chat.php?seller_id=<?= (int)$seller['id'] ?>">Chat</a>
    </nav>

    <section class="card chat-thread">
        <div class="chat-thread-header">
            <h2 class="thread-title"><?= htmlspecialchars($sellerName) ?></h2>
            <p>Ask questions, negotiate, and arrange the purchase safely on the platform.</p>
            <p>Messages will be monitored by admin for safety purposes.</p>
        </div>

        <div class="conversation">
            <article class="message">
                <h4><?= htmlspecialchars($sellerName) ?></h4>
                <p>Hi, thanks for your interest. How can I help you?</p>
            </article>

            <article class="message me">
                <h4>You</h4>
                <p>Hello, is this item still available?</p>
            </article>

            <article class="message">
                <h4><?= htmlspecialchars($sellerName) ?></h4>
                <p>Yes, it is still available. Let me know if you need more photos or details.</p>
            </article>
        </div>

        <div class="chat-composer">
            <h3 class="section-title">Send a Message</h3>
            <form action="#" method="post" class="message-form">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="5" required></textarea>
                <button type="submit">Send</button>
            </form>
        </div>

        <div class="chat-actions">
            <h3 class="section-title">Quick Actions</h3>
            <ul class="quick-actions">
                <li><a href="#">Ask if the item is still available</a></li>
                <li><a href="#">Request more photos</a></li>
                <li><a href="#">Ask about delivery</a></li>
                <li><a href="#">Ask about payment method</a></li>
            </ul>
        </div>
    </section>
</main>

<footer class="site-footer">
    <section>
        <h4>About</h4>
        <ul>
            <li><a href="#">Click&Buy</a></li>
            <li><a href="#">How to Click&Buy</a></li>
            <li><a href="#">Contact Us</a></li>
            <li><a href="#">Testimonials</a></li>
        </ul>
    </section>

    <section>
        <h4>Policies</h4>
        <ul>
            <li><a href="#">Terms &amp; Conditions</a></li>
            <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Dispute Policy</a></li>
        </ul>
    </section>

    <section>
        <h4>Help</h4>
        <ul>
            <li><a href="#">Help Center</a></li>
            <li><a href="#">Q&amp;A</a></li>
        </ul>
    </section>

    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>

</body>
</html>