<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int)$_SESSION["user_id"];

$sql = "SELECT id, total_amount, payment_method,
               payment_status, order_status,
               shipping_address, created_at
        FROM orders
        WHERE user_id = ?
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders | ElectroCart</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #080b20, #241044);
    color: white;
}

.container {
    max-width: 950px;
    margin: 30px auto;
}

h1 {
    text-align: center;
    color: #a78bfa;
}

.order {
    background: rgba(255,255,255,0.08);
    padding: 22px;
    margin: 20px 0;
    border-radius: 15px;
    border: 1px solid rgba(255,255,255,0.15);
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
}

h2 { color: #60a5fa; }

.status {
    color: #4ade80;
    font-weight: bold;
}

.amount {
    color: #4ade80;
    font-size: 21px;
    font-weight: bold;
}

a {
    display: inline-block;
    padding: 12px 20px;
    margin-top: 15px;
    color: white;
    background: #6d28d9;
    text-decoration: none;
    border-radius: 8px;
}

.empty {
    text-align: center;
    padding: 30px;
    background: rgba(255,255,255,0.08);
    border-radius: 15px;
}
</style>
</head>

<body>

<div class="container">

<h1>📦 My Orders</h1>

<?php if ($result->num_rows > 0): ?>

    <?php while ($order = $result->fetch_assoc()): ?>

    <div class="order">

        <h2>Order #<?php echo (int)$order["id"]; ?></h2>

        <p class="amount">
            Total: ₹<?php echo number_format($order["total_amount"], 2); ?>
        </p>

        <p>
            Payment:
            <?php echo htmlspecialchars($order["payment_method"]); ?>
        </p>

        <p>
            Payment Status:
            <?php echo htmlspecialchars($order["payment_status"]); ?>
        </p>

        <p>
            Order Status:
            <span class="status">
                <?php echo htmlspecialchars($order["order_status"]); ?>
            </span>
        </p>

        <p>
            Date:
            <?php echo htmlspecialchars($order["created_at"]); ?>
        </p>

        <p>
            Delivery Address:<br>
            <?php echo nl2br(htmlspecialchars($order["shipping_address"])); ?>
        </p>

    </div>

    <?php endwhile; ?>

<?php else: ?>

    <div class="empty">
        <h2>No Orders Found</h2>
        <p>You have not placed any orders yet.</p>
    </div>

<?php endif; ?>

<a href="index.php">← Continue Shopping</a>

</div>

</body>
</html>

<?php
$stmt->close();
?>