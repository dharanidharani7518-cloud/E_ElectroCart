<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];

$name = trim($_POST["full_name"] ?? "");
$mobile = trim($_POST["mobile"] ?? "");
$address = trim($_POST["address"] ?? "");
$city = trim($_POST["city"] ?? "");
$state = trim($_POST["state"] ?? "");
$pincode = trim($_POST["pincode"] ?? "");

if (
    $name === "" ||
    !preg_match("/^[0-9]{10}$/", $mobile) ||
    $address === "" ||
    $city === "" ||
    $state === "" ||
    !preg_match("/^[0-9]{6}$/", $pincode)
) {
    die("Invalid delivery details. Please go back and check the form.");
}

$shipping_address =
    "Name: $name, Mobile: $mobile, Address: $address, City: $city, State: $state, Pincode: $pincode";

try {
    $conn->begin_transaction();

    // Get user's cart
    $stmt = $conn->prepare(
        "SELECT id FROM cart WHERE user_id = ? LIMIT 1 FOR UPDATE"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$cart) {
        throw new Exception("Your cart is empty.");
    }

    $cart_id = (int)$cart["id"];

    // Get cart items and lock product rows
    $stmt = $conn->prepare(
        "SELECT ci.product_id, ci.quantity,
                p.name, p.price, p.stock
         FROM cart_items ci
         JOIN products p ON ci.product_id = p.id
         WHERE ci.cart_id = ?
         FOR UPDATE"
    );
    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    $subtotal = 0;

    while ($row = $result->fetch_assoc()) {
        $quantity = (int)$row["quantity"];
        $stock = (int)$row["stock"];

        if ($quantity < 1 || $quantity > $stock) {
            throw new Exception(
                "Insufficient stock for " . $row["name"]
            );
        }

        $subtotal += (float)$row["price"] * $quantity;
        $items[] = $row;
    }
    $stmt->close();

    if (empty($items)) {
        throw new Exception("Your cart is empty.");
    }

    // Validate coupon again on the server
    $discount_percent = 0;
    $coupon_code = $_SESSION["applied_coupon"] ?? "";

    if ($coupon_code !== "") {
        $stmt = $conn->prepare(
            "SELECT discount_percent
             FROM coupons
             WHERE coupon_code = ?
             AND status = 'Active'
             AND expiry_date >= CURDATE()
             LIMIT 1"
        );
        $stmt->bind_param("s", $coupon_code);
        $stmt->execute();
        $coupon = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($coupon) {
            $discount_percent = (int)$coupon["discount_percent"];

            if ($discount_percent < 1 || $discount_percent > 90) {
                $discount_percent = 0;
            }
        } else {
            throw new Exception("Coupon is invalid or expired. Please return to checkout.");
        }
    }

    $discount_amount = round(
        $subtotal * $discount_percent / 100,
        2
    );

    $total = round($subtotal - $discount_amount, 2);

    // Create order
    $payment_method = "COD";
    $payment_status = "Pending";
    $order_status = "Placed";

    $stmt = $conn->prepare(
        "INSERT INTO orders
         (user_id, total_amount, payment_method, payment_status,
          order_status, shipping_address)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "idssss",
        $user_id,
        $total,
        $payment_method,
        $payment_status,
        $order_status,
        $shipping_address
    );

    $stmt->execute();
    $order_id = $conn->insert_id;
    $stmt->close();

    // Insert order items and update stock
    $item_stmt = $conn->prepare(
        "INSERT INTO order_items
         (order_id, product_id, product_name, quantity, price)
         VALUES (?, ?, ?, ?, ?)"
    );

    $stock_stmt = $conn->prepare(
        "UPDATE products
         SET stock = stock - ?
         WHERE id = ? AND stock >= ?"
    );

    foreach ($items as $item) {
        $product_id = (int)$item["product_id"];
        $product_name = $item["name"];
        $quantity = (int)$item["quantity"];
        $price = (float)$item["price"];

        $item_stmt->bind_param(
            "iisid",
            $order_id,
            $product_id,
            $product_name,
            $quantity,
            $price
        );
        $item_stmt->execute();

        $stock_stmt->bind_param(
            "iii",
            $quantity,
            $product_id,
            $quantity
        );
        $stock_stmt->execute();

        if ($stock_stmt->affected_rows !== 1) {
            throw new Exception("Product stock changed. Please try again.");
        }
    }

    $item_stmt->close();
    $stock_stmt->close();

    // Clear cart
    $stmt = $conn->prepare(
        "DELETE FROM cart_items WHERE cart_id = ?"
    );
    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    unset(
        $_SESSION["applied_coupon"],
        $_SESSION["coupon_discount"],
        $_SESSION["coupon_message"]
    );

    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Successful | ElectroCart</title>
    <style>
    body {
        margin: 0;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: Arial, sans-serif;
        color: white;
        background: linear-gradient(135deg,#080b1c,#171039,#071b35);
        padding: 20px;
    }
    .box {
        max-width: 500px;
        width: 100%;
        text-align: center;
        padding: 40px 25px;
        border-radius: 20px;
        background: rgba(255,255,255,.08);
        border: 1px solid #55558a;
        box-shadow: 0 15px 40px rgba(0,0,0,.4);
    }
    h1 { color: #70f0bd; }
    .amount { font-size: 25px; color: #70f0bd; }
    a {
        display: inline-block;
        margin: 10px;
        padding: 13px 20px;
        border-radius: 9px;
        background: linear-gradient(90deg,#6554ff,#168cff);
        color: white;
        text-decoration: none;
    }
    </style>
    </head>
    <body>
    <div class="box">
        <h1>✓ Order Placed Successfully!</h1>
        <p>Thank you for shopping with ElectroCart.</p>
        <p>Order ID: <strong>#<?= $order_id ?></strong></p>
        <p class="amount">₹<?= number_format($total, 2) ?></p>
        <p>Payment: Cash on Delivery</p>
        <p>Order Status: Placed</p>
        <a href="my_orders.php">My Orders</a>
        <a href="products.php">Continue Shopping</a>
    </div>
    </body>
    </html>

    <?php

} catch (Throwable $e) {
    $conn->rollback();

    echo "<h2>Order could not be placed</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo '<a href="checkout.php">Go Back to Checkout</a>';
}
?>