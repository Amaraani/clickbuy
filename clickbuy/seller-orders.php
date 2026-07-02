<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT id, order_number, total_amount, order_status, created_at
    FROM orders
    WHERE seller_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$itemStmt = $pdo->prepare("
    SELECT oi.order_id, p.name AS product_name, oi.qty, oi.unit_price,
           (oi.qty * oi.unit_price) AS line_total
    FROM order_items oi
    INNER JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seller Orders</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; margin-bottom: 30px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #f4f4f4; }
        .order-box { margin-bottom: 35px; padding: 15px; border: 1px solid #ddd; }
        .empty { color: #666; }
        h3 { margin-bottom: 10px; }
    </style>
</head>
<body>

<h2>Seller Orders</h2>

<?php if ($orders): ?>
    <?php foreach ($orders as $order): ?>
        <div class="order-box">
            <h3>Order <?= htmlspecialchars($order['order_number']) ?></h3>
            <p><strong>Status:</strong> <?= htmlspecialchars($order['order_status']) ?></p>
            <p><strong>Total:</strong> <?= htmlspecialchars($order['total_amount']) ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars($order['created_at']) ?></p>

            <?php
            $itemStmt->execute([$order['id']]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            ?>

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
                        <tr>
                            <td colspan="4" class="empty">No items found for this order.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p class="empty">No orders found.</p>
<?php endif; ?>

</body>
</html>