<?php
session_start();
require_once "config/database.php";

// Admin check
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"]);
    $description = trim($_POST["description"]);
    $price = $_POST["price"];
    $image = trim($_POST["image"]);
    $stock = $_POST["stock"];
    $category = trim($_POST["category"]);

    if ($name !== "" && $price !== "" && $category !== "") {

        $sql = "INSERT INTO products
                (name, description, price, image, stock, category)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssdsis",
            $name,
            $description,
            $price,
            $image,
            
            $stock,
            $category
        );

        if ($stmt->execute()) {
            $message = "Product Added Successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }

        $stmt->close();

    } else {
        $message = "Please fill all required fields.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Product - E-Commerce</title>
</head>
<body>

<h2>Add New Product</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <label>Product Name</label><br>
    <input type="text" name="name" required><br><br>

    <label>Description</label><br>
    <textarea name="description"></textarea><br><br>

    <label>Price</label><br>
    <input type="number" name="price" step="0.01" min="0" required><br><br>

    <label>Image Path (Optional)</label><br>
    <input type="text" name="image"><br><br>

    <label>Stock</label><br>
    <input type="number" name="stock" min="0" value="0"><br><br>

    <label>Category</label><br>
    <input type="text" name="category" required><br><br>

    <button type="submit">Add Product</button>

</form>

<br>
<a href="admin.php">Back to Admin Dashboard</a>

</body>
</html>