<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$sellerId = isset($_GET['seller_id']) ? (int)$_GET['seller_id'] : 0;

if ($sellerId <= 0) {
    header('Location: cart.php');
    exit;
}

$itemStmt = $pdo->prepare("
    SELECT
        ci.id AS cart_item_id,
        ci.quantity,
        p.id AS product_id,
        p.name AS product_name,
        p.price AS unit_price,
        p.seller_id,
        u.first_name AS seller_first_name,
        u.last_name AS seller_last_name,
        (ci.quantity * p.price) AS line_total
    FROM cart_items ci
    INNER JOIN products p ON ci.product_id = p.id
    INNER JOIN users u ON p.seller_id = u.id
    WHERE ci.user_id = ? AND p.seller_id = ?
    ORDER BY p.name
");
$itemStmt->execute([$userId, $sellerId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$items) {
    header('Location: cart.php');
    exit;
}

$sellerName = $items[0]['seller_first_name'] . ' ' . $items[0]['seller_last_name'];

$subtotal = 0.00;
foreach ($items as $item) {
    $subtotal += (float)$item['line_total'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $deliveryMethod = trim($_POST['delivery_method'] ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? '');
    $orderNote = trim($_POST['order_note'] ?? '');

    if ($fullName && $email && $phone && $address && $city && $deliveryMethod && $paymentMethod) {
        $pdo->beginTransaction();

        try {
            $orderNumber = 'ORD-' . date('YmdHis') . '-' . random_int(1000, 9999);
            $deliveryFee = 20.00;
            $totalAmount = $subtotal + $deliveryFee;

            $orderStmt = $pdo->prepare("
                INSERT INTO orders (
                    order_number,
                    buyer_id,
                    seller_id,
                    total_amount,
                    order_status
                ) VALUES (?, ?, ?, ?, 'pending')
            ");
            $orderStmt->execute([$orderNumber, $userId, $sellerId, $totalAmount]);

            $orderId = (int)$pdo->lastInsertId();

            $itemInsert = $pdo->prepare("
                INSERT INTO order_items (
                    order_id,
                    product_id,
                    qty,
                    unit_price
                ) VALUES (?, ?, ?, ?)
            ");

            foreach ($items as $item) {
                $itemInsert->execute([
                    $orderId,
                    (int)$item['product_id'],
                    (int)$item['quantity'],
                    (float)$item['unit_price']
                ]);
            }

            $deleteCart = $pdo->prepare("
                DELETE ci
                FROM cart_items ci
                INNER JOIN products p ON ci.product_id = p.id
                WHERE ci.user_id = ? AND p.seller_id = ?
            ");
            $deleteCart->execute([$userId, $sellerId]);

            $pdo->commit();

            header('Location: checkout-success.php?order_id=' . $orderId);
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Could not place the order. Please try again.';
        }
    } else {
        $error = 'Please complete all required fields.';
    }
}

$deliveryFee = 20.00;
$totalAmount = $subtotal + $deliveryFee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/style.css">
    <title>Checkout | Click&Buy</title>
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

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="index.php">Home</a> /
        <a href="cart.php">Shopping Cart</a> /
        <a href="checkout.php?seller_id=<?= (int)$sellerId ?>">Checkout</a>
    </div>
</nav>

<main class="checkout-layout container">
    <section class="checkout-content">
        <article class="card">
            <h2 class="section-title">Checkout</h2>
            <p>Please review your order and complete the form below.</p>
            <p>Click&Buy oversees the delivery process, while the seller handles fulfillment.</p>
            <?php if (!empty($error)): ?>
                <p class="error-message"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
        </article>

        <article class="card">
            <h3 class="section-title">Seller: <?= htmlspecialchars($sellerName) ?></h3>
            <dl>
                <?php foreach ($items as $item): ?>
                    <dt>Item</dt>
                    <dd><?= htmlspecialchars($item['product_name']) ?></dd>

                    <dt>Quantity</dt>
                    <dd><?= (int)$item['quantity'] ?></dd>

                    <dt>Unit Price</dt>
                    <dd>R<?= number_format((float)$item['unit_price'], 2) ?></dd>

                    <dt>Item Total</dt>
                    <dd>R<?= number_format((float)$item['line_total'], 2) ?></dd>
                <?php endforeach; ?>
            </dl>
        </article>

        <form action="checkout.php?seller_id=<?= (int)$sellerId ?>" method="post" class="checkout-form">
            <fieldset>
                <legend>Customer Details</legend>

                <label for="full-name">Full Name</label>
                <input type="text" id="full-name" name="full_name" required>

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>

                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" required>
            </fieldset>

            <fieldset>
                <legend>Delivery Details</legend>

                <label for="address">Delivery Address</label>
                <textarea id="address" name="address" rows="4" required></textarea>

                <label for="city">City / Town</label>
                <input type="text" id="city" name="city" required>

                <label for="delivery-method">Delivery Method</label>
                <select id="delivery-method" name="delivery_method" required>
                    <option value="">Select delivery method</option>
                    <option value="drop-off">Door drop-off</option>
                    <option value="pickup">Door pickup</option>
                    <option value="meet-public">Meet in public space</option>
                </select>
            </fieldset>

            <fieldset>
                <legend>Payment Method</legend>

                <label for="payment-method">Choose Payment Method</label>
                <select id="payment-method" name="payment_method" required>
                    <option value="">Select payment method</option>
                    <option value="eft">EFT</option>
                    <option value="cash-on-delivery">Cash on Delivery</option>
                </select>

                <label for="order-note">Order Note</label>
                <textarea id="order-note" name="order_note" rows="4" placeholder="Add any special instructions..."></textarea>
            </fieldset>

            <fieldset>
                <legend>Confirm Purchase</legend>

                <label class="auth-consent">
                    <input type="checkbox" name="terms" required>
                    I confirm that the details above are correct.
                </label>

                <button type="submit">Place Order</button>
            </fieldset>
        </form>
    </section>

    <aside class="checkout-summary" aria-label="Order summary">
        <article>
            <h3>Order Summary</h3>

            <dl>
                <dt>Seller</dt>
                <dd><?= htmlspecialchars($sellerName) ?></dd>

                <dt>Subtotal</dt>
                <dd>R<?= number_format($subtotal, 2) ?></dd>

                <dt>Delivery</dt>
                <dd>R<?= number_format($deliveryFee, 2) ?></dd>

                <dt>Total</dt>
                <dd>R<?= number_format($totalAmount, 2) ?></dd>
            </dl>
        </article>
    </aside>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>