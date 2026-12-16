<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$message = "";

// Apply or remove coupon
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["apply_coupon"])) {
    $coupon_code = strtoupper(trim($_POST["coupon_code"] ?? ""));

    if ($coupon_code === "") {
        $message = "Please enter a coupon code.";
    } else {
        $stmt = $conn->prepare(
            "SELECT coupon_code, discount_percent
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
            $_SESSION["applied_coupon"] = $coupon["coupon_code"];
            $_SESSION["coupon_discount"] = (int)$coupon["discount_percent"];
            $_SESSION["coupon_message"] = "Coupon applied successfully!";
        } else {
            unset($_SESSION["applied_coupon"], $_SESSION["coupon_discount"]);
            $_SESSION["coupon_message"] = "Invalid, expired or inactive coupon.";
        }
    }

    header("Location: checkout.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_coupon"])) {
    unset($_SESSION["applied_coupon"], $_SESSION["coupon_discount"]);
    $_SESSION["coupon_message"] = "Coupon removed.";
    header("Location: checkout.php");
    exit();
}

if (isset($_SESSION["coupon_message"])) {
    $message = $_SESSION["coupon_message"];
    unset($_SESSION["coupon_message"]);
}

// Get user's cart
$stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cart) {
    header("Location: products.php");
    exit();
}

$cart_id = (int)$cart["id"];

// Get cart products
$stmt = $conn->prepare(
    "SELECT ci.quantity, p.id, p.name, p.price, p.image, p.stock
     FROM cart_items ci
     JOIN products p ON ci.product_id = p.id
     WHERE ci.cart_id = ?"
);
$stmt->bind_param("i", $cart_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$subtotal = 0;

while ($row = $result->fetch_assoc()) {
    $items[] = $row;
    $subtotal += (float)$row["price"] * (int)$row["quantity"];
}
$stmt->close();

if (empty($items)) {
    unset($_SESSION["applied_coupon"], $_SESSION["coupon_discount"]);
    header("Location: products.php");
    exit();
}

// Recheck coupon before displaying discount
$discount_percent = 0;
$applied_coupon = "";

if (!empty($_SESSION["applied_coupon"])) {
    $code = $_SESSION["applied_coupon"];

    $stmt = $conn->prepare(
        "SELECT coupon_code, discount_percent
         FROM coupons
         WHERE coupon_code = ?
         AND status = 'Active'
         AND expiry_date >= CURDATE()
         LIMIT 1"
    );
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $valid_coupon = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($valid_coupon) {
        $applied_coupon = $valid_coupon["coupon_code"];
        $discount_percent = (int)$valid_coupon["discount_percent"];
    } else {
        unset($_SESSION["applied_coupon"], $_SESSION["coupon_discount"]);
    }
}

$discount_amount = round($subtotal * $discount_percent / 100, 2);
$total = round($subtotal - $discount_amount, 2);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout | ElectroCart</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #080b1c, #171039, #071b35);
    color: white;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h1 {
    text-align: center;
    color: #8b9cff;
    margin-bottom: 30px;
}

.layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

.card {
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(139,156,255,0.25);
    border-radius: 18px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.35);
}

h2 {
    color: #9caeff;
    margin-top: 0;
}

.product {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px solid #45436a;
}

.product img {
    width: 75px;
    height: 75px;
    object-fit: contain;
    background: white;
    border-radius: 10px;
}

.product-info {
    flex: 1;
}

.product-info p {
    color: #c4c8e8;
    margin: 6px 0;
}

input, textarea {
    width: 100%;
    padding: 13px;
    margin: 8px 0 15px;
    border: 1px solid #56558a;
    border-radius: 9px;
    background: #11152e;
    color: white;
    font-size: 15px;
}

textarea {
    min-height: 90px;
    resize: vertical;
}

button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(90deg, #6554ff, #168cff);
    color: white;
    font-weight: bold;
    font-size: 15px;
    cursor: pointer;
    margin-top: 8px;
}

button:hover {
    opacity: 0.88;
}

