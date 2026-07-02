<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Find seller row for this user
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

$sellerSince = !empty($seller['created_at'])
    ? date('Y', strtotime($seller['created_at']))
    : date('Y');

// Filter for orders
$statusFilter = $_GET['status'] ?? 'all';
$validStatuses = ['pending', 'paid', 'processing', 'ready_to_deliver', 'delivered', 'cancelled', 'disputed'];

$params = [$seller['id']];
$whereStatus = '';

if ($statusFilter !== 'all' && in_array($statusFilter, $validStatuses, true)) {
    $whereStatus = " AND o.order_status = ? ";
    $params[] = $statusFilter;
}

// Orders for this seller
$sql = "
    SELECT
        o.id,
        o.order_number,
        o.total_amount,
        o.order_status,
        o.payment_status,
        o.payment_method,
        o.payment_proof_path,
        o.delivery_pin,
        o.created_at,
        u.first_name AS buyer_first_name,
        u.last_name AS buyer_last_name,
        (
            SELECT oi.product_name
            FROM order_items oi
            WHERE oi.order_id = o.id
            ORDER BY oi.id ASC
            LIMIT 1
        ) AS first_product_name
    FROM orders o
    JOIN users u ON u.id = o.buyer_id
    WHERE o.seller_id = ?
    $whereStatus
    ORDER BY o.created_at DESC
";

$orderStmt = $pdo->prepare($sql);
$orderStmt->execute($params);
$orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC);

// Products listed by this seller
$productsStmt = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        p.price,
        p.stock,
        p.status,
        p.created_at,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.seller_id = ?
    ORDER BY p.created_at DESC
");
$productsStmt->execute([$seller['id']]);
$products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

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

