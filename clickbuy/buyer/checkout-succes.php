<?php
session_start();
require_once '../includes/db.php';

//Add
if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId <= 0) {
    header('Location: cart.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT o.*, u.first_name AS seller_first_name, u.last_name AS seller_last_name
    FROM orders o
    INNER JOIN users u ON o.seller_id = u.id
    WHERE o.id = ? AND o.buyer_id = ?
");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: cart.php');
    exit;
}

$itemStmt = $pdo->prepare("
    SELECT oi.product_name, oi.qty, oi.unit_price, oi.line_total
    FROM order_items oi
    WHERE oi.order_id = ?
");
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success | Click&Buy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header>
    <div class="brand">
        <a href="index.php"><img src="assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo"></a>
    </div>
</header>

<main class="page-shell">
    <section class="card">
        <h2>Order placed successfully</h2>
        <p>Your order number is <strong><?= htmlspecialchars($order['order_number']) ?></strong>.</p>
        <p>Seller: <?= htmlspecialchars($order['seller_first_name'] . ' ' . $order['seller_last_name']) ?></p>
        <p>Status: <?= htmlspecialchars($order['order_status']) ?></p>
        <p>Payment method: <?= htmlspecialchars($order['payment_method'] ?? '') ?></p>
        <p>Delivery method: <?= htmlspecialchars($order['delivery_method'] ?? '') ?></p>
    </section>

    <section class="card">
        <h3>Items</h3>
        <ul>
            <?php foreach ($items as $item): ?>
                <li>
                    <?= htmlspecialchars($item['product_name']) ?>
                    x <?= (int)$item['qty'] ?>
                    — R<?= number_format((float)$item['line_total'], 2) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="card">
        <p>Subtotal: R<?= number_format((float)$order['subtotal'], 2) ?></p>
        <p>Delivery: R<?= number_format((float)$order['delivery_fee'], 2) ?></p>
        <p>Total: R<?= number_format((float)$order['total_amount'], 2) ?></p>
        <a class="checkout-link" href="orders.php">View Order History</a>
        <a class="checkout-link" href="cart.php">Back to Cart</a>
    </section>
</main>
</body>
</html>