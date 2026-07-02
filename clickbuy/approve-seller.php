<?php
require_once 'includes/auth.php';
requireRole(['super_admin', 'admin']);
require_once 'includes/db.php';

$adminRole = $_SESSION['role'] ?? 'Admin';
$error = '';

$registrationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($registrationId <= 0) {
    http_response_code(400);
    exit('Invalid seller application ID.');
}

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        SELECT *
        FROM seller_verification
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$registrationId]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        http_response_code(404);
        exit('Seller application not found.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'approve' && $application['status'] === 'pending') {
            $pdo->beginTransaction();

            try {
                // 1) Mark verification as approved
                $updateApp = $pdo->prepare("
                    UPDATE seller_verification
                    SET status = 'approved', updated_at = NOW()
                    WHERE id = ? AND status = 'pending'
                ");
                $updateApp->execute([$registrationId]);

                // 2) Insert or update seller record
                $existingSellerStmt = $pdo->prepare("
                    SELECT id
                    FROM sellers
                    WHERE user_id = ?
                    LIMIT 1
                ");
                $existingSellerStmt->execute([(int)$application['user_id']]);
                $existingSeller = $existingSellerStmt->fetch(PDO::FETCH_ASSOC);

                if ($existingSeller) {
                    $updateSeller = $pdo->prepare("
                        UPDATE sellers
                        SET
                            first_name = ?,
                            surname = ?,
                            email = ?,
                            phone = ?,
                            status = 'approved',
                            updated_at = NOW()
                        WHERE user_id = ?
                    ");
                    $updateSeller->execute([
                        $application['first_name'],
                        $application['surname'],
                        $application['email'],
                        $application['phone'],
                        $application['user_id']
                    ]);
                } else {
                    $insertSeller = $pdo->prepare("
                        INSERT INTO sellers
                            (user_id, first_name, surname, email, phone, status, created_at, updated_at)
                        VALUES
                            (?, ?, ?, ?, ?, 'approved', NOW(), NOW())
                    ");
                    $insertSeller->execute([
                        $application['user_id'],
                        $application['first_name'],
                        $application['surname'],
                        $application['email'],
                        $application['phone']
                    ]);
                }

                $pdo->commit();

                header('Location: admin-seller-verification.php?status=approved&success=1');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('approve-seller.php approve failed: ' . $e->getMessage());
                $error = 'Approval failed: ' . $e->getMessage();
            }
        } elseif ($action === 'reject' && $application['status'] === 'pending') {
            try {
                $rejectStmt = $pdo->prepare("
                    UPDATE seller_verification
                    SET status = 'rejected', updated_at = NOW()
                    WHERE id = ? AND status = 'pending'
                ");
                $rejectStmt->execute([$registrationId]);

                if ($rejectStmt->rowCount() === 0) {
                    $error = 'This application could not be rejected because it is no longer pending.';
                } else {
                    header('Location: admin-seller-verification.php?status=rejected&success=1');
                    exit;
                }
            } catch (Throwable $e) {
                error_log('approve-seller.php reject failed: ' . $e->getMessage());
                $error = 'Rejection failed: ' . $e->getMessage();
            }
        } else {
            $error = 'Invalid or already processed application.';
        }
    }
} catch (Throwable $e) {
    error_log('approve-seller.php load failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load seller application.');
}

$fullName = trim(($application['first_name'] ?? '') . ' ' . ($application['surname'] ?? ''));
$statusLabel = ucfirst($application['status']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Seller | Click&Buy Admin</title>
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
    <div class="rbac-badge">Role: <?= htmlspecialchars($adminRole) ?></div>
    <nav aria-label="Admin quick actions">
        <ul>
            <li><a href="admin-seller-verification.php">Seller Verification</a></li>
            <li><a href="admin-sellers.php">Sellers</a></li>
            <li><a href="logout.php">Log Out</a></li>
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
            <h2>Approve Seller</h2>
            <p>Review the application below, then approve or reject the seller request.</p>
        </article>

        <?php if ($error): ?>
            <article class="admin-stack">
                <p class="error-message"><?= htmlspecialchars($error) ?></p>
            </article>
        <?php endif; ?>

        <section class="admin-stack">
            <article>
                <h3>Application Details</h3>
                <dl>
                    <dt>Applicant</dt><dd><?= htmlspecialchars($fullName) ?></dd>
                    <dt>Email</dt><dd><?= htmlspecialchars($application['email']) ?></dd>
                    <dt>Phone</dt><dd><?= htmlspecialchars($application['phone'] ?? '-') ?></dd>
                    <dt>ID Number</dt><dd><?= htmlspecialchars($application['id_number']) ?></dd>
                    <dt>Status</dt><dd><?= htmlspecialchars($statusLabel) ?></dd>
                    <dt>Submitted</dt><dd><?= htmlspecialchars($application['created_at']) ?></dd>
                </dl>
            </article>

            <article>
                <h3>Document</h3>
                <?php if (!empty($application['document_path'])): ?>
                    <p>
                        <a href="/clickbuy/<?= htmlspecialchars($application['document_path']) ?>" target="_blank">
                            View uploaded document
                        </a>
                    </p>
                <?php else: ?>
                    <p>No document uploaded.</p>
                <?php endif; ?>
            </article>
        </section>

        <section class="admin-stack">
            <article>
                <h3>Admin Decision</h3>
                <form action="approve-seller.php?id=<?= (int)$application['id'] ?>" method="post" class="actions-form">
                    <button type="submit" name="action" value="approve">Approve Seller</button>
                    <button type="submit" name="action" value="reject">Reject Seller</button>
                    <a href="admin-seller-verification.php">Back to Verification</a>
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