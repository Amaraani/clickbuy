<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['pending', 'approved', 'rejected'];

$where = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $where[] = "sv.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = "(CONCAT_WS(' ', sv.first_name, sv.surname) LIKE ? OR sv.email LIKE ? OR sv.phone LIKE ? OR sv.id_number LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 4; $i++) {
        $params[] = $like;
    }
}

$sql = "
    SELECT
        sv.id,
        sv.user_id,
        sv.first_name,
        sv.surname,
        sv.email,
        sv.phone,
        sv.id_number,
        sv.document_path,
        sv.address,
        sv.province,
        sv.id_type,
        sv.status,
        sv.created_at,
        sv.updated_at,
        u.first_name AS user_first_name,
        u.last_name AS user_last_name
    FROM seller_verification sv
    LEFT JOIN users u ON u.id = sv.user_id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY sv.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_applications,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_review,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count
    FROM seller_verification
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$sellersStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_sellers,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_sellers,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_sellers,
        SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended_sellers
    FROM sellers
");
$sellerStats = $sellersStmt->fetch(PDO::FETCH_ASSOC);

function verificationStatusLabel(string $status): string {
    return ucfirst(str_replace('_', ' ', $status));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Verification | Click&Buy Admin</title>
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
    <form action="admin-seller-verification.php" method="get" role="search">
        <input type="search" id="admin-search" name="admin_search" value="<?= htmlspecialchars($search) ?>" placeholder="Search applications...">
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
                <li><details open><summary>Dashboard</summary><ul><li><a href="admin-dashboard.php">Overview</a></li></ul></details></li>
                <li><details open><summary>Orders</summary><ul><li><a href="admin-orders.php">All Orders</a></li></ul></details></li>
                <li><details open><summary>Users</summary><ul><li><a href="admin-users.php">All Users</a></li><li><a href="admin-sellers.php">Sellers</a></li><li><a href="admin-seller-verification.php">Seller Verification</a></li></ul></details></li>
                <li><details open><summary>Store</summary><ul><li><a href="admin-products.php">Products</a></li><li><a href="admin-categories.php">Categories</a></li></ul></details></li>
                <li><details open><summary>Operations</summary><ul><li><a href="admin-disputes.php">Disputes</a></li><li><a href="admin-reports.php">Reports</a></li><li><a href="admin-payments.php">Payments</a></li></ul></details></li>
                <li><details open><summary>System</summary><ul><li><a href="roles.php">Role Management</a></li><li><a href="admin-settings.php">Settings</a></li><li><a href="logout.php">Log Out</a></li></ul></details></li>
            </ul>
        </nav>
    </aside>

    <section class="admin-content">
        <article class="admin-intro">
            <h2>Seller Verification</h2>
            <p>Review seller applications and approve only verified applicants.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Application Summary</h3>
                <dl>
                    <dt>Total Applications</dt><dd><?= htmlspecialchars((string)($stats['total_applications'] ?? 0)) ?></dd>
                    <dt>Pending Review</dt><dd><?= htmlspecialchars((string)($stats['pending_review'] ?? 0)) ?></dd>
                    <dt>Approved</dt><dd><?= htmlspecialchars((string)($stats['approved_count'] ?? 0)) ?></dd>
                    <dt>Rejected</dt><dd><?= htmlspecialchars((string)($stats['rejected_count'] ?? 0)) ?></dd>
                </dl>
            </article>

            <article>
                <h3>Review Rules</h3>
                <ul>
                    <li>Check that the address is in Gauteng.</li>
                    <li>Confirm the phone and email are valid.</li>
                    <li>Review the uploaded document carefully before approving.</li>
                </ul>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Applications</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Applicant</th>
                        <th scope="col">Contact</th>
                        <th scope="col">ID Number</th>
                        <th scope="col">Location</th>
                        <th scope="col">Document</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($applications): ?>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><?= htmlspecialchars(trim($app['first_name'] . ' ' . $app['surname'])) ?></td>
                                <td>
                                    <?= htmlspecialchars($app['email']) ?><br>
                                    <?= htmlspecialchars($app['phone'] ?? '-') ?>
                                </td>
                                <td><?= htmlspecialchars($app['id_number']) ?></td>
                                <td>
                                    <?= htmlspecialchars($app['province'] ?? '-') ?><br>
                                    <?= htmlspecialchars($app['address'] ?? '-') ?>
                                </td>
                                <td>
                                    <?php if (!empty($app['document_path'])): ?>
                                        <a href="/clickbuy/<?= htmlspecialchars($app['document_path']) ?>" target="_blank">View document</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars(verificationStatusLabel($app['status'])) ?></td>
                                <td>
                                    <a href="approve-seller.php?id=<?= (int)$app['id'] ?>">Review / Approve</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No verification applications found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Seller Status Snapshot</h3>
                <dl>
                    <dt>Total Sellers</dt><dd><?= htmlspecialchars((string)($sellerStats['total_sellers'] ?? 0)) ?></dd>
                    <dt>Active</dt><dd><?= htmlspecialchars((string)($sellerStats['active_sellers'] ?? 0)) ?></dd>
                    <dt>Pending</dt><dd><?= htmlspecialchars((string)($sellerStats['pending_sellers'] ?? 0)) ?></dd>
                    <dt>Suspended</dt><dd><?= htmlspecialchars((string)($sellerStats['suspended_sellers'] ?? 0)) ?></dd>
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