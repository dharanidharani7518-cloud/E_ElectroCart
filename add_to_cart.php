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
$product_id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);

if (!$product_id || !$quantity || $quantity < 1) {
    die("Invalid product or quantity. <a href='products.php'>Go Back</a>");
}

// Check product and stock
$stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found. <a href='products.php'>Go Back</a>");
}

if ($quantity > (int)$product["stock"]) {
    die("Not enough stock available. <a href='products.php'>Go Back</a>");
}

// Find or create user's cart
$stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($cart) {
    $cart_id = (int)$cart["id"];
} else {
    $stmt = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
    $stmt->bind_param("i", $user_id);

    if (!$stmt->execute()) {
        die("Unable to create cart.");
    }

    $cart_id = $conn->insert_id;
    $stmt->close();
}

// Check whether product is already in cart
$stmt = $conn->prepare(
    "SELECT id, quantity FROM cart_items
     WHERE cart_id = ? AND product_id = ?"
);
$stmt->bind_param("ii", $cart_id, $product_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    $new_quantity = (int)$existing["quantity"] + $quantity;

    if ($new_quantity > (int)$product["stock"]) {
        die("Requested quantity exceeds available stock. <a href='products.php'>Go Back</a>");
    }

    $stmt = $conn->prepare(
        "UPDATE cart_items SET quantity = ? WHERE id = ?"
    );
    $item_id = (int)$existing["id"];
    $stmt->bind_param("ii", $new_quantity, $item_id);
} else {
    $stmt = $conn->prepare(
        "INSERT INTO cart_items (cart_id, product_id, quantity)
         VALUES (?, ?, ?)"
    );
    $stmt->bind_param("iii", $cart_id, $product_id, $quantity);
}

if (!$stmt->execute()) {
    die("Unable to add product to cart.");
}

$stmt->close();

header("Location: cart.php?added=1");
exit();
?>