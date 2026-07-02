<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['active', 'inactive', 'sold', 'draft'];

$where = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $where[] = "p.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ? OR s.full_name LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 4; $i++) {
        $params[] = $like;
    }
}

$sql = "
    SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.stock,
        p.status,
        p.created_at,
        p.updated_at,
        c.name AS category_name,
        s.full_name AS seller_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN sellers s ON s.id = p.seller_id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_products,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_products,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft_products,
        SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) AS sold_products,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive_products
    FROM products
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | Click&Buy Admin</title>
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
    <form action="admin-products.php" method="get" role="search">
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
                <li><details open><summary>Dashboard</summary><ul><li><a href="admin-dashboard.php">Overview</a></li></ul></details></li>
                <li><details open><summary>Orders</summary><ul><li><a href="admin-orders.php">All Orders</a></li></ul></details></li>
                <li><details open><summary>Users</summary><ul><li><a href="admin-users.php">All Users</a></li><li><a href="admin-sellers.php">Sellers</a></li><li><a href="admin-seller-verification.php">Seller Verification</a></li></ul></details></li>
                <li><details open><summary>Store</summary><ul><li><a href="admin-products.php">Products</a></li><li><a href="admin-categories.php">Categories</a></li></ul></details></li>
                <li><details open><summary>Operations</summary><ul><li><a href="admin-disputes.php">Disputes</a></li><li><a href="admin-reports.php">Reports</a></li><li><a href="admin-payments.php">Payments</a></li></ul></details></li>
                <li><details open><summary>System</summary><ul><li><a href="roles.php">Role Management</a></li><li><a href="admin-settings.php">Settings</a></li><li><a href="admin-login.php">Log Out</a></li></ul></details></li>
            </ul>
        </nav>
    </aside>

    <section class="admin-content">
        <article class="admin-intro">
            <h2>Products</h2>
            <p>Manage product listings, approve seller products, and monitor product status.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Product Filters</h3>
                <ul>
                    <li><a href="admin-products.php">All Products</a></li>
                    <li><a href="admin-products.php?status=draft">Pending Approval</a></li>
                    <li><a href="admin-products.php?status=active">Active</a></li>
                    <li><a href="admin-products.php?status=inactive">Inactive</a></li>
                    <li><a href="admin-products.php?status=sold">Violations</a></li>
                </ul>
            </article>

            <article>
                <h3>Product Overview</h3>
                <dl>
                    <dt>Total Products</dt><dd><?= htmlspecialchars((string)($stats['total_products'] ?? 0)) ?></dd>
                    <dt>Pending Approval</dt><dd><?= htmlspecialchars((string)($stats['draft_products'] ?? 0)) ?></dd>
                    <dt>Active</dt><dd><?= htmlspecialchars((string)($stats['active_products'] ?? 0)) ?></dd>
                    <dt>Violations</dt><dd><?= htmlspecialchars((string)($stats['inactive_products'] ?? 0)) ?></dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Product Management</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Seller</th>
                        <th scope="col">Category</th>
                        <th scope="col">Price</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($products): ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product['name']) ?></td>
                                <td><?= htmlspecialchars($product['seller_name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></td>
                                <td>R<?= htmlspecialchars(number_format((float)$product['price'], 2)) ?></td>
                                <td><?= htmlspecialchars(ucfirst($product['status'])) ?></td>
                                <td><a href="product-details.php?id=<?= (int)$product['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6">No products found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Quick Actions</h3>
                <ul>
                    <li><a href="admin-product-approve.php">Approve product</a></li>
                    <li><a href="admin-product-reject.php">Reject product</a></li>
                    <li><a href="admin-product-edit.php">Edit product details</a></li>
                    <li><a href="admin-orders.php">View product orders</a></li>
                </ul>
            </article>

            <article>
                <h3>Status Notes</h3>
                <dl>
                    <dt>Active</dt>
                    <dd>Visible to buyers and available for purchase.</dd>
                    <dt>Pending Approval</dt>
                    <dd>Awaiting admin review before going live.</dd>
                    <dt>Violations</dt>
                    <dd>Product violates platform policy.</dd>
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