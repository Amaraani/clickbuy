<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';

if ($fromDate === '') {
    $fromDate = date('Y-m-01');
}
if ($toDate === '') {
    $toDate = date('Y-m-d');
}

$fromDateTime = $fromDate . ' 00:00:00';
$toDateTime = $toDate . ' 23:59:59';
$prevStart = date('Y-m-d 00:00:00', strtotime($fromDateTime . ' -' . (strtotime($toDateTime) - strtotime($fromDateTime) + 1) . ' seconds'));
$prevEnd = date('Y-m-d 23:59:59', strtotime($fromDateTime . ' -1 second'));

function fetchMetric($pdo, $sql, $params = []) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

$currentSales = fetchMetric($pdo, "
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE created_at BETWEEN ? AND ?
      AND order_status IN ('paid', 'processing', 'ready_to_deliver', 'delivered')
", [$fromDateTime, $toDateTime]);

$previousSales = fetchMetric($pdo, "
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE created_at BETWEEN ? AND ?
      AND order_status IN ('paid', 'processing', 'ready_to_deliver', 'delivered')
", [$prevStart, $prevEnd]);

$currentOrders = fetchMetric($pdo, "
    SELECT COUNT(*)
    FROM orders
    WHERE created_at BETWEEN ? AND ?
", [$fromDateTime, $toDateTime]);

$previousOrders = fetchMetric($pdo, "
    SELECT COUNT(*)
    FROM orders
    WHERE created_at BETWEEN ? AND ?
", [$prevStart, $prevEnd]);

$currentUsers = fetchMetric($pdo, "
    SELECT COUNT(*)
    FROM users
    WHERE created_at BETWEEN ? AND ?
", [$fromDateTime, $toDateTime]);

$previousUsers = fetchMetric($pdo, "
    SELECT COUNT(*)
    FROM users
    WHERE created_at BETWEEN ? AND ?
", [$prevStart, $prevEnd]);

$currentOpenDisputes = fetchMetric($pdo, "
    SELECT COUNT(*)
    FROM disputes
    WHERE created_at BETWEEN ? AND ?
      AND status IN ('open', 'in_review')
", [$fromDateTime, $toDateTime]);

$previousOpenDisputes = fetchMetric($pdo, "
    SELECT COUNT(*)
    FROM disputes
    WHERE created_at BETWEEN ? AND ?
      AND status IN ('open', 'in_review')
", [$prevStart, $prevEnd]);

$topCategoriesStmt = $pdo->prepare("
    SELECT c.name, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    WHERE p.created_at BETWEEN ? AND ?
    GROUP BY c.id, c.name
    ORDER BY product_count DESC, c.name ASC
    LIMIT 5
");
$topCategoriesStmt->execute([$fromDateTime, $toDateTime]);
$topCategories = $topCategoriesStmt->fetchAll(PDO::FETCH_ASSOC);

$topSellersStmt = $pdo->prepare("
    SELECT s.full_name, COUNT(p.id) AS product_count
    FROM sellers s
    LEFT JOIN products p ON p.seller_id = s.id
    WHERE p.created_at BETWEEN ? AND ?
    GROUP BY s.id, s.full_name
    ORDER BY product_count DESC, s.full_name ASC
    LIMIT 5
");
$topSellersStmt->execute([$fromDateTime, $toDateTime]);
$topSellers = $topSellersStmt->fetchAll(PDO::FETCH_ASSOC);

$change = function ($current, $previous) {
    if ((float)$previous == 0.0) {
        return $current > 0 ? '+100%' : '0%';
    }
    $pct = (($current - $previous) / $previous) * 100;
    return ($pct >= 0 ? '+' : '') . number_format($pct, 1) . '%';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Click&Buy</title>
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
    <form action="admin-reports.php" method="get" role="search">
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
        <article class="admin-intro">
            <h2>Reports</h2>
            <p>Track sales, orders, disputes, products, and marketplace activity over time.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Date Range</h3>
                <form action="admin-reports.php" method="get">
                    <label for="from-date">From</label>
                    <input type="date" id="from-date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>">
                    <label for="to-date">To</label>
                    <input type="date" id="to-date" name="to_date" value="<?= htmlspecialchars($toDate) ?>">
                    <button type="submit">Generate Report</button>
                </form>
            </article>

            <article>
                <h3>Report Summary</h3>
                <dl>
                    <dt>Total Sales</dt><dd>R <?= htmlspecialchars(number_format((float)$currentSales, 2)) ?></dd>
                    <dt>Orders</dt><dd><?= htmlspecialchars((string)$currentOrders) ?></dd>
                    <dt>New Users</dt><dd><?= htmlspecialchars((string)$currentUsers) ?></dd>
                    <dt>Open Disputes</dt><dd><?= htmlspecialchars((string)$currentOpenDisputes) ?></dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Sales and Activity</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Report Type</th>
                        <th scope="col">Current Period</th>
                        <th scope="col">Previous Period</th>
                        <th scope="col">Change</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Sales</td>
                        <td>R <?= htmlspecialchars(number_format((float)$currentSales, 2)) ?></td>
                        <td>R <?= htmlspecialchars(number_format((float)$previousSales, 2)) ?></td>
                        <td><?= htmlspecialchars($change((float)$currentSales, (float)$previousSales)) ?></td>
                    </tr>
                    <tr>
                        <td>Orders</td>
                        <td><?= htmlspecialchars((string)$currentOrders) ?></td>
                        <td><?= htmlspecialchars((string)$previousOrders) ?></td>
                        <td><?= htmlspecialchars($change((float)$currentOrders, (float)$previousOrders)) ?></td>
                    </tr>
                    <tr>
                        <td>New Users</td>
                        <td><?= htmlspecialchars((string)$currentUsers) ?></td>
                        <td><?= htmlspecialchars((string)$previousUsers) ?></td>
                        <td><?= htmlspecialchars($change((float)$currentUsers, (float)$previousUsers)) ?></td>
                    </tr>
                    <tr>
                        <td>Open Disputes</td>
                        <td><?= htmlspecialchars((string)$currentOpenDisputes) ?></td>
                        <td><?= htmlspecialchars((string)$previousOpenDisputes) ?></td>
                        <td><?= htmlspecialchars($change((float)$currentOpenDisputes, (float)$previousOpenDisputes)) ?></td>
                    </tr>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Top Categories</h3>
                <ul>
                    <?php if ($topCategories): ?>
                        <?php foreach ($topCategories as $cat): ?>
                            <li><?= htmlspecialchars($cat['name']) ?>: <?= htmlspecialchars((string)$cat['product_count']) ?> products</li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No category data for this period.</li>
                    <?php endif; ?>
                </ul>
            </article>

            <article>
                <h3>Top Sellers</h3>
                <ul>
                    <?php if ($topSellers): ?>
                        <?php foreach ($topSellers as $seller): ?>
                            <li><?= htmlspecialchars($seller['full_name']) ?>: <?= htmlspecialchars((string)$seller['product_count']) ?> products</li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No seller data for this period.</li>
                    <?php endif; ?>
                </ul>
            </article>
        </section>

        <section class="admin-stack">
            <article>
                <h3>Export Options</h3>
                <ul>
                    <li><a href="#">Download CSV</a></li>
                    <li><a href="#">Download PDF</a></li>
                    <li><a href="#">Export by category</a></li>
                    <li><a href="#">Export by seller</a></li>
                </ul>
            </article>

            <article>
                <h3>Insights</h3>
                <p>Food and drinks remain the highest-grossing category, while disputes are currently low and stable.</p>
            </article>
        </section>
    </section>
</main>

<footer>
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>