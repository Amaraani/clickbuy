<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$sellerStmt = $pdo->prepare("
    SELECT id, user_id, first_name, surname, email, status, created_at
    FROM sellers
    WHERE user_id = ?
      AND status IN ('approved', 'active')
    LIMIT 1
");
$sellerStmt->execute([$userId]);
$seller = $sellerStmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    http_response_code(403);
    exit('No seller account found.');
}

$sellerId = (int)$seller['id'];

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    http_response_code(400);
    exit('Invalid order.');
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
        o.payment_verified_at,
        o.payment_verified_by,
        o.paid_at,
        o.delivered_at,
        u.first_name AS buyer_first_name,
        u.last_name AS buyer_last_name,
        u.email AS buyer_email
    FROM orders o
    LEFT JOIN users u ON u.id = o.buyer_id
    WHERE o.id = ? AND o.seller_id = ?
    LIMIT 1
");
$orderStmt->execute([$orderId, $sellerId]);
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

function generateDeliveryPin(): string {
    return str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'confirm_payment' && $order['payment_status'] === 'pending_review') {
        $newPin = generateDeliveryPin();

        $updateStmt = $pdo->prepare("
            UPDATE orders
            SET
                payment_status = 'confirmed',
                order_status = 'ready_to_deliver',
                delivery_pin = ?,
                seller_confirmed_at = NOW(),
                payment_verified_at = NOW(),
                payment_verified_by = ?,
                paid_at = COALESCE(paid_at, NOW()),
                updated_at = NOW()
            WHERE id = ? AND seller_id = ? AND payment_status = 'pending_review'
        ");
        $updateStmt->execute([$newPin, $sellerId, $orderId, $sellerId]);

        header('Location: seller-order-details.php?id=' . $orderId);
        exit;
    }

    if ($action === 'mark_delivered' && $order['order_status'] === 'ready_to_deliver') {
        $updateStmt = $pdo->prepare("
            UPDATE orders
            SET
                order_status = 'delivered',
                delivered_at = NOW(),
                updated_at = NOW()
            WHERE id = ? AND seller_id = ? AND order_status = 'ready_to_deliver'
        ");
        $updateStmt->execute([$orderId, $sellerId]);

        header('Location: seller-order-details.php?id=' . $orderId);
        exit;
    }

    $message = 'Unable to perform the requested action for this order.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/style.css">
    <title>Seller Order Details | Click&Buy</title>
</head>
<body class="dashboard-page">

<header class="container">
    <div class="brand">
        <a href="seller-dashboard.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>
    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="seller-dashboard.php">Seller Dashboard</a></li>
            <li><a href="../Buyer/Account/buyer-dashboard.php">Buyer Dashboard</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="seller-dashboard.php">Seller Dashboard</a> /
        <a href="seller-sales.php">My Sales</a> /
        <a href="seller-order-details.php?id=<?= (int)$order['id'] ?>">Order Details</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Order #<?= htmlspecialchars($order['order_number']) ?></h2>
            <p>Status: <?= htmlspecialchars(orderStatusLabel($order['order_status'])) ?></p>
            <p>Payment Status: <?= htmlspecialchars(paymentStatusLabel($order['payment_status'])) ?></p>
            <p>Placed on: <?= htmlspecialchars(date('d F Y', strtotime($order['created_at']))) ?></p>
            <?php if ($message): ?>
                <p class="error-message"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>
        </article>

        <article class="card">
            <h3>Buyer Information</h3>
            <p>Name: <?= htmlspecialchars(trim(($order['buyer_first_name'] ?? '') . ' ' . ($order['buyer_last_name'] ?? ''))) ?></p>
            <p>Email: <?= htmlspecialchars($order['buyer_email'] ?? '') ?></p>
        </article>

        <article class="card">
            <h3>Payment & Delivery</h3>
            <p>Payment Method: <?= htmlspecialchars(paymentMethodLabel($order['payment_method'])) ?></p>
            <p>Payment Reference: <?= htmlspecialchars($order['payment_reference'] ?: 'Not provided') ?></p>
            <p>Delivery Method: <?= htmlspecialchars(deliveryMethodLabel($order['delivery_method'])) ?></p>
            <p>Delivery PIN: <?= htmlspecialchars($order['delivery_pin'] ?: 'Not generated yet') ?></p>
            <p>Seller Confirmed At: <?= htmlspecialchars($order['seller_confirmed_at'] ?: 'Not confirmed yet') ?></p>
            <p>Payment Verified At: <?= htmlspecialchars($order['payment_verified_at'] ?: 'Not verified yet') ?></p>
            <p>Delivered At: <?= htmlspecialchars($order['delivered_at'] ?: 'Not delivered yet') ?></p>

            <?php if (!empty($order['payment_proof_path'])): ?>
                <p>Payment Proof:
                    <a href="../<?= htmlspecialchars($order['payment_proof_path']) ?>" target="_blank">View proof</a>
                </p>
            <?php else: ?>
                <p>No payment proof uploaded yet.</p>
            <?php endif; ?>
        </article>

        <article class="card">
            <h3>Items in This Order</h3>
            <?php if ($items): ?>
                <?php foreach ($items as $item): ?>
                    <div class="order-item">
                        <p>Product: <?= htmlspecialchars($item['product_name']) ?></p>
                        <p>Quantity: <?= (int)$item['qty'] ?></p>
                        <p>Price: R<?= number_format((float)$item['line_total'], 2) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No line items were found for this order.</p>
            <?php endif; ?>
        </article>

        <article class="card">
            <h3>Order Summary</h3>
            <p>Subtotal: R<?= number_format((float)$order['subtotal'], 2) ?></p>
            <p>Delivery Fee: R<?= number_format((float)$order['delivery_fee'], 2) ?></p>
            <p>Total: R<?= number_format((float)$order['total_amount'], 2) ?></p>
        </article>

        <article class="card">
            <h3>Seller Actions</h3>
            <form action="seller-order-details.php?id=<?= (int)$order['id'] ?>" method="post" class="actions-form">
                <?php if ($order['payment_status'] === 'pending_review'): ?>
                    <button type="submit" name="action" value="confirm_payment">Confirm Payment & Generate PIN</button>
                <?php endif; ?>

                <?php if ($order['order_status'] === 'ready_to_deliver'): ?>
                    <button type="submit" name="action" value="mark_delivered">Mark as Delivered</button>
                <?php endif; ?>
            </form>
        </article>

        <article class="card">
            <h3>Order Notes</h3>
            <p><?= htmlspecialchars($order['order_note'] ?: 'No notes for this order.') ?></p>
        </article>
    </section>

    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <div class="dashboard-user card">
            <img class="profile-avatar" src="../assets/images/profile-placeholder.jpg" alt="Seller profile picture">
            <h2><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['surname']) ?></h2>
            <p><?= htmlspecialchars($seller['email']) ?></p>
        </div>

        <nav class="account-nav">
            <details open>
                <summary>Seller Overview</summary>
                <ul>
                    <li><a href="seller-dashboard.php">Seller Dashboard</a></li>
                    <li><a href="seller-sales.php">My Sales</a></li>
                </ul>
            </details>
        </nav>
    </aside>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>