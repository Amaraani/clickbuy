<?php
session_start();
require_once 'includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$orderNumber = isset($_GET['order']) ? trim($_GET['order']) : '';

if ($orderNumber === '') {
    die("Order not specified.");
}

$orderStmt = $pdo->prepare("
    SELECT o.id, o.order_number, o.total_amount, o.order_status, o.created_at,
           s.full_name AS seller_name
    FROM orders o
    LEFT JOIN sellers s ON s.id = o.seller_id
    WHERE o.order_number = ? AND o.buyer_id = ?
    LIMIT 1
");
$orderStmt->execute([$orderNumber, $userId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found.");
}

$itemStmt = $pdo->prepare("
    SELECT oi.product_id, p.name AS product_name, oi.qty, oi.unit_price,
           (oi.qty * oi.unit_price) AS line_total
    FROM order_items oi
    INNER JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
    ORDER BY oi.id ASC
");
$itemStmt->execute([$order['id']]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Details</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f7f7f7; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        h2 { margin-bottom: 15px; }
        .row { margin-bottom: 8px; }
        .label { font-weight: bold; }
        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            background: #e9f7ef;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th { background: #f4f4f4; }
        .empty { color: #666; }
        a { color: #0d6efd; text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <h2>Order Details</h2>

    <div class="card">
        <div class="row"><span class="label">Order Number:</span> <?= htmlspecialchars($order['order_number']) ?></div>
        <div class="row"><span class="label">Seller:</span> <?= htmlspecialchars($order['seller_name'] ?? 'Unknown Seller') ?></div>
        <div class="row"><span class="label">Total:</span> <?= htmlspecialchars($order['total_amount']) ?></div>
        <div class="row"><span class="label">Status:</span> <span class="status"><?= htmlspecialchars($order['order_status']) ?></span></div>
        <div class="row"><span class="label">Date:</span> <?= htmlspecialchars($order['created_at']) ?></div>

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items): ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['product_name']) ?></td>
                            <td><?= htmlspecialchars($item['qty']) ?></td>
                            <td><?= htmlspecialchars($item['unit_price']) ?></td>
                            <td><?= htmlspecialchars($item['line_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="empty">No items found for this order.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p><a href="buyer-orders.php">Back to My Orders</a></p>
</div>
</body>
</html>