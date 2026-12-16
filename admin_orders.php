<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $order_id = (int)($_POST["order_id"] ?? 0);
    $status = $_POST["order_status"] ?? "";

    $allowed = ["Placed", "Processing", "Shipped", "Delivered", "Cancelled"];

    if ($order_id > 0 && in_array($status, $allowed, true)) {
        $stmt = $conn->prepare(
            "UPDATE orders SET order_status = ? WHERE id = ?"
        );
        $stmt->bind_param("si", $status, $order_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: admin_orders.php");
    exit();
}

$sql = "SELECT id, user_id, total_amount, payment_method,
               payment_status, order_status, created_at
        FROM orders ORDER BY id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Orders | ElectroCart</title>

<style>
body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg,#080b20,#241044);
    color: white;
}
.container {
    max-width: 1100px;
    margin: auto;
}
h1 {
    text-align: center;
    color: #a78bfa;
}
.order {
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.15);
    padding: 22px;
    margin: 18px 0;
    border-radius: 15px;
}
select {
    padding: 10px;
    background: #17172d;
    color: white;
    border-radius: 8px;
}
button, a {
    display: inline-block;
    padding: 11px 16px;
    background: #6d28d9;
    color: white;
    border: 0;
    border-radius: 8px;
    text-decoration: none;
    cursor: pointer;
}
button:hover, a:hover {
    background: #2563eb;
}
.amount { color: #4ade80; }
</style>
</head>

<body>
<div class="container">

<h1>📦 Admin Order Management</h1>

<a href="admin.php">← Back to Admin</a>

<?php if ($result && $result->num_rows > 0): ?>

<?php while ($order = $result->fetch_assoc()): ?>

<div class="order">

<h2>Order #<?php echo (int)$order["id"]; ?></h2>

<p>Customer ID: <?php echo (int)$order["user_id"]; ?></p>

<p class="amount">
Total: ₹<?php echo number_format($order["total_amount"], 2); ?>
</p>

<p>Payment: <?php echo htmlspecialchars($order["payment_method"]); ?></p>

<p>Payment Status: <?php echo htmlspecialchars($order["payment_status"]); ?></p>

<p>Date: <?php echo htmlspecialchars($order["created_at"]); ?></p>

<p>Current Status:
<strong><?php echo htmlspecialchars($order["order_status"]); ?></strong>
</p>

<form method="POST">
<input type="hidden" name="order_id"
value="<?php echo (int)$order["id"]; ?>">

<select name="order_status">
<?php
$statuses = ["Placed", "Processing", "Shipped", "Delivered", "Cancelled"];
foreach ($statuses as $status):
?>
<option value="<?php echo $status; ?>"
<?php echo $order["order_status"] === $status ? "selected" : ""; ?>>
<?php echo $status; ?>
</option>
<?php endforeach; ?>
</select>

<button type="submit">Update Status</button>
</form>

</div>

<?php endwhile; ?>

<?php else: ?>
<h2>No Orders Found</h2>
<?php endif; ?>

</div>
</body>
</html>