<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';

$allowedFilters = [
    '' => null,
    'awaiting_eft_proof' => "p.payment_method = 'eft' AND p.payment_status = 'pending'",
    'seller_confirmed' => "o.order_status = 'paid' OR o.order_status = 'processing'",
    'ready_to_deliver' => "o.order_status = 'ready_to_deliver'",
    'disputed' => "o.order_status = 'disputed'",
];

$where = [];
$params = [];

if ($filter !== '' && isset($allowedFilters[$filter]) && $allowedFilters[$filter] !== null) {
    $where[] = $allowedFilters[$filter];
}

if ($search !== '') {
    $where[] = "(o.order_number LIKE ? OR ub.first_name LIKE ? OR ub.last_name LIKE ? OR sb.first_name LIKE ? OR sb.last_name LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 5; $i++) {
        $params[] = $like;
    }
}

$sql = "
    SELECT
        o.id,
        o.order_number,
        o.total_amount,
        o.order_status,
        o.created_at,
        o.updated_at,
        ub.first_name AS buyer_first_name,
        ub.last_name AS buyer_last_name,
        sb.first_name AS seller_first_name,
        sb.last_name AS seller_last_name,
        p.payment_method,
        p.payment_status,
        p.paid_at
    FROM orders o
    LEFT JOIN users ub ON ub.id = o.buyer_id
    LEFT JOIN users sb ON sb.id = o.seller_id
    LEFT JOIN payments p ON p.order_id = o.id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN o.order_status = 'pending' AND (p.payment_method = 'eft' AND p.payment_status = 'pending') THEN 1 ELSE 0 END) AS pending_proof,
        SUM(CASE WHEN o.order_status IN ('paid','processing') THEN 1 ELSE 0 END) AS confirmed,
        SUM(CASE WHEN o.order_status = 'disputed' THEN 1 ELSE 0 END) AS disputes
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
    <title>Orders | Click&Buy Admin</title>
</head>
<body class="admin-page admin-dashboard">

<header class="admin-header">
    <div class="brand">
        <a href="admin-dashboard.php">
            <img src="/clickbuy/assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
        <h1>Admin</h1>
    </div>
    <div class="rbac-badge">Role: Super Admin</div>
    <form action="admin-orders.php" method="get" role="search">
        <input type="search" id="admin-search" name="admin_search" value="<?= htmlspecialchars($search) ?>" placeholder="Search orders, users, products...">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Admin quick actions">
        <ul>
            <li><a href="roles.php">Role Management</a></li>
            <li><a href="admin-settings.php">Settings</a></li>
            <li><a href="admin-login.php">Log Out</a></li>
        </ul>
    </nav>
</header>

