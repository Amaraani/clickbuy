<?php
session_start();
require_once '../includes/db.php';

$productId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.stock,
        p.status,
        p.created_at,
        c.id AS category_id,
        c.name AS category_name,
        s.id AS seller_id,
        s.first_name AS seller_first_name,
        s.surname AS seller_surname,
        s.email AS seller_email
    FROM products p
    INNER JOIN categories c ON p.category_id = c.id
    INNER JOIN sellers s ON p.seller_id = s.user_id
    WHERE p.id = :id
    LIMIT 1
");
$stmt->execute(['id' => $productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> | Click&Buy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<header>
    <div class="brand">
        <a href="index.php">
            <img src="assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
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

<nav class="category-nav">
    <div class="container">
        <ul>
            <li><a href="category.php?id=<?= (int)$product['category_id'] ?>"><?= htmlspecialchars($product['category_name']) ?></a></li>
        </ul>
    </div>
</nav>

<main class="page-shell">
    <nav aria-label="Breadcrumb" class="breadcrumb">
        <a href="index.php">Home</a> / 
        <a href="category.php?id=<?= (int)$product['category_id'] ?>"><?= htmlspecialchars($product['category_name']) ?></a> / 
        <span><?= htmlspecialchars($product['name']) ?></span>
    </nav>

    <section class="product-layout">
        <section class="gallery card">
            <h2 class="section-title">Product Images</h2>
            <img class="gallery-main" src="assets/images/product-placeholder.jpg" alt="<?= htmlspecialchars($product['name']) ?>">
            <div class="gallery-thumbs">
                <img src="assets/images/product-placeholder.jpg" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
                <img src="assets/images/product-placeholder.jpg" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
            </div>
            <p><a class="inline-link" href="#">Report Seller</a></p>
        </section>

        <aside class="product-info">
            <h2 class="section-title">Product Details</h2>
            <h3><?= htmlspecialchars($product['name']) ?></h3>
            <p class="price">Price: R<?= number_format((float)$product['price'], 2) ?></p>
            <p>Category: <?= htmlspecialchars($product['category_name']) ?></p>
            <p>Availability: <?= ((int)$product['stock'] > 0) ? 'In Stock' : 'Out of Stock' ?></p>
            <p>Quantity: <?= (int)$product['stock'] ?></p>
            <p><?= nl2br(htmlspecialchars($product['description'] ?? '')) ?></p>
            <p>Seller: <?= htmlspecialchars($product['seller_first_name'] . ' ' . $product['seller_surname']) ?></p>
            <p>Seller email: <?= htmlspecialchars($product['seller_email']) ?></p>
            <p>Created: <?= htmlspecialchars($product['created_at']) ?></p>
            <a class="inline-link" href="cart.php?add=<?= (int)$product['id'] ?>">Add to Cart</a>
            <a class="inline-link" href="wishlist.php?add=<?= (int)$product['id'] ?>">Save to Wishlist</a>
        </aside>

        <section class="reviews-panel">
            <h2 class="section-title">Item Reviews</h2>
            <p>No reviews table has been added yet, so this section can be shown as static or hidden for now.</p>
        </section>

        <aside class="seller-summary">
            <h2 class="section-title">Seller Profile</h2>
            <h3><?= htmlspecialchars($product['seller_first_name'] . ' ' . $product['seller_surname']) ?></h3>
            <p>Email: <?= htmlspecialchars($product['seller_email']) ?></p>
            <p><a class="inline-link" href="seller-profile.php?id=<?= (int)$product['seller_id'] ?>">View Full Profile</a></p>
        </aside>

        <section class="chat-panel">
            <h2 class="section-title">Chat with Seller</h2>
            <p>Use the platform chat to ask questions, negotiate, and arrange delivery safely.</p>
            <p><a class="inline-link" href="chat.php?seller_id=<?= (int)$product['seller_id'] ?>">Message seller</a></p>
        </section>
    </section>
</main>
</body>
</html>