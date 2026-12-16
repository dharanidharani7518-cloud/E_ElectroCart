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
$rating = (int)($_POST["rating"] ?? 0);
$review = trim($_POST["review"] ?? "");

if ($product_id <= 0 || $rating < 1 || $rating > 5 || $review === "") {
    die("Please enter a valid rating and review.");
}

// Check product exists
$stmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found.");
}

// Save review
$stmt = $conn->prepare(
    "INSERT INTO reviews (user_id, product_id, rating, review)
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param("iiis", $user_id, $product_id, $rating, $review);
$stmt->execute();
$stmt->close();

header("Location: product_details.php?id=" . $product_id . "&review=success");
exit();
?>