<main class="admin-layout">
    <aside class="admin-sidebar" aria-label="Admin sidebar">
        <nav>
            <ul>
                <li>
                    <details open>
                        <summary>Dashboard</summary>
                        <ul>
                            <li><a href="admin-dashboard.php">Overview</a></li>
                        </ul>
                    </details>
                </li>
                <li>
                    <details open>
                        <summary>Orders</summary>
                        <ul>
                            <li><a href="admin-orders.php">All Orders</a></li>
                        </ul>
                    </details>
                </li>
                <li>
                    <details open>
                        <summary>Users</summary>
                        <ul>
                            <li><a href="admin-users.php">All Users</a></li>
                            <li><a href="admin-sellers.php">Sellers</a></li>
                            <li><a href="admin-seller-verification.php">Seller Verification</a></li>
                        </ul>
                    </details>
                </li>
                <li>
                    <details open>
                        <summary>Store</summary>
                        <ul>
                            <li><a href="admin-products.php">Products</a></li>
                            <li><a href="admin-categories.php">Categories</a></li>
                        </ul>
                    </details>
                </li>
                <li>
                    <details open>
                        <summary>Operations</summary>
                        <ul>
                            <li><a href="admin-disputes.php">Disputes</a></li>
                            <li><a href="admin-reports.php">Reports</a></li>
                            <li><a href="admin-payments.php">Payments</a></li>
                        </ul>
                    </details>
                </li>
                <li>
                    <details open>
                        <summary>System</summary>
                        <ul>
                            <li><a href="roles.php">Role Management</a></li>
                            <li><a href="admin-settings.php">Settings</a></li>
                            <li><a href="logout.php">Log Out</a></li>
                        </ul>
                    </details>
                </li>
            </ul>
        </nav>
    </aside>

    <section class="admin-content">
        <article>
            <h2>Orders</h2>
            <p>Monitor order status, payment proof, and seller confirmation.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Order Filters</h3>
                <ul>
                    <li><a href="admin-orders.php">All Orders</a></li>
                    <li><a href="admin-orders.php?filter=awaiting_eft_proof">Awaiting EFT Proof</a></li>
                    <li><a href="admin-orders.php?filter=seller_confirmed">Seller Confirmed</a></li>
                    <li><a href="admin-orders.php?filter=ready_to_deliver">Ready to Deliver</a></li>
                    <li><a href="admin-orders.php?filter=disputed">Disputed</a></li>
                </ul>
            </article>

            <article class="admin-metrics">
                <h3>Order Overview</h3>
                <dl>
                    <dt>Total Orders</dt><dd><?= htmlspecialchars((string)($stats['total_orders'] ?? 0)) ?></dd>
                    <dt>Pending Proof</dt><dd><?= htmlspecialchars((string)($stats['pending_proof'] ?? 0)) ?></dd>
                    <dt>Confirmed</dt><dd><?= htmlspecialchars((string)($stats['confirmed'] ?? 0)) ?></dd>
                    <dt>Disputes</dt><dd><?= htmlspecialchars((string)($stats['disputes'] ?? 0)) ?></dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Order Management</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Order ID</th>
                        <th scope="col">Seller</th>
                        <th scope="col">Buyer</th>
                        <th scope="col">Payment Method</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders): ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['order_number']) ?></td>
                                <td>
                                    <?= htmlspecialchars(trim(($order['seller_first_name'] ?? '') . ' ' . ($order['seller_last_name'] ?? '')) ?: 'Unknown') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars(trim(($order['buyer_first_name'] ?? '') . ' ' . ($order['buyer_last_name'] ?? '')) ?: 'Unknown') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($order['payment_method'] === 'eft' ? 'EFT' : ($order['payment_method'] === 'cash' ? 'Cash on Delivery' : '-')) ?>
                                </td>
                                <td>R<?= htmlspecialchars(number_format((float)$order['total_amount'], 2)) ?></td>
                                <td>
                                    <?php
                                    if ($order['payment_method'] === 'eft' && $order['payment_status'] === 'pending') {
                                        echo 'Awaiting EFT Proof';
                                    } elseif (in_array($order['order_status'], ['paid', 'processing'], true)) {
                                        echo 'Seller Confirmed';
                                    } elseif ($order['order_status'] === 'ready_to_deliver') {
                                        echo 'Ready to Deliver';
                                    } elseif ($order['order_status'] === 'disputed') {
                                        echo 'Disputed';
                                    } else {
                                        echo htmlspecialchars($order['order_status']);
                                    }
                                    ?>
                                </td>
                                <td><a href="order-details.php?id=<?= (int)$order['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No orders found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Actions</h3>
                <ul>
                    <li><a href="admin-payments.php?filter=pending">Approve payment proof</a></li>
                    <li><a href="admin-orders.php?filter=ready_to_deliver">Mark as ready for pickup</a></li>
                    <li><a href="admin-orders.php?filter=disputed">Close order</a></li>
                    <li><a href="admin-disputes.php">Open dispute review</a></li>
                </ul>
            </article>

            <article>
                <h3>Status Notes</h3>
                <dl>
                    <dt>Awaiting EFT Proof</dt>
                    <dd>The buyer still needs to upload payment proof.</dd>
                    <dt>Seller Confirmed</dt>
                    <dd>The seller has accepted the payment.</dd>
                    <dt>Ready to Deliver</dt>
                    <dd>The order can be prepared for pickup or delivery.</dd>
                </dl>
            </article>
        </section>
    </section>
</main>

<footer>
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>

</body>
</html>