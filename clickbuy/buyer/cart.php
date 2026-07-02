<?php
session_start();
require_once '../includes/db.php';


if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_quantities' && !empty($_POST['quantities']) && is_array($_POST['quantities'])) {
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
        foreach ($_POST['quantities'] as $cartItemId => $qty) {
            $stmt->execute([max(1, (int)$qty), (int)$cartItemId, $userId]);
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove_item' && !empty($_POST['cart_item_id'])) {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
        $stmt->execute([(int)$_POST['cart_item_id'], $userId]);
        header('Location: cart.php');
        exit;
    }

    if ($action === 'empty_cart') {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $stmt->execute([$userId]);
        header('Location: cart.php');
        exit;
    }
}

$sql = "
    SELECT
        ci.id AS cart_item_id,
        ci.quantity,
        p.id AS product_id,
        p.name,
        p.price,
        p.stock,
        c.name AS category_name,
        u.id AS seller_id,
        u.first_name AS seller_first_name,
        u.last_name AS seller_last_name,
        (ci.quantity * p.price) AS item_total
    FROM cart_items ci
    INNER JOIN products p ON ci.product_id = p.id
    INNER JOIN categories c ON p.category_id = c.id
    INNER JOIN users u ON p.seller_id = u.id
    WHERE ci.user_id = ?
    ORDER BY u.first_name, p.name
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$groups = [];
$cartTotal = 0;

foreach ($items as $item) {
    $sellerKey = $item['seller_id'];
    if (!isset($groups[$sellerKey])) {
        $groups[$sellerKey] = [
            'seller_id' => $item['seller_id'],
            'seller_name' => $item['seller_first_name'] . ' ' . $item['seller_last_name'],
            'items' => [],
            'subtotal' => 0
        ];
    }
    $groups[$sellerKey]['items'][] = $item;
    $groups[$sellerKey]['subtotal'] += (float)$item['item_total'];
    $cartTotal += (float)$item['item_total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping cart | Click&Buy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header>
    <div class="brand">
        <a href="index.php"><img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo"></a>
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

<main class="page-shell">
    <section class="cart-page-intro card">
        <h2 class="section-title">Shopping Cart</h2>
    </section>

    <?php if ($groups): ?>
        <form method="post" action="cart.php">
            <input type="hidden" name="action" value="update_quantities">
            <section class="cart-groups">
                <?php foreach ($groups as $group): ?>
                    <article class="card cart-group">
                        <h3 class="seller-title">Seller: <?= htmlspecialchars($group['seller_name']) ?></h3>

                        <?php foreach ($group['items'] as $item): ?>
                            <section class="cart-item">
                                <h4><?= htmlspecialchars($item['name']) ?></h4>
                                <div class="cart-meta">
                                    <p>Category: <?= htmlspecialchars($item['category_name']) ?></p>
                                    <p>Price: R<?= number_format((float)$item['price'], 2) ?></p>

                                    <div class="qty-row">
                                        <label for="qty-<?= (int)$item['cart_item_id'] ?>">Quantity</label>
                                        <input
                                            type="number"
                                            id="qty-<?= (int)$item['cart_item_id'] ?>"
                                            name="quantities[<?= (int)$item['cart_item_id'] ?>]"
                                            value="<?= (int)$item['quantity'] ?>"
                                            min="1"
                                            max="<?= (int)$item['stock'] ?>"
                                        >
                                    </div>

                                    <p>Item total: R<?= number_format((float)$item['item_total'], 2) ?></p>
                                </div>

                                <form method="post" action="cart.php">
                                    <input type="hidden" name="action" value="remove_item">
                                    <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                                    <button type="submit">Remove Item</button>
                                </form>
                            </section>
                        <?php endforeach; ?>

                        <a class="checkout-link" href="checkout.php?seller_id=<?= (int)$group['seller_id'] ?>">Checkout <?= htmlspecialchars($group['seller_name']) ?> Items</a>
                        <p>Seller subtotal: R<?= number_format((float)$group['subtotal'], 2) ?></p>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="card">
                <p>Cart Total: <strong>R<?= number_format($cartTotal, 2) ?></strong></p>
                <button type="submit">Update Quantities</button>
            </section>
        </form>

        <form method="post" action="cart.php">
            <input type="hidden" name="action" value="empty_cart">
            <button type="submit" class="checkout-link">Empty Cart</button>
        </form>
    <?php else: ?>
        <article class="card">
            <h3>Your cart is empty</h3>
            <p>Start browsing products and add items to your cart.</p>
            <a class="btn" href="index.php">Continue Shopping</a>
        </article>
    <?php endif; ?>
</main>
</body>
</html>