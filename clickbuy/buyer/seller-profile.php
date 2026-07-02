<?php
session_start();
require_once '../includes/db.php';

$sellerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($sellerId <= 0) {
    die('Invalid seller profile.');
}

$sellerSql = "
    SELECT
        s.id,
        s.user_id,
        s.first_name,
        s.surname,
        s.email,
        s.phone,
        s.status,
        s.created_at,
        u.first_name AS user_first_name,
        u.last_name AS user_last_name,
        u.created_at AS user_created_at
    FROM sellers s
    INNER JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
    LIMIT 1
";

$stmt = $pdo->prepare($sellerSql);
$stmt->execute([$sellerId]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    die('Seller not found.');
}

$listingsSql = "
    SELECT
        p.id,
        p.name,
        p.price,
        pi.image_path
    FROM products p
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
    WHERE p.seller_id = ?
      AND p.status = 'active'
    ORDER BY p.created_at DESC
    LIMIT 6
";

$listingsStmt = $pdo->prepare($listingsSql);
$listingsStmt->execute([$seller['id']]);
$listings = $listingsStmt->fetchAll(PDO::FETCH_ASSOC);

$reviews = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller profile | Click&Buy</title>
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
        <a href="../Buyer/index.php">Home</a> / <a href="#">Product</a> / <a href="seller-profile.php?id=<?= (int)$seller['id'] ?>">Seller Profile</a>
    </nav>

    <section class="card profile-header">
        <img class="profile-avatar" src="../../assets/images/seller-profile.jpg" alt="Seller profile picture" loading="lazy">
        <div>
            <h2 class="section-title">Seller Profile</h2>
            <h3><?= htmlspecialchars(trim($seller['first_name'] . ' ' . $seller['surname'])) ?></h3>
            <p>Member since: <?= htmlspecialchars(date('Y', strtotime($seller['created_at']))) ?></p>
            <p>Overall Rating: 4.8/5</p>
            <p>Total Reviews: 124</p>
            <p>Response Rate: 96%</p>
            <p>Positive Feedback: Quick responder, friendly, item as described.</p>
        </div>
    </section>

    <section class="card">
        <h2 class="section-title">Seller Listings</h2>
        <div class="listing-grid">
            <?php foreach ($listings as $product): ?>
                <article class="listing-card">
                    <a href="../Buyer/product-details.php?id=<?= (int)$product['id'] ?>">
                        <img src="<?= htmlspecialchars($product['image_path'] ?: '../../assets/images/product-placeholder.jpg') ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p>Price: R<?= number_format((float)$product['price'], 2) ?></p>
                    </a>
                </article>
            <?php endforeach; ?>

            <?php if (!$listings): ?>
                <p>No active listings found for this seller.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <h2 class="section-title">Seller Reviews</h2>

        <div class="review-list">
            <article class="review">
                <h3>Buyer Name</h3>
                <p>★★★★★</p>
                <p>Great seller. The item arrived exactly as shown and communication was fast.</p>
            </article>

            <article class="review">
                <h3>Buyer Name</h3>
                <p>★★★★☆</p>
                <p>Very friendly seller and the product was in excellent condition.</p>
            </article>

            <article class="review">
                <h3>Buyer Name</h3>
                <p>★★★★★</p>
                <p>Easy transaction and the seller was very helpful throughout the process.</p>
            </article>
        </div>

        <p><a class="inline-link" href="#">View All Reviews</a></p>
    </section>

    <section class="card">
        <h2 class="section-title">About This Seller</h2>
        <p>This seller uses Click&Buy to list products, communicate with buyers, and manage sales through the platform.</p>
        <p>All communication should stay on Click&Buy for safety and moderation.</p>
    </section>

    <section class="card">
        <h2 class="section-title">Chat with Seller</h2>
        <p>Use the platform chat to ask questions or discuss the item before buying.</p>
        <p><a class="inline-link" href="chat.php?seller_id=<?= (int)$seller['id'] ?>">Message Seller</a></p>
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