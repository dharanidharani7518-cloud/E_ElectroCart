<?php
session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: index.php");
    exit();
}

$totalProducts = 0;
$totalOrders = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM products");

if ($result) {
    $totalProducts = $result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM orders");

if ($result) {
    $totalOrders = $result->fetch_assoc()["total"];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
}
header {
    background: #172554;
    color: white;
    padding: 20px;
    text-align: center;
}
.container {
    padding: 30px;
    text-align: center;
}
.cards {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 20px;
}
.card {
    background: white;
    padding: 25px;
    width: 220px;
    border-radius: 12px;
    box-shadow: 0 3px 10px #ccc;
}
a {
    display: inline-block;
    background: #2563eb;
    color: white;
    padding: 10px 18px;
    text-decoration: none;
    border-radius: 6px;
}
</style>
</head>

<body>

<header>
    <h1>Admin Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></p>
</header>

<div class="container">

    <h2>Store Management</h2>

    <div class="cards">

        <div class="card">
            <h3>Total Products</h3>
            <h2><?php echo $totalProducts; ?></h2>
            <a href="add_product.php">Add Product</a>
        </div>

        <div class="card">
            <h3>Total Orders</h3>
            <h2><?php echo $totalOrders; ?></h2>
            <a href="orders.php">View Orders</a>
        </div>

        <div class="card">
            <h3>Manage Products</h3>
            <p>View and manage products</p>
            <a href="products.php">Manage</a>
        </div>

    </div>

    <br><br>
    <a href="index.php">Back to Home</a>

</div>

</body>
</html>