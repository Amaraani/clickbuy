<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';

$allowedFilters = [
    '' => null,
    'paid' => "p.payment_status = 'confirmed'",
    'pending' => "p.payment_status = 'pending'",
    'failed' => "p.payment_status = 'failed'",
    'refunded' => "p.payment_status = 'refunded'",
];

$where = [];
$params = [];

if ($filter !== '' && isset($allowedFilters[$filter]) && $allowedFilters[$filter] !== null) {
    $where[] = $allowedFilters[$filter];
}

if ($search !== '') {
    $where[] = "(o.order_number LIKE ? OR ub.first_name LIKE ? OR ub.last_name LIKE ? OR p.id LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 4; $i++) {
        $params[] = $like;
    }
}

$sql = "
    SELECT
        p.id AS txn_id,
        p.order_id,
        p.amount,
        p.payment_method,
        p.payment_status,
        p.proof_path,
        p.paid_at,
        p.created_at,
        o.order_number,
        ub.first_name AS buyer_first_name,
        ub.last_name AS buyer_last_name
    FROM payments p
    LEFT JOIN orders o ON o.id = p.order_id
    LEFT JOIN users ub ON ub.id = o.buyer_id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_transactions,
        SUM(CASE WHEN payment_status = 'confirmed' THEN 1 ELSE 0 END) AS paid_count,
        SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN payment_status = 'failed' THEN 1 ELSE 0 END) AS failed_count,
        SUM(CASE WHEN payment_status = 'refunded' THEN 1 ELSE 0 END) AS refunded_count
    FROM payments
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
    <title>Payments | Click&Buy Admin</title>
</head>
<body class="admin-page admin-dashboard">
    <header class="admin-header">
        <div class="brand">
            <a href="admin-dashboard.php">
                <img src="/clickbuy/assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo"></a>
            <h1>Admin</h1>
        </div>
        <div class="rbac-badge">Role: Super Admin</div>
        <form action="admin-payments.php" method="get" role="search">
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
                <h2>Payments</h2>
                <p>Track transaction statuses across the marketplace.</p>
            </article>

            <section class="admin-stack">
                <article>
                    <h3>Payment Filters</h3>
                    <ul>
                        <li><a href="admin-payments.php">All Payments</a></li>
                        <li><a href="admin-payments.php?filter=paid">Paid</a></li>
                        <li><a href="admin-payments.php?filter=pending">Pending</a></li>
                        <li><a href="admin-payments.php?filter=failed">Failed</a></li>
                        <li><a href="admin-payments.php?filter=refunded">Refunded</a></li>
                    </ul>
                </article>

                <article>
                    <h3>Payment Overview</h3>
                    <dl>
                        <dt>Total Transactions</dt><dd><?= htmlspecialchars((string)($stats['total_transactions'] ?? 0)) ?></dd>
                        <dt>Paid</dt><dd><?= htmlspecialchars((string)($stats['paid_count'] ?? 0)) ?></dd>
                        <dt>Pending</dt><dd><?= htmlspecialchars((string)($stats['pending_count'] ?? 0)) ?></dd>
                        <dt>Failed</dt><dd><?= htmlspecialchars((string)($stats['failed_count'] ?? 0)) ?></dd>
                    </dl>
                </article>
            </section>

            <article class="admin-stack">
                <h3>Transaction Log</h3>
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Txn ID</th>
                            <th scope="col">Order ID</th>
                            <th scope="col">Buyer</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($payments): ?>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td>TXN_<?= htmlspecialchars(str_pad((string)$payment['txn_id'], 3, '0', STR_PAD_LEFT)) ?></td>
                                    <td><?= htmlspecialchars($payment['order_number'] ?? ('ORDER_' . $payment['order_id'])) ?></td>
                                    <td><?= htmlspecialchars(trim(($payment['buyer_first_name'] ?? '') . ' ' . ($payment['buyer_last_name'] ?? '')) ?: 'Unknown') ?></td>
                                    <td>R<?= htmlspecialchars(number_format((float)$payment['amount'], 2)) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($payment['payment_status'])) ?></td>
                                    <td><a href="admin-payment-details.php?id=<?= (int)$payment['txn_id'] ?>">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">No transactions found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </article>

            <section class="admin-stack">
                <article>
                    <h3>Payment Notes</h3>
                    <p>All payment activity is tracked for order verification and dispute review.</p>
                </article>
            </section>
        </section>
    </main>

    <footer>
        <small>Copyright &copy; 2026 Click&Buy</small>
    </footer>
</body>
</html>