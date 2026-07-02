<?php
session_start();
require_once 'includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$orderNumbers = [];

if (isset($_GET['orders'])) {
    $orderNumbers = array_filter(array_map('trim', explode(',', $_GET['orders'])));
} elseif (isset($_GET['order'])) {
    $orderNumbers = [trim($_GET['order'])];
}

if (empty($orderNumbers)) {
    die("No order information found.");
}

$placeholders = implode(',', array_fill(0, count($orderNumbers), '?'));

$stmt = $pdo->prepare("
    SELECT o.order_number, o.total_amount, o.order_status, o.created_at, s.full_name AS seller_name
    FROM orders o
    LEFT JOIN sellers s ON s.id = o.seller_id
    WHERE o.order_number IN ($placeholders)
    ORDER BY o.created_at DESC
");
$stmt->execute($orderNumbers);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Success</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f7f7f7; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; }
        .card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .title { color: #1e7e34; margin-bottom: 20px; }
        .row { margin-bottom: 8px; }
        .label { font-weight: bold; }
        .status { display: inline-block; padding: 5px 10px; background: #e9f7ef; border-radius: 4px; }
        a { color: #0d6efd; text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <h2 class="title">Checkout Successful</h2>

    <?php foreach ($orders as $order): ?>
        <div class="card">
            <div class="row"><span class="label">Order Number:</span> <?= htmlspecialchars($order['order_number']) ?></div>
            <div class="row"><span class="label">Seller:</span> <?= htmlspecialchars($order['seller_name'] ?? 'Unknown Seller') ?></div>
            <div class="row"><span class="label">Total:</span> <?= htmlspecialchars($order['total_amount']) ?></div>
            <div class="row"><span class="label">Status:</span> <span class="status"><?= htmlspecialchars($order['order_status']) ?></span></div>
            <div class="row"><span class="label">Date:</span> <?= htmlspecialchars($order['created_at']) ?></div>
        </div>
    <?php endforeach; ?>

    <p><a href="index.php">Return to shop</a></p>
</div>
</body>
</html>