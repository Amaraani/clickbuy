<?php
require_once 'includes/auth.php';
requireRole(['super_admin','admin']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Click&Buy</title>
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
    <form action="admin-settings.php" method="get" role="search">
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
            <h2>Settings</h2>
            <p>Manage marketplace configuration, payment methods, security, and administrative access.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>General Config</h3>
                <form action="#" method="post">
                    <label for="site-name">Marketplace Name</label>
                    <input type="text" id="site-name" name="site_name" value="Click&Buy">
                    <button type="submit">Save Changes</button>
                </form>
            </article>

            <article>
                <h3>Payment Methods</h3>
                <form action="#" method="post">
                    <label><input type="checkbox" checked> Instant EFT</label><br>
                    <label><input type="checkbox" checked> Cash on Delivery (COD)</label><br>
                    <label><input type="checkbox"> Credit Cards</label>
                    <button type="submit">Update Payments</button>
                </form>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Security & Access</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Admin User</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Admin Owner</td>
                        <td>Super Admin</td>
                        <td>Active</td>
                        <td><a href="#">Edit</a></td>
                    </tr>
                    <tr>
                        <td>Support Team</td>
                        <td>Moderator</td>
                        <td>Active</td>
                        <td><a href="#">Edit</a></td>
                    </tr>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Notifications</h3>
                <form action="#" method="post">
                    <label><input type="checkbox" checked> New Order Alerts</label><br>
                    <label><input type="checkbox" checked> Dispute Escalation</label><br>
                    <label><input type="checkbox"> Payout Request Alerts</label>
                    <button type="submit">Update Alerts</button>
                </form>
            </article>

            <article>
                <h3>System Maintenance</h3>
                <p>Current version: 2.1.0</p>
                <button type="button">Clear Cache</button>
                <button type="button">Run Backup</button>
            </article>
        </section>
    </section>
</main>

<footer>
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>