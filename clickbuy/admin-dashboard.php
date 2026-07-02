<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$role = $_SESSION['role'] ?? 'Admin';
$roleLabel = ucfirst(str_replace('_', ' ', $role));

$lifeSalesStmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE order_status IN ('paid', 'completed')
");
$lifeSales = $lifeSalesStmt->fetch(PDO::FETCH_ASSOC)['total_sales'] ?? 0;

$ordersTodayStmt = $pdo->query("
    SELECT COUNT(*) AS orders_today
    FROM orders
    WHERE DATE(created_at) = CURDATE()
");
$ordersToday = $ordersTodayStmt->fetch(PDO::FETCH_ASSOC)['orders_today'] ?? 0;

$activeUsersStmt = $pdo->query("
    SELECT COUNT(*) AS active_users
    FROM users
    WHERE status = 'active'
");
$activeUsers = $activeUsersStmt->fetch(PDO::FETCH_ASSOC)['active_users'] ?? 0;

$openDisputes = 0;
try {
    $openDisputesStmt = $pdo->query("
        SELECT COUNT(*) AS open_disputes
        FROM disputes
        WHERE status IN ('open', 'under_review')
    ");
    $openDisputes = $openDisputesStmt->fetch(PDO::FETCH_ASSOC)['open_disputes'] ?? 0;
} catch (Throwable $e) {
    $openDisputes = 0;
}

$recentOrdersStmt = $pdo->prepare("
    SELECT o.order_number, o.total_amount, o.order_status, o.created_at,
           b.first_name AS buyer_name,
           s.first_name AS seller_name
    FROM orders o
    LEFT JOIN users ub ON ub.id = o.buyer_id
    LEFT JOIN sellers b ON b.user_id = ub.id
    LEFT JOIN sellers s ON s.id = o.seller_id
    ORDER BY o.created_at DESC
    LIMIT 5
");
$recentOrdersStmt->execute();
$recentOrders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

$activity = [];
try {
    $newProducts = $pdo->query("SELECT COUNT(*) AS cnt FROM products WHERE DATE(created_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
    $newUsers = $pdo->query("SELECT COUNT(*) AS cnt FROM users WHERE DATE(created_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
    $updatedSellers = $pdo->query("SELECT COUNT(*) AS cnt FROM sellers WHERE DATE(updated_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
    $resolvedDisputes = $pdo->query("SELECT COUNT(*) AS cnt FROM disputes WHERE status = 'resolved' AND DATE(updated_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;

    $activity = [
        "{$newProducts} new products added today.",
        "{$newUsers} new buyers registered.",
        "{$updatedSellers} seller profiles updated.",
        "{$resolvedDisputes} dispute resolved today."
    ];
} catch (Throwable $e) {
    $activity = [
        "Platform activity is currently unavailable.",
        "Check database table availability for products/users/sellers/disputes."
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
    <title>Dashboard | Click&Buy Admin</title>
</head>
<body class="admin-page admin-dashboard">

<header class="admin-header">
    <div class="brand">
        <a href="admin-dashboard.php">
            <img src="/clickbuy/assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
        <h1>Admin</h1>
    </div>
    <div class="rbac-badge">Role: <?= htmlspecialchars($roleLabel) ?></div>
    <form action="admin-search.php" method="get" role="search">
        <input type="search" id="admin-search" name="q" placeholder="Search orders, users, products...">
        <button type="submit">Search</button>
    </form>
    <nav aria-label="Admin quick actions">
        <ul>
            <li><a href="roles.php">Role Management</a></li>
            <li><a href="admin-settings.php">Settings</a></li>
            <li><a href="logout.php">Log Out</a></li>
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
        <article class="admin-intro">
            <h2>Dashboard</h2>
            <p>Overview of sales, users, orders, and platform activity.</p>
        </article>

        <section class="admin-metrics">
            <article><h3>Lifetime Sales</h3><p>R<?= htmlspecialchars(number_format((float)$lifeSales, 2)) ?></p></article>
            <article><h3>Orders Today</h3><p><?= htmlspecialchars((string)$ordersToday) ?></p></article>
            <article><h3>Active Users</h3><p><?= htmlspecialchars((string)$activeUsers) ?></p></article>
            <article><h3>Open Disputes</h3><p><?= htmlspecialchars((string)$openDisputes) ?></p></article>
        </section>

        <section class="admin-stack">
            <article>
                <h3>Recent Orders</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Seller</th>
                            <th>Buyer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentOrders): ?>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><?= htmlspecialchars($order['order_number']) ?></td>
                                    <td><?= htmlspecialchars($order['seller_name'] ?? 'Unknown') ?></td>
                                    <td><?= htmlspecialchars($order['buyer_name'] ?? 'Unknown') ?></td>
                                    <td>R<?= htmlspecialchars(number_format((float)$order['total_amount'], 2)) ?></td>
                                    <td><?= htmlspecialchars($order['order_status']) ?></td>
                                    <td><a href="admin-order-details.php?order=<?= urlencode($order['order_number']) ?>">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">No recent orders.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </article>

            <article>
                <h3>Platform Activity</h3>
                <ul>
                    <?php foreach ($activity as $item): ?>
                        <li><?= htmlspecialchars($item) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>

            <article>
                <h3>RBAC Roles</h3>
                <dl>
                    <dt>Super Admin</dt>
                    <dd>Full create, read, update, delete access.</dd>
                    <dt>Admin</dt>
                    <dd>Manage orders, products, reports, and sellers.</dd>
                    <dt>Moderator</dt>
                    <dd>Review disputes and verify content.</dd>
                    <dt>Support</dt>
                    <dd>Assist users and view account records.</dd>
                </dl>
            </article>

            <article>
                <h3>Quick Reports</h3>
                <ul>
                    <li><a href="admin-reports.php">Sales report</a></li>
                    <li><a href="admin-reports.php">User growth report</a></li>
                    <li><a href="admin-reports.php">Top sellers report</a></li>
                </ul>
            </article>
        </section>
    </section>
</main>

<footer>
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.admin-menu-toggle');
    const sidebar = document.querySelector('.admin-sidebar');
    const body = document.body;

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', function () {
        const isOpen = sidebar.classList.toggle('is-open');
        if (isOpen) {
            body.classList.add('sidebar-open');
        } else {
            body.classList.remove('sidebar-open');
        }
    });

    document.addEventListener('click', function (e) {
        if (!sidebar.classList.contains('is-open')) return;
        if (sidebar.contains(e.target) || toggle.contains(e.target)) return;

        sidebar.classList.remove('is-open');
        body.classList.remove('sidebar-open');
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
            sidebar.classList.remove('is-open');
            body.classList.remove('sidebar-open');
        }
    });
});
</script>
</body>
</html>