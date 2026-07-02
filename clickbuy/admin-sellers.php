<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['pending', 'approved', 'rejected', 'active', 'suspended'];

$where = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $where[] = "s.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = "(CONCAT_WS(' ', s.first_name, s.surname) LIKE ? OR s.email LIKE ? OR s.phone LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "
    SELECT
        s.id,
        s.user_id,
        s.first_name,
        s.surname,
        s.email,
        s.phone,
        s.status,
        s.created_at,
        s.updated_at,
        COALESCE(pc.product_count, 0) AS product_count,
        COALESCE(oc.order_count, 0) AS order_count
    FROM sellers s
    LEFT JOIN (
        SELECT seller_id, COUNT(*) AS product_count
        FROM products
        GROUP BY seller_id
    ) pc ON pc.seller_id = s.id
    LEFT JOIN (
        SELECT seller_id, COUNT(*) AS order_count
        FROM orders
        GROUP BY seller_id
    ) oc ON oc.seller_id = s.id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_sellers,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_sellers,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_sellers,
        SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended_sellers
    FROM sellers
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sellers | Click&Buy Admin</title>
    <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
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
    <form action="admin-sellers.php" method="get" role="search">
        <input type="search" id="admin-search" name="admin_search" value="<?= htmlspecialchars($search) ?>" placeholder="Search sellers...">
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
        <article class="admin-intro">
            <h2>Sellers</h2>
            <p>Manage seller accounts, verification status, and performance.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Seller Filters</h3>
                <ul>
                    <li><a href="admin-sellers.php">All Sellers</a></li>
                    <li><a href="admin-sellers.php?status=active">Active Sellers</a></li>
                    <li><a href="admin-sellers.php?status=pending">Pending</a></li>
                    <li><a href="admin-sellers.php?status=suspended">Suspended</a></li>
                    <li><a href="admin-sellers.php?status=approved">Approved</a></li>
                    <li><a href="admin-sellers.php?status=rejected">Rejected</a></li>
                </ul>
            </article>

            <article>
                <h3>Seller Overview</h3>
                <dl>
                    <dt>Total Sellers</dt><dd><?= htmlspecialchars((string)($stats['total_sellers'] ?? 0)) ?></dd>
                    <dt>Active</dt><dd><?= htmlspecialchars((string)($stats['active_sellers'] ?? 0)) ?></dd>
                    <dt>Pending</dt><dd><?= htmlspecialchars((string)($stats['pending_sellers'] ?? 0)) ?></dd>
                    <dt>Suspended</dt><dd><?= htmlspecialchars((string)($stats['suspended_sellers'] ?? 0)) ?></dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Seller Management</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Products</th>
                        <th scope="col">Orders</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sellers): ?>
                        <?php foreach ($sellers as $seller): ?>
                            <tr>
                                <td><?= htmlspecialchars(trim($seller['first_name'] . ' ' . $seller['surname'])) ?></td>
                                <td><?= htmlspecialchars($seller['email']) ?></td>
                                <td><?= htmlspecialchars($seller['phone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars((string)$seller['product_count']) ?></td>
                                <td><?= htmlspecialchars((string)$seller['order_count']) ?></td>
                                <td><?= htmlspecialchars(ucfirst($seller['status'])) ?></td>
                                <td><a href="seller-details.php?id=<?= (int)$seller['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No sellers found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Quick Actions</h3>
                <ul>
                    <li><a href="admin-seller-approve.php">Approve seller</a></li>
                    <li><a href="admin-seller-suspend.php">Suspend seller</a></li>
                    <li><a href="admin-products.php">View seller products</a></li>
                    <li><a href="admin-orders.php">View seller orders</a></li>
                </ul>
            </article>
        </section>
    </section>
</main>

<footer>
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>