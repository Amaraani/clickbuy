<?php
session_start();
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : (int)($_POST['order_id'] ?? 0);

$userStmt = $pdo->prepare("
    SELECT id, first_name, last_name, email, created_at
    FROM users
    WHERE id = ?
    LIMIT 1
");
$userStmt->execute([$userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('User not found.');
}

$memberSince = !empty($user['created_at']) ? date('Y', strtotime($user['created_at'])) : date('Y');

$order = null;
$message = '';

if ($orderId > 0) {
    $orderStmt = $pdo->prepare("
        SELECT
            o.id,
            o.order_number,
            o.seller_id,
            o.total_amount,
            o.order_status,
            o.payment_method,
            o.payment_status,
            o.payment_proof_path,
            o.payment_reference,
            o.paid_at,
            o.created_at,
            o.updated_at,
            s.first_name AS seller_first_name,
            s.surname AS seller_surname
        FROM orders o
        LEFT JOIN sellers s ON s.id = o.seller_id
        WHERE o.id = ? AND o.buyer_id = ?
        LIMIT 1
    ");
    $orderStmt->execute([$orderId, $userId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
}

function paymentMethodLabel(string $method): string {
    return match ($method) {
        'eft' => 'EFT',
        'cash-on-delivery' => 'Cash on Delivery',
        default => ucfirst(str_replace('-', ' ', $method)),
    };
}

function paymentStatusLabel(string $status): string {
    return match ($status) {
        'unpaid' => 'Unpaid',
        'pending_review' => 'Pending Review',
        'confirmed' => 'Confirmed',
        'rejected' => 'Rejected',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function orderStatusLabel(string $status): string {
    return match ($status) {
        'pending' => 'Awaiting EFT Proof',
        'paid' => 'Seller Confirmed',
        'processing' => 'Processing',
        'ready_to_deliver' => 'Ready to Deliver',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'disputed' => 'Disputed',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order) {
    $paymentMethod = $_POST['payment_method'] ?? '';
    $proofNote = trim($_POST['proof_note'] ?? '');
    $reference = trim($_POST['payment_reference'] ?? '');
    $allowedMethods = ['eft', 'cash-on-delivery'];

    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $message = 'Please select a valid payment method.';
    } elseif ($paymentMethod === 'eft' && (!isset($_FILES['proof_file']) || $_FILES['proof_file']['error'] !== UPLOAD_ERR_OK)) {
        $message = 'Please upload a valid EFT proof file.';
    } else {
        $uploadDir = __DIR__ . '/../../uploads/payment-proofs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        try {
            $pdo->beginTransaction();

            $relativePath = $order['payment_proof_path'] ?: null;

            if ($paymentMethod === 'eft') {
                $tmpName = $_FILES['proof_file']['tmp_name'];
                $originalName = basename($_FILES['proof_file']['name']);
                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

                if (!in_array($ext, $allowedExt, true)) {
                    throw new RuntimeException('Only JPG, PNG, GIF, and PDF files are allowed.');
                }

                $newFileName = 'proof_' . $orderId . '_' . time() . '.' . $ext;
                $destination = $uploadDir . $newFileName;

                if (!move_uploaded_file($tmpName, $destination)) {
                    throw new RuntimeException('File upload failed.');
                }

                $relativePath = 'uploads/payment-proofs/' . $newFileName;
            }

            $paymentStatus = $paymentMethod === 'eft' ? 'pending_review' : 'confirmed';
            $orderStatus = $paymentMethod === 'cash-on-delivery' ? 'paid' : 'pending';
            $paidAt = $paymentMethod === 'cash-on-delivery' ? 'NOW()' : 'NULL';

            $updateStmt = $pdo->prepare("
                UPDATE orders
                SET
                    payment_method = ?,
                    payment_status = ?,
                    payment_proof_path = ?,
                    payment_reference = ?,
                    paid_at = " . $paidAt . ",
                    order_status = ?,
                    updated_at = NOW()
                WHERE id = ? AND buyer_id = ?
            ");
            $updateStmt->execute([
                $paymentMethod,
                $paymentStatus,
                $relativePath,
                $reference,
                $orderStatus,
                $orderId,
                $userId
            ]);

            $pdo->commit();
            header('Location: order-details.php?id=' . $orderId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/style.css">
    <title>Upload Proof | Click&Buy</title>
</head>
<body class="dashboard-page">

<header class="container">
    <div class="brand">
        <a href="../index.php">
            <img src="../../assets/images/logo_clickbuy.jpg" alt="Click&Buy Logo">
        </a>
    </div>

    <form action="../index.php" method="get" role="search">
        <input type="search" id="search" name="search" placeholder="Enter your search">
        <button type="submit">Search</button>
    </form>

    <nav aria-label="Primary navigation">
        <ul>
            <li><a href="buyer-dashboard.php">My Account</a></li>
            <li><a href="../wishlist.php">Wishlist</a></li>
            <li><a href="../cart.php">Shopping Cart</a></li>
        </ul>
    </nav>
</header>

<nav aria-label="Breadcrumb" class="breadcrumb">
    <div class="container">
        <a href="../index.php">Home</a> /
        <a href="buyer-dashboard.php">My Account</a> /
        <a href="upload-proof.php">Upload Payment Proof</a>
    </div>
</nav>

<main class="dashboard-shell container">
    <section class="dashboard-content">
        <article class="card">
            <h2>Upload Payment Proof</h2>
            <p>Upload your EFT screenshot or bank confirmation so the seller can verify your payment.</p>
            <?php if ($message): ?>
                <p class="highlight"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>
        </article>

        <?php if (!$order): ?>
            <article class="card">
                <h3>No order selected</h3>
                <p>You have not selected an order yet. Open an order from Purchases or Orders to continue.</p>
            </article>
        <?php else: ?>
            <article class="card">
                <h3>Order Details</h3>
                <dl class="details-list">
                    <dt>Order Number</dt>
                    <dd><?= htmlspecialchars($order['order_number']) ?></dd>

                    <dt>Seller</dt>
                    <dd><?= htmlspecialchars(trim(($order['seller_first_name'] ?? '') . ' ' . ($order['seller_surname'] ?? ''))) ?: 'N/A' ?></dd>

                    <dt>Amount</dt>
                    <dd>R<?= number_format((float)$order['total_amount'], 2) ?></dd>

                    <dt>Payment Method</dt>
                    <dd><?= htmlspecialchars(paymentMethodLabel($order['payment_method'] ?? '')) ?></dd>

                    <dt>Payment Status</dt>
                    <dd><?= htmlspecialchars(paymentStatusLabel($order['payment_status'] ?? 'unpaid')) ?></dd>

                    <dt>Order Status</dt>
                    <dd><?= htmlspecialchars(orderStatusLabel($order['order_status'] ?? 'pending')) ?></dd>
                </dl>
            </article>

            <article class="card">
                <h3>Proof Upload Form</h3>
                <form action="upload-proof.php?order_id=<?= (int)$order['id'] ?>" method="post" enctype="multipart/form-data" class="proof-form">
                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">

                    <label for="payment-method">Payment Method</label>
                    <select id="payment-method" name="payment_method" required>
                        <option value="">Select payment method</option>
                        <option value="eft" <?= ($order['payment_method'] ?? '') === 'eft' ? 'selected' : '' ?>>EFT</option>
                        <option value="cash-on-delivery" <?= ($order['payment_method'] ?? '') === 'cash-on-delivery' ? 'selected' : '' ?>>Cash on Delivery</option>
                    </select>

                    <label for="proof-file">Upload Proof</label>
                    <input type="file" id="proof-file" name="proof_file" accept="image/*,.pdf">

                    <label for="payment-reference">Payment Reference</label>
                    <input type="text" id="payment-reference" name="payment_reference" value="<?= htmlspecialchars($order['payment_reference'] ?? '') ?>" placeholder="Bank reference / transaction ID">

                    <label for="proof-note">Message to Seller</label>
                    <textarea id="proof-note" name="proof_note" rows="5" placeholder="Add any note for the seller..."></textarea>

                    <button type="submit">Submit Proof</button>
                </form>
            </article>

            <?php if (!empty($order['payment_proof_path'])): ?>
                <article class="card">
                    <h3>Latest Proof</h3>
                    <dl class="details-list">
                        <dt>Payment Status</dt>
                        <dd><?= htmlspecialchars(paymentStatusLabel($order['payment_status'] ?? 'unpaid')) ?></dd>

                        <dt>Proof File</dt>
                        <dd><?= htmlspecialchars($order['payment_proof_path']) ?></dd>

                        <dt>Paid At</dt>
                        <dd><?= htmlspecialchars($order['paid_at'] ?? 'Not marked as paid yet') ?></dd>
                    </dl>
                </article>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <aside class="dashboard-sidebar" aria-label="Account sidebar">
        <div class="dashboard-user card">
            <img class="profile-avatar" src="../../assets/images/profile-placeholder.jpg" alt="Buyer profile picture">
            <h2><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <p class="highlight">Member since <?= htmlspecialchars($memberSince) ?></p>
        </div>

        <nav class="account-nav">
            <details>
                <summary>Dashboard</summary>
                <ul>
                    <li><a href="buyer-dashboard.php">Buyer Dashboard</a></li>
                    <li><a href="buyer-seller-registration.php">Seller Registration</a></li>
                </ul>
            </details>

            <details>
                <summary>Orders</summary>
                <ul>
                    <li><a href="buyer-orders.php">My Orders</a></li>
                    <li><a href="buyer-purchases.php">Purchases</a></li>
                </ul>
            </details>

            <details>
                <summary>Messages</summary>
                <ul>
                    <li><a href="messages.php">Inbox</a></li>
                    <li><a href="chat.php">Chats</a></li>
                </ul>
            </details>

            <details open>
                <summary>Transactions</summary>
                <ul>
                    <li><a href="upload-proof.php">Upload Payment Proof</a></li>
                    <li><a href="rate-product.php">Rate Product</a></li>
                </ul>
            </details>

            <details>
                <summary>Saved Items</summary>
                <ul>
                    <li><a href="../wishlist.php">Wishlist</a></li>
                </ul>
            </details>

            <details>
                <summary>Account</summary>
                <ul>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="help-centre.php">Help Centre</a></li>
                    <li><a href="signout.php">Log Out</a></li>
                </ul>
            </details>
        </nav>
    </aside>
</main>

<footer class="site-footer">
    <small>Copyright &copy; 2026 Click&Buy</small>
</footer>
</body>
</html>