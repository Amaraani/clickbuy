<?php
session_start();
require_once '../includes/db.php';

$categoryName = 'Handcrafts';

$categoryStmt = $pdo->prepare("
    SELECT id, name
    FROM categories
    WHERE name = ? AND status IN ('active', 'featured')
    LIMIT 1
");
$categoryStmt->execute([$categoryName]);
$category = $categoryStmt->fetch(PDO::FETCH_ASSOC);

$products = [];
if ($category) {
    $sql = "
        SELECT
            p.id,
            p.name,
            p.price,
            u.first_name,
            u.last_name,
            pi.image_path
        FROM products p
        INNER JOIN sellers s ON p.seller_id = s.id
        INNER JOIN users u ON s.user_id = u.id
        LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
        WHERE p.category_id = ?
          AND p.status = 'active'
    ";

    $params = [$category['id']];

    if (!empty($_GET['min_price'])) {
        $sql .= " AND p.price >= ?";
        $params[] = (float)$_GET['min_price'];
    }

    if (!empty($_GET['max_price'])) {
        $sql .= " AND p.price <= ?";
        $params[] = (float)$_GET['max_price'];
    }

    if (!empty($_GET['search'])) {
        $sql .= " AND p.name LIKE ?";
        $params[] = '%' . trim($_GET['search']) . '%';
    }

    $sort = $_GET['sort'] ?? 'price-low-high';
    if ($sort === 'price-high-low') {
        $sql .= " ORDER BY p.price DESC";
    } else {
        $sql .= " ORDER BY p.price ASC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hand Crafts | Click&Buy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header class="container">
    <div class="brand">
        <a href="index.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="handcrafts.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="Account/buyer-dashboard.php">My Account</a></li>
            <li><a href="Account/wishlist.php">Wishlist</a></li>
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
    <nav aria-label="Breadcrumb" class="breadcrumb">
        <a href="index.php">Home</a> / <a href="handcrafts.php">Handcrafts</a>
    </nav>

    <section class="hero">
        <h2>Handcrafts</h2>
        <p>Browse handmade products such as baskets, beaded items, wooden crafts, pottery, fabric crafts, and customised gifts.</p>
    </section>

    <div class="category-layout">
        <aside class="filter-card">
            <h3>Filter</h3>
            <form action="handcrafts.php" method="get" class="filter-form">
                <div class="form-group">
                    <label for="min-price">Price From</label>
                    <input type="number" id="min-price" name="min_price" placeholder="Min price" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="max-price">Price To</label>
                    <input type="number" id="max-price" name="max_price" placeholder="Max price" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="sort">Sort By:</label>
                    <select name="sort" id="sort">
                        <option value="price-low-high" <?= (($_GET['sort'] ?? '') === 'price-low-high') ? 'selected' : '' ?>>Price (Low to High)</option>
                        <option value="price-high-low" <?= (($_GET['sort'] ?? '') === 'price-high-low') ? 'selected' : '' ?>>Price (High to Low)</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit">Apply</button>
                    <a class="secondary-btn" href="handcrafts.php">Clear All</a>
                </div>
            </form>
        </aside>

        <section class="product-section featured">
            <div class="featured-grid">
                <?php if ($products): ?>
                    <?php foreach ($products as $product): ?>
                        <article class="product-card">
                            <a href="product-details.php?id=<?= (int)$product['id'] ?>">
                                <img src="<?= htmlspecialchars($product['image_path'] ?: '../assets/images/product-placeholder.jpg') ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
                                <h3><?= htmlspecialchars($product['name']) ?></h3>
                                <p>Price: <span class="highlight">R<?= number_format((float)$product['price'], 2) ?></span></p>
                                <p>Seller: <?= htmlspecialchars($product['first_name'] . ' ' . $product['last_name']) ?></p>
                            </a>
                            <a class="checkout-link" href="cart.php?add=<?= (int)$product['id'] ?>">Add to Cart</a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No products found in this category.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
</body>
</html>