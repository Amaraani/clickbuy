<?php
session_start();
require_once __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    http_response_code(400);
    exit('Invalid order.');
}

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

$orderStmt = $pdo->prepare("
    SELECT
        o.id,
        o.order_number,
        o.buyer_id,
        o.seller_id,
        o.total_amount,
        o.order_status,
        o.payment_status,
        o.payment_reference,
        o.delivery_pin,
        o.created_at,
        o.updated_at,
        o.delivery_method,
        o.payment_method,
        o.order_note,
        o.delivery_fee,
        o.subtotal,
        o.payment_proof_path,
        o.buyer_confirmed_at,
        o.seller_confirmed_at,
        o.paid_at,
        o.delivered_at,
        s.first_name AS seller_first_name,
        s.surname AS seller_surname
    FROM orders o
    LEFT JOIN sellers s ON s.id = o.seller_id
    WHERE o.id = ? AND o.buyer_id = ?
    LIMIT 1
");
$orderStmt->execute([$orderId, $userId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

$itemsStmt = $pdo->prepare("
    SELECT
        product_id,
        product_name,
        qty,
        unit_price,
        line_total
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

function orderStatusLabel(string $status): string {
    return match ($status) {
        'pending' => 'Awaiting EFT Proof',
        'paid' => 'Seller Confirmed',
        'processing' => 'Processing',
        'ready_to_deliver' => 'Ready to Deliver',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'disputed' => 'Disputed',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function paymentMethodLabel(string $method): string {
    return match ($method) {
        'eft' => 'EFT',
        'cash-on-delivery' => 'Cash on Delivery',
        default => ucfirst(str_replace('-', ' ', $method)),
    };
}

function deliveryMethodLabel(string $method): string {
    return match ($method) {
        'drop-off' => 'Drop-off',
        'pickup' => 'Pickup',
        'meet-public' => 'Meet in Public',
        default => ucfirst(str_replace('-', ' ', $method)),
    };
}

function paymentStatusLabel(string $status): string {
    return match ($status) {
        'unpaid' => 'Unpaid',
        'pending_review' => 'Pending Review',
        'confirmed' => 'Confirmed',
        'rejected' => 'Rejected',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Order Details | Click&Buy</title>
</head>
<body class="dashboard-page">

<header>
    <div class="brand">
        <a href="../index.php">
            <img src="../../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
        <h1>Click&Buy</h1>
    </div>

    <form action="#" method="get" role="search">
        <label for="search">Search</label>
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
        <a href="buyer-orders.php">Orders</a> /
        <a href="order-details.php?id=<?= (int)$order['id'] ?>">Order Details</a>
    </div>
</nav>

<main class="container">
    <section class="card">
        <h2>Order #<?= htmlspecialchars($order['order_number']) ?></h2>
        <p>Status: <?= htmlspecialchars(orderStatusLabel($order['order_status'])) ?></p>
        <p>Placed on: <?= htmlspecialchars(date('d F Y', strtotime($order['created_at']))) ?></p>
    </section>

    <section class="card">
        <h3>Customer Information</h3>
        <p>Name: <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></p>
        <p>Email: <?= htmlspecialchars($user['email']) ?></p>
    </section>

    <section class="card">
        <h3>Shipping / Fulfilment</h3>
        <p>Delivery Method: <?= htmlspecialchars(deliveryMethodLabel($order['delivery_method'])) ?></p>
        <p>Payment Method: <?= htmlspecialchars(paymentMethodLabel($order['payment_method'])) ?></p>
        <p>Payment Status: <?= htmlspecialchars(paymentStatusLabel($order['payment_status'] ?? 'unpaid')) ?></p>
        <p>Payment Reference: <?= htmlspecialchars($order['payment_reference'] ?: 'Not provided') ?></p>
        <p>Delivery PIN: <?= htmlspecialchars($order['delivery_pin'] ?: 'Not generated yet') ?></p>
        <p>Seller Confirmed At: <?= htmlspecialchars($order['seller_confirmed_at'] ?: 'Not confirmed yet') ?></p>
        <p>Delivered At: <?= htmlspecialchars($order['delivered_at'] ?: 'Not delivered yet') ?></p>
    </section>

    <section class="card">
        <h3>Items in This Order</h3>
        <?php if ($items): ?>
            <?php foreach ($items as $item): ?>
                <article class="order-item">
                    <p>Product: <?= htmlspecialchars($item['product_name']) ?></p>
                    <p>Seller: <?= htmlspecialchars(trim(($order['seller_first_name'] ?? '') . ' ' . ($order['seller_surname'] ?? ''))) ?: 'N/A' ?></p>
                    <p>Quantity: <?= (int)$item['qty'] ?></p>
                    <p>Price: R<?= number_format((float)$item['line_total'], 2) ?></p>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No line items were found for this order.</p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h3>Order Summary</h3>
        <p>Subtotal: R<?= number_format((float)$order['subtotal'], 2) ?></p>
        <p>Delivery Fee: R<?= number_format((float)$order['delivery_fee'], 2) ?></p>
        <p>Total: R<?= number_format((float)$order['total_amount'], 2) ?></p>
    </section>

    <section class="card">
        <h3>Actions</h3>
        <ul>
            <li><a href="upload-proof.php?order_id=<?= (int)$order['id'] ?>">Upload Payment Proof</a></li>
            <li><a href="../seller/seller-messages.php?order_id=<?= (int)$order['id'] ?>">Message Seller</a></li>
            <li><a href="rate-product.php?order_id=<?= (int)$order['id'] ?>">Rate Product</a></li>
            <li><a href="buyer-orders.php">Back to Orders</a></li>
            <li><a href="buyer-dashboard.php">Back to Dashboard</a></li>
        </ul>
    </section>

    <section class="card">
        <h3>Order Notes</h3>
        <p><?= htmlspecialchars($order['order_note'] ?: 'No notes for this order.') ?></p>
    </section>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>