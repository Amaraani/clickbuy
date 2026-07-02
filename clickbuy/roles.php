<?php
require_once 'includes/auth.php';
requireRole(['super_admin','admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');

$roles = [
    ['name' => 'Super Admin', 'description' => 'Full create, read, update, delete access.'],
    ['name' => 'Admin', 'description' => 'Manage orders, products, sellers, reports, and payments.'],
    ['name' => 'Moderator', 'description' => 'Review disputes and verify sellers.'],
    ['name' => 'Support', 'description' => 'View account details and assist users.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Management | Click&Buy Admin</title>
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
    <form action="roles.php" method="get" role="search">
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
            <h2>Role Management</h2>
            <p>Create and manage user roles, then assign permissions for each admin type.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Available Roles</h3>
                <dl>
                    <?php foreach ($roles as $role): ?>
                        <dt><?= htmlspecialchars($role['name']) ?></dt>
                        <dd><?= htmlspecialchars($role['description']) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </article>

            <article>
                <h3>Permission Matrix</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Permission</th>
                            <th>Super Admin</th>
                            <th>Admin</th>
                            <th>Moderator</th>
                            <th>Support</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Create</td><td>Yes</td><td>Yes</td><td>No</td><td>No</td></tr>
                        <tr><td>Read</td><td>Yes</td><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                        <tr><td>Update</td><td>Yes</td><td>Yes</td><td>Limited</td><td>Limited</td></tr>
                        <tr><td>Delete</td><td>Yes</td><td>Limited</td><td>No</td><td>No</td></tr>
                        <tr><td>Approve</td><td>Yes</td><td>Yes</td><td>Limited</td><td>No</td></tr>
                    </tbody>
                </table>
            </article>
        </section>

        <section class="admin-stack">
            <article>
                <h3>Create Role</h3>
                <form action="#" method="post">
                    <label for="role-name">Role Name</label>
                    <input type="text" id="role-name" name="role_name" required>
                    <label for="role-desc">Description</label>
                    <textarea id="role-desc" name="role_desc" rows="4" required></textarea>
                    <button type="submit">Create Role</button>
                </form>
            </article>

            <article>
                <h3>Assign Permissions</h3>
                <form action="#" method="post">
                    <label for="role-select">Select Role</label>
                    <select id="role-select" name="role_select">
                        <option>Super Admin</option>
                        <option>Admin</option>
                        <option>Moderator</option>
                        <option>Support</option>
                    </select>
                    <label><input type="checkbox" checked> Manage users</label><br>
                    <label><input type="checkbox" checked> Manage sellers</label><br>
                    <label><input type="checkbox" checked> Review disputes</label><br>
                    <label><input type="checkbox"> Manage payouts</label><br>
                    <button type="submit">Save Permissions</button>
                </form>
            </article>
        </section>
    </section>
</main>

<footer><small>Copyright &copy; 2026 Click&Buy</small></footer>
</body>
</html>