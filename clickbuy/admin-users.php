<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        u.phone,
        u.status,
        u.email_verified_at,
        u.created_at,
        u.updated_at,
        r.name AS role_name,
        CASE WHEN s.user_id IS NOT NULL THEN 1 ELSE 0 END AS is_seller
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    LEFT JOIN sellers s ON s.user_id = u.id
";

$where = [];
$params = [];

if ($roleFilter !== '') {
    $where[] = "r.name = ?";
    $params[] = $roleFilter;
}

if ($statusFilter !== '') {
    $where[] = "u.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_users,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_users,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_users,
        SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended_users
    FROM users
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$roleCountsStmt = $pdo->query("
    SELECT COALESCE(r.name, 'Unassigned') AS role_name, COUNT(*) AS total
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    GROUP BY r.name
    ORDER BY total DESC, role_name ASC
");
$roleCounts = $roleCountsStmt->fetchAll(PDO::FETCH_ASSOC);

function userVerifiedLabel($value) {
    return $value ? date('Y-m-d H:i', strtotime($value)) : 'Not verified';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
    <title>Users | Click&Buy Admin</title>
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
    <form action="admin-users.php" method="get" role="search">
        <input type="search" id="admin-search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search users...">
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
            <h2>Users</h2>
            <p>Manage buyer, seller, and staff accounts across the platform.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>User Filters</h3>
                <ul>
                    <li><a href="admin-users.php">All Users</a></li>
                    <li><a href="admin-users.php?status=active">Active</a></li>
                    <li><a href="admin-users.php?status=pending">Pending</a></li>
                    <li><a href="admin-users.php?status=suspended">Suspended</a></li>
                </ul>
            </article>

            <article class="admin-intro">
                <h3>User Overview</h3>
                <dl>
                    <dt>Total Users</dt><dd><?= htmlspecialchars((string)($stats['total_users'] ?? 0)) ?></dd>
                    <dt>Active</dt><dd><?= htmlspecialchars((string)($stats['active_users'] ?? 0)) ?></dd>
                    <dt>Pending</dt><dd><?= htmlspecialchars((string)($stats['pending_users'] ?? 0)) ?></dd>
                    <dt>Suspended</dt><dd><?= htmlspecialchars((string)($stats['suspended_users'] ?? 0)) ?></dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>User Management</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Role</th>
                        <th scope="col">Seller</th>
                        <th scope="col">Status</th>
                        <th scope="col">Verified</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= htmlspecialchars($user['phone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($user['role_name'] ?? 'Unassigned') ?></td>
                                <td><?= ((int)$user['is_seller'] === 1) ? 'Yes' : 'No' ?></td>
                                <td><?= htmlspecialchars($user['status']) ?></td>
                                <td><?= htmlspecialchars(userVerifiedLabel($user['email_verified_at'])) ?></td>
                                <td>
                                    <a href="admin-user-edit.php?id=<?= (int)$user['id'] ?>">Edit</a> |
                                    <a href="admin-user-details.php?id=<?= (int)$user['id'] ?>">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8">No users found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Role Breakdown</h3>
                <ul>
                    <?php foreach ($roleCounts as $role): ?>
                        <li><?= htmlspecialchars($role['role_name']) ?>: <?= htmlspecialchars((string)$role['total']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>

            <article>
                <h3>Quick Actions</h3>
                <ul>
                    <li><a href="admin-user-create.php">Add new user</a></li>
                    <li><a href="roles.php">Assign role</a></li>
                    <li><a href="admin-seller-verification.php">Review seller verification</a></li>
                    <li><a href="admin-users.php?status=suspended">View suspended users</a></li>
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