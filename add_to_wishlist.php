<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: products.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$product_id = (int)($_POST["product_id"] ?? 0);

if ($product_id <= 0) {
    header("Location: products.php");
    exit();
}

// Check whether product exists
$stmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found.");
}

// Add product to wishlist
$stmt = $conn->prepare(
    "INSERT IGNORE INTO wishlist (user_id, product_id)
     VALUES (?, ?)"
);

$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$stmt->close();

header("Location: wishlist.php?added=1");
exit();
?>