function paymentStatusLabel(string $status): string {
    return match ($status) {
        'unpaid' => 'Unpaid',
        'pending_review' => 'Pending Review',
        'confirmed' => 'Confirmed',
        'rejected' => 'Rejected',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

// Handle seller actions on orders
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['order_id'])) {
    $orderId = (int)$_POST['order_id'];
    $action = $_POST['action'];

    $checkStmt = $pdo->prepare("
        SELECT id, order_status, payment_method, payment_status, payment_proof_path
        FROM orders
        WHERE id = ? AND seller_id = ?
        LIMIT 1
    ");
    $checkStmt->execute([$orderId, $seller['id']]);
    $targetOrder = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$targetOrder) {
        header('Location: seller-sales.php');
        exit;
    }

    if ($action === 'confirm-payment' && $targetOrder['payment_status'] === 'pending_review') {
        $deliveryPin = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            UPDATE orders
            SET
                payment_status = 'confirmed',
                seller_confirmed_at = NOW(),
                payment_verified_at = NOW(),
                payment_verified_by = ?,
                order_status = 'ready_to_deliver',
                delivery_pin = ?,
                updated_at = NOW()
            WHERE id = ? AND seller_id = ? AND payment_status = 'pending_review'
        ");
        // Store who verified payment as the *user* id
        $stmt->execute([$seller['user_id'], $deliveryPin, $orderId, $seller['id']]);
    }

    if ($action === 'mark-delivered' && $targetOrder['order_status'] === 'ready_to_deliver') {
        $stmt = $pdo->prepare("
            UPDATE orders
            SET
                order_status = 'delivered',
                delivered_at = NOW(),
                updated_at = NOW()
            WHERE id = ? AND seller_id = ? AND order_status = 'ready_to_deliver'
        ");
        $stmt->execute([$orderId, $seller['id']]);
    }

    header('Location: seller-sales.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/style.css">
    <title>My Sales | Click&Buy</title>
</head>
<body class="dashboard-page">

<header class="container">
    <div class="brand">
        <a href="../Buyer/index.php">
            <img src="../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="../Buyer/index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="seller-dashboard.php">My Account</a></li>
            <li><a href="../Buyer/Account/wishlist.php">Wishlist</a></li>
            <li><a href="../Buyer/cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="../Buyer/index.php">Home</a> /
        <a href="seller-dashboard.php">My Account</a> /
        <a href="seller-sales.php">My Sales</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <nav class="account-nav">
            <div class="dashboard-user card">
                <img class="profile-avatar" src="../assets/images/profile-placeholder.jpg" alt="Seller profile picture">
                <h2><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['surname']) ?></h2>
                <p><?= htmlspecialchars($seller['email']) ?></p>
                <p class="highlight">Seller since <?= htmlspecialchars($sellerSince) ?></p>
            </div>

            <details open>
                <summary>Dashboard</summary>
                <ul>
                    <li><a href="seller-dashboard.php">Seller Dashboard</a></li>
                    <li><a href="../Buyer/Account/buyer-dashboard.php">Buyer Dashboard</a></li>
                </ul>
            </details>

            <details open>
                <summary>Seller Overview</summary>
                <ul>
                    <li><a href="sell-product.php">Sell a Product</a></li>
                    <li><a href="seller-sales.php">My Sales</a></li>
                    <li><a href="seller-messages.php">Messages</a></li>
                </ul>
            </details>

            <details>
                <summary>Account Settings</summary>
                <ul>
                    <li><a href="seller-settings.php">Profile</a></li>
                    <li><a href="../Buyer/Account/help-centre.php">Help Centre</a></li>
                    <li><a href="../Buyer/Account/signout.php">Log Out</a></li>
                </ul>
            </details>
        </nav>
    </aside>

    <section class="dashboard-content">
        <article class="card">
            <h2>My Sales</h2>
            <p>View your orders, confirm payment, and manage delivery progress.</p>
        </article>

        <article class="card">
            <h3>Recent Orders</h3>
            <div class="table-wrap">
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Buyer</th>
                            <th>Item</th>
                            <th>Amount</th>
                            <th>Order Status</th>
                            <th>Payment Status</th>
                            <th>Placed</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders): ?>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $buyerName = trim($order['buyer_first_name'] . ' ' . $order['buyer_last_name']);
                                $itemName = $order['first_product_name'] ?: 'Order Item';
                                $created = date('d M Y H:i', strtotime($order['created_at']));
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($order['order_number']) ?></td>
                                    <td><?= htmlspecialchars($buyerName) ?></td>
                                    <td><?= htmlspecialchars($itemName) ?></td>
                                    <td>R <?= number_format((float)$order['total_amount'], 2) ?></td>
                                    <td><?= htmlspecialchars(orderStatusLabel($order['order_status'])) ?></td>
                                    <td><?= htmlspecialchars(paymentStatusLabel($order['payment_status'])) ?></td>
                                    <td><?= htmlspecialchars($created) ?></td>
                                    <td>
                                        <a href="seller-order-details.php?id=<?= (int)$order['id'] ?>">View Order</a>
                                        <br>
                                        <a href="seller-messages.php?order_id=<?= (int)$order['id'] ?>">Message Buyer</a>
                                        <br>
                                        <?php if ($order['order_status'] === 'pending' && !empty($order['payment_proof_path'])): ?>
                                            <form method="post" data-confirm="Confirm that you have received the payment?">
                                                <input type="hidden" name="action" value="confirm-payment">
                                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                                <button type="submit">Payment Received</button>
                                            </form>
                                        <?php elseif ($order['order_status'] === 'ready_to_deliver'): ?>
                                            <form method="post" data-confirm="Mark this order as delivered?">
                                                <input type="hidden" name="action" value="mark-delivered">
                                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                                <button type="submit">Mark Delivered</button>
                                            </form>
                                        <?php else: ?>
                                            <span>—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">No sales found yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card">
            <h3>Sales Filters</h3>
            <form action="seller-sales.php" method="get" class="filter-form">
                <label for="status-filter">Filter by Status:</label>
                <select id="status-filter" name="status">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Orders</option>
                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                    <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="ready_to_deliver" <?= $statusFilter === 'ready_to_deliver' ? 'selected' : '' ?>>Ready to Deliver</option>
                    <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    <option value="disputed" <?= $statusFilter === 'disputed' ? 'selected' : '' ?>>Disputed</option>
                </select>
                <button type="submit">Filter</button>
            </form>
        </article>

        <article class="card">
            <h3>Posted Products</h3>
            <div class="product-listings">
                <?php if ($products): ?>
                    <?php foreach ($products as $product): ?>
                        <section class="product-card">
                            <img src="../assets/images/preview.jpg" alt="<?= htmlspecialchars($product['name']) ?>">
                            <h4><?= htmlspecialchars($product['name']) ?></h4>
                            <p>Category: <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></p>
                            <p>Price: R<?= number_format((float)$product['price'], 2) ?></p>
                            <p>Status: <?= htmlspecialchars(ucfirst($product['status'])) ?></p>
                            <p>Stock: <?= (int)$product['stock'] ?></p>
                        </section>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No products posted yet.</p>
                <?php endif; ?>
            </div>
        </article>
    </section>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>