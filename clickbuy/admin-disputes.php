<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['open', 'in_review', 'resolved', 'closed'];

$where = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $where[] = "d.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = "(d.reason LIKE ? OR d.description LIKE ? OR o.order_number LIKE ? OR bu.first_name LIKE ? OR bu.last_name LIKE ? OR su.full_name LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 6; $i++) {
        $params[] = $like;
    }
}

$sql = "
    SELECT
        d.id,
        d.order_id,
        d.reason,
        d.description,
        d.status,
        d.created_at,
        d.updated_at,
        o.order_number,
        bu.first_name AS buyer_first_name,
        bu.last_name AS buyer_last_name,
        su.full_name AS seller_name
    FROM disputes d
    LEFT JOIN orders o ON o.id = d.order_id
    LEFT JOIN users bu ON bu.id = d.user_id
    LEFT JOIN users so ON so.id = o.seller_id
    LEFT JOIN sellers su ON su.user_id = so.id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY d.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$disputes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_cases,
        SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_cases,
        SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END) AS review_cases,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_cases
    FROM disputes
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
    <title>Disputes | Click&Buy Admin</title>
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
    <form action="admin-disputes.php" method="get" role="search">
        <input type="search" id="admin-search" name="admin_search" value="<?= htmlspecialchars($search) ?>" placeholder="Search orders, users, products...">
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
            <h2>Disputes</h2>
            <p>Review buyer-seller conflicts and decide how each case should be resolved.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Dispute Filters</h3>
                <ul>
                    <li><a href="admin-disputes.php">All Disputes</a></li>
                    <li><a href="admin-disputes.php?status=open">Open</a></li>
                    <li><a href="admin-disputes.php?status=in_review">Under Review</a></li>
                    <li><a href="admin-disputes.php?status=resolved">Resolved</a></li>
                    <li><a href="admin-disputes.php?status=closed">Rejected</a></li>
                </ul>
            </article>

            <article>
                <h3>Dispute Overview</h3>
                <dl>
                    <dt>Total Cases</dt><dd><?= htmlspecialchars((string)($stats['total_cases'] ?? 0)) ?></dd>
                    <dt>Open</dt><dd><?= htmlspecialchars((string)($stats['open_cases'] ?? 0)) ?></dd>
                    <dt>Under Review</dt><dd><?= htmlspecialchars((string)($stats['review_cases'] ?? 0)) ?></dd>
                    <dt>Resolved</dt><dd><?= htmlspecialchars((string)($stats['resolved_cases'] ?? 0)) ?></dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Dispute Management</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Case ID</th>
                        <th scope="col">Order ID</th>
                        <th scope="col">Buyer</th>
                        <th scope="col">Seller</th>
                        <th scope="col">Reason</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($disputes): ?>
                        <?php foreach ($disputes as $dispute): ?>
                            <tr>
                                <td>DSP_<?= htmlspecialchars(str_pad((string)$dispute['id'], 3, '0', STR_PAD_LEFT)) ?></td>
                                <td><?= htmlspecialchars($dispute['order_number'] ?? ('ORDER_' . $dispute['order_id'])) ?></td>
                                <td><?= htmlspecialchars(trim(($dispute['buyer_first_name'] ?? '') . ' ' . ($dispute['buyer_last_name'] ?? '')) ?: 'Unknown') ?></td>
                                <td><?= htmlspecialchars($dispute['seller_name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($dispute['reason']) ?></td>
                                <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $dispute['status']))) ?></td>
                                <td><a href="dispute-details.php?id=<?= (int)$dispute['id'] ?>">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7">No disputes found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Admin Decisions</h3>
                <ul>
                    <li><a href="admin-dispute-approve.php">Accept dispute</a></li>
                    <li><a href="admin-dispute-reject.php">Reject dispute</a></li>
                    <li><a href="admin-dispute-note.php">Request more evidence</a></li>
                    <li><a href="admin-dispute-note.php">Open mediation note</a></li>
                </ul>
            </article>

            <article>
                <h3>Case Notes</h3>
                <dl>
                    <dt>Open</dt>
                    <dd>The case is waiting for admin review.</dd>
                    <dt>Under Review</dt>
                    <dd>The admin is checking evidence from both sides.</dd>
                    <dt>Resolved</dt>
                    <dd>The case has been settled and closed.</dd>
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