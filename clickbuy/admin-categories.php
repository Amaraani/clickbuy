<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['active', 'inactive', 'featured'];

$where = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    if ($statusFilter === 'featured') {
        $where[] = "(c.status = ? OR c.is_featured = 1)";
        $params[] = 'featured';
    } else {
        $where[] = "c.status = ?";
        $params[] = $statusFilter;
    }
}

if ($search !== '') {
    $where[] = "(c.name LIKE ? OR c.description LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
}

$sql = "
    SELECT
        c.id,
        c.name,
        c.description,
        c.status,
        c.is_featured,
        COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " GROUP BY c.id, c.name, c.description, c.status, c.is_featured
          ORDER BY c.is_featured DESC, c.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_categories,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_categories,
        SUM(CASE WHEN is_featured = 1 OR status = 'featured' THEN 1 ELSE 0 END) AS featured_categories
    FROM categories
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/clickbuy/assets/admin-stylesheet.css">
    <title>Categories | Click&Buy Admin</title>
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
    <form action="admin-categories.php" method="get" role="search">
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
            <h2>Categories</h2>
            <p>Manage marketplace categories, visibility, and featured placement.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Category Filters</h3>
                <ul>
                    <li><a href="admin-categories.php">All Categories</a></li>
                    <li><a href="admin-categories.php?status=active">Active</a></li>
                    <li><a href="admin-categories.php?status=inactive">Inactive</a></li>
                    <li><a href="admin-categories.php?status=featured">Featured</a></li>
                </ul>
            </article>

            <article class="admin-intro">
                <h3>Category Overview</h3>
                <dl>
                    <dt>Total Categories</dt><dd><?= htmlspecialchars((string)($stats['total_categories'] ?? 0)) ?></dd>
                    <dt>Active</dt><dd><?= htmlspecialchars((string)($stats['active_categories'] ?? 0)) ?></dd>
                    <dt>Featured</dt><dd><?= htmlspecialchars((string)($stats['featured_categories'] ?? 0)) ?></dd>
                    <dt>Total Products</dt><dd><?= htmlspecialchars(number_format($totalProducts)) ?></dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Category Management</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Category</th>
                        <th scope="col">Description</th>
                        <th scope="col">Products</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($categories): ?>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= htmlspecialchars($category['name']) ?></td>
                                <td><?= htmlspecialchars($category['description'] ?? '-') ?></td>
                                <td><?= htmlspecialchars((string)$category['product_count']) ?></td>
                                <td>
                                    <?= htmlspecialchars(
                                        $category['status'] === 'featured' || (int)$category['is_featured'] === 1
                                            ? 'Featured'
                                            : ucfirst($category['status'])
                                    ) ?>
                                </td>
                                <td>
                                    <a href="admin-category-edit.php?id=<?= (int)$category['id'] ?>">Edit</a>
                                    | <a href="admin-category-delete.php?id=<?= (int)$category['id'] ?>">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No categories found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Quick Actions</h3>
                <ul>
                    <li><a href="admin-category-create.php">Add new category</a></li>
                    <li><a href="admin-category-edit.php">Edit category</a></li>
                    <li><a href="admin-category-delete.php">Delete category</a></li>
                    <li><a href="admin-category-feature.php">Set featured category</a></li>
                </ul>
            </article>

            <article>
                <h3>Category Notes</h3>
                <dl>
                    <dt>Featured</dt>
                    <dd>Shown on the homepage and in highlighted sections.</dd>
                    <dt>Active</dt>
                    <dd>Visible to buyers and sellers.</dd>
                    <dt>Inactive</dt>
                    <dd>Hidden until reactivated by admin.</dd>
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