.remove-btn {
    background: #a83254;
}

.coupon-row {
    display: flex;
    gap: 8px;
    align-items: center;
}

.coupon-row input {
    flex: 1;
    min-width: 0;
}

.coupon-row button {
    width: 110px;
    margin-top: -7px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin: 16px 0;
    color: #d9dcf5;
}

.grand-total {
    border-top: 1px solid #56558a;
    padding-top: 17px;
    font-size: 21px;
    font-weight: bold;
    color: #7df5c5;
}

.message {
    text-align: center;
    color: #7df5c5;
    margin-bottom: 18px;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #a8baff;
    text-decoration: none;
}

@media(max-width: 750px) {
    .layout {
        grid-template-columns: 1fr;
    }
    body {
        padding: 15px;
    }
}
</style>
</head>

<body>
<div class="container">

<a class="back" href="cart.php">← Back to Cart</a>

<h1>ElectroCart Checkout</h1>

<?php if ($message !== ""): ?>
    <p class="message">
        <?= htmlspecialchars($message) ?>
    </p>
<?php endif; ?>

<div class="layout">

<!-- Order Summary -->
<div class="card">
<h2>Order Summary</h2>

<?php foreach ($items as $item): ?>
<div class="product">
    <img
        src="images/<?= htmlspecialchars($item["image"]) ?>"
        alt="Product"
        onerror="this.style.display='none'"
    >

    <div class="product-info">
        <strong><?= htmlspecialchars($item["name"]) ?></strong>
        <p>Quantity: <?= (int)$item["quantity"] ?></p>
        <p>₹<?= number_format($item["price"] * $item["quantity"], 2) ?></p>
    </div>
</div>
<?php endforeach; ?>

<h2 style="margin-top:25px;">Coupon Code</h2>

<?php if ($applied_coupon !== ""): ?>
    <p style="color:#7df5c5;">
        Applied: <?= htmlspecialchars($applied_coupon) ?>
        (<?= $discount_percent ?>% OFF)
    </p>

    <form method="POST">
        <button type="submit" name="remove_coupon" class="remove-btn">
            Remove Coupon
        </button>
    </form>
<?php else: ?>
    <form method="POST">
        <div class="coupon-row">
            <input
                type="text"
                name="coupon_code"
                placeholder="Enter coupon code"
                required
            >
            <button type="submit" name="apply_coupon">Apply</button>
        </div>
    </form>
<?php endif; ?>

<div class="summary-row">
    <span>Subtotal</span>
    <span>₹<?= number_format($subtotal, 2) ?></span>
</div>

<div class="summary-row">
    <span>Discount</span>
    <span style="color:#7df5c5;">
        - ₹<?= number_format($discount_amount, 2) ?>
    </span>
</div>

<div class="summary-row grand-total">
    <span>Total</span>
    <span>₹<?= number_format($total, 2) ?></span>
</div>

<p style="color:#bfc6e8;">Payment Method: Cash on Delivery</p>
</div>

<!-- Delivery Details -->
<div class="card">
<h2>Delivery Address</h2>

<form action="place_order.php" method="POST">

<label>Full Name</label>
<input type="text" name="full_name" placeholder="Enter your full name" required>

<label>Mobile Number</label>
<input
    type="tel"
    name="mobile"
    placeholder="10 digit mobile number"
    pattern="[0-9]{10}"
    maxlength="10"
    required
>

<label>Full Address</label>
<textarea name="address" placeholder="Enter your full address" required></textarea>

<label>City</label>
<input type="text" name="city" placeholder="Enter city" required>

<label>State</label>
<input type="text" name="state" placeholder="Enter state" required>

<label>Pincode</label>
<input
    type="text"
    name="pincode"
    placeholder="6 digit pincode"
    pattern="[0-9]{6}"
    maxlength="6"
    required
>

<button type="submit">
    Place Order - ₹<?= number_format($total, 2) ?>
</button>

</form>
</div>

</div>
</div>
</body>
</html>