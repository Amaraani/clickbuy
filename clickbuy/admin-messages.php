<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin', 'support']);
require_once 'includes/db.php';

$search = trim($_GET['admin_search'] ?? $_GET['q'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(m.sender_name LIKE ? OR m.sender_email LIKE ? OR m.subject LIKE ? OR m.message LIKE ? OR m.status LIKE ?)";
    $like = "%{$search}%";
    $params = array_fill(0, 5, $like);
}

$sql = "
    SELECT
        m.id,
        m.sender_name,
        m.sender_email,
        m.subject,
        m.message,
        m.status,
        m.created_at
    FROM messages m
";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY m.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="clickbuy/assets/admin-stylesheet.css">
    <title>Messages | Click&Buy Admin</title>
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
    <form action="messages.php" method="get" role="search">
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
            <h2>Messages</h2>
            <p>Review conversations between buyers and sellers for safety and moderation.</p>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Conversation List</h3>
                <ul>
                    <?php if ($messages): ?>
                        <?php foreach ($messages as $message): ?>
                            <li>
                                <a href="#message-<?= (int)$message['id'] ?>">
                                    <?= htmlspecialchars($message['sender_name']) ?> — <?= htmlspecialchars($message['subject']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No messages found.</li>
                    <?php endif; ?>
                </ul>
            </article>

            <article>
                <h3>Conversation Details</h3>
                <dl>
                    <dt>Total Messages</dt>
                    <dd><?= htmlspecialchars((string)count($messages)) ?></dd>

                    <dt>Status Filter</dt>
                    <dd>All</dd>

                    <dt>Safety Flag</dt>
                    <dd>Review message status manually</dd>
                </dl>
            </article>
        </section>

        <article class="admin-stack">
            <h3>Message Thread</h3>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Sender</th>
                        <th scope="col">Email</th>
                        <th scope="col">Subject</th>
                        <th scope="col">Message</th>
                        <th scope="col">Status</th>
                        <th scope="col">Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($messages): ?>
                        <?php foreach ($messages as $message): ?>
                            <tr id="message-<?= (int)$message['id'] ?>">
                                <td><?= htmlspecialchars($message['sender_name']) ?></td>
                                <td><?= htmlspecialchars($message['sender_email']) ?></td>
                                <td><?= htmlspecialchars($message['subject']) ?></td>
                                <td><?= htmlspecialchars($message['message']) ?></td>
                                <td><?= htmlspecialchars($message['status']) ?></td>
                                <td><?= htmlspecialchars($message['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No messages found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </article>

        <section class="admin-stack">
            <article>
                <h3>Admin Actions</h3>
                <ul>
                    <li><a href="#">Mark as reviewed</a></li>
                    <li><a href="#">Flag for dispute</a></li>
                    <li><a href="#">Request more evidence</a></li>
                    <li><a href="#">Hide message</a></li>
                </ul>
            </article>

            <article>
                <h3>Internal Note</h3>
                <form action="#" method="post" class="admin-note-form">
                    <label for="message-note">Add moderation note</label>
                    <textarea id="message-note" name="message_note" rows="5" placeholder="Write an internal safety note..."></textarea>
                    <button type="submit">Save Note</button>
                </form>
            </article>
        </section>
    </section>
</main>

<footer>
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>