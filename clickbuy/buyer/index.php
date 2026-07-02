<?php
session_start();
require_once '../includes/db.php';

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.stock,
        p.status,
        c.name AS category_name,
        c.id AS category_id,
        u.first_name AS seller_first_name,
        u.last_name AS seller_last_name
    FROM products p
    INNER JOIN categories c ON p.category_id = c.id
    INNER JOIN users u ON p.seller_id = u.id
    WHERE p.status = 'active'
";

$params = [];

if ($search !== '') {
    $sql .= " AND (p.name LIKE :search OR p.description LIKE :search)";
    $params['search'] = "%{$search}%";
}

$sql .= " ORDER BY p.created_at DESC LIMIT 12";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categoriesStmt = $pdo->query("
    SELECT id, name
    FROM categories
    WHERE status = 'active'
    ORDER BY name ASC
");
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Click&Buy | Home</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header class="container">
    <div class="brand">
        <a href="index.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search" value="<?= htmlspecialchars($search) ?>">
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
            <li><a href="food.php">Food &amp; Drinks</a></li>
            <li><a href="handcrafts.php">Hand crafts</a></li>
            <li><a href="home-living.php">Home &amp; Living</a></li>
            <li><a href="clothes.php">Clothes</a></li>
            <li><a href="accessories.php">Accessories</a></li>
        </ul>
    </div>
</nav>

<main class="container">
    <section class="hero">
        <h2>Welcome to Click&Buy</h2>
        <p>Click&Buy is a platform where you can buy and sell local products from trusted sellers in your community.</p>
        <p>Browse products, chat with sellers, and complete transactions with confidence.</p>
    </section>

    <section class="categories">
    <h2>Featured Categories</h2>
    <div class="category-grid">
        <article>
            <h3>Food &amp; Drinks</h3>
            <p>Hot meals, snacks, fruit, vegetables, and drinks.</p>
            <a class="btn" href="food.php">View All</a>
        </article>

        <article>
            <h3>Handcrafts</h3>
            <p>Beaded items, wooden crafts, woven baskets, and more.</p>
            <a class="btn" href="handcrafts.php">View All</a>
        </article>

        <article>
            <h3>Home &amp; Living</h3>
            <p>Kitchenware, décor, storage, bedding, and household items.</p>
            <a class="btn" href="home-living.php">View All</a>
        </article>

        <article>
            <h3>Clothes</h3>
            <p>Women, men, babies, and kids clothing.</p>
            <a class="btn" href="clothes.php">View All</a>
        </article>

        <article>
            <h3>Accessories</h3>
            <p>Necklaces, rings, bracelets, eyewear, and headwear.</p>
            <a class="btn" href="accessories.php">View All</a>
        </article>
    </div>
</section>

    <section class="featured">
        <h2>Featured Products</h2>
        <div class="featured-grid">
            <?php if ($products): ?>
                <?php foreach ($products as $product): ?>
                    <article>
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p>Category: <?= htmlspecialchars($product['category_name']) ?></p>
                        <p>Seller: <?= htmlspecialchars($product['seller_first_name'] . ' ' . $product['seller_last_name']) ?></p>
                        <p>Price: <span class="highlight">R<?= number_format((float)$product['price'], 2) ?></span></p>
                        <p>Stock: <?= (int)$product['stock'] ?></p>
                        <p><?= htmlspecialchars(substr($product['description'], 0, 120)) ?>...</p>
                        <a class="btn" href="product-details.php?id=<?= (int)$product['id'] ?>">View Product</a>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No products found.</p>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>