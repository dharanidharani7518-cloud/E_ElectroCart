<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$message = "";

// Find user's cart
$stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart = $stmt->get_result()->fetch_assoc();
$stmt->close();

$cart_id = $cart ? (int)$cart["id"] : 0;

// Update or remove cart item
if ($_SERVER["REQUEST_METHOD"] === "POST" && $cart_id > 0) {

    if (isset($_POST["update"])) {
        $item_id = (int)($_POST["item_id"] ?? 0);
        $quantity = (int)($_POST["quantity"] ?? 1);

        if ($quantity < 1) {
            $message = "Quantity must be at least 1.";
        } else {
            $stmt = $conn->prepare(
                "SELECT ci.product_id, p.stock
                 FROM cart_items ci
                 JOIN products p ON ci.product_id = p.id
                 WHERE ci.id = ? AND ci.cart_id = ?"
            );
            $stmt->bind_param("ii", $item_id, $cart_id);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$item) {
                $message = "Cart item not found.";
            } elseif ($quantity > (int)$item["stock"]) {
                $message = "Only " . (int)$item["stock"] . " items are available.";
            } else {
                $stmt = $conn->prepare(
                    "UPDATE cart_items SET quantity = ?
                     WHERE id = ? AND cart_id = ?"
                );
                $stmt->bind_param("iii", $quantity, $item_id, $cart_id);
                $stmt->execute();
                $stmt->close();

                header("Location: cart.php");
                exit();
            }
        }
    }

    if (isset($_POST["remove"])) {
        $item_id = (int)($_POST["item_id"] ?? 0);

        $stmt = $conn->prepare(
            "DELETE FROM cart_items WHERE id = ? AND cart_id = ?"
        );
        $stmt->bind_param("ii", $item_id, $cart_id);
        $stmt->execute();
        $stmt->close();

        header("Location: cart.php");
        exit();
    }
}

// Get cart products
$items = [];
$subtotal = 0;
$total_items = 0;

if ($cart_id > 0) {
    $stmt = $conn->prepare(
        "SELECT ci.id AS item_id, ci.quantity,
                p.id AS product_id, p.name, p.price,
                p.image, p.category, p.stock
         FROM cart_items ci
         JOIN products p ON ci.product_id = p.id
         WHERE ci.cart_id = ?
         ORDER BY ci.id DESC"
    );

    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
        $subtotal += (float)$row["price"] * (int)$row["quantity"];
        $total_items += (int)$row["quantity"];
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Cart | ElectroCart</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #080b1c, #171039, #071b35);
    color: white;
    min-height: 100vh;
}

nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding: 20px 5%;
    background: rgba(0,0,0,0.35);
    border-bottom: 1px solid #34345e;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    color: #63baff;
}

nav a {
    color: white;
    text-decoration: none;
    margin: 0 8px;
    font-size: 14px;
}

nav a:hover {
    color: #63baff;
}

.container {
    width: 92%;
    max-width: 1150px;
    margin: 35px auto;
}

h1 {
    color: #8ca8ff;
    margin-bottom: 30px;
}

.cart-layout {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 25px;
}

.card {
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(130,150,255,0.25);
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.35);
}

.cart-item {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 20px 0;
    border-bottom: 1px solid #414263;
}

.cart-item img {
    width: 140px;
    height: 140px;
    object-fit: contain;
    background: white;
    border-radius: 12px;
    padding: 8px;
}

.details {
    flex: 1;
}

.details h3 {
    margin-top: 0;
    color: #ffffff;
}

.category {
    color: #aebeff;
    font-size: 14px;
}

.price {
    color: #65e6e1;
    font-size: 20px;
    font-weight: bold;
}

.quantity-form {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.quantity-form input {
    width: 65px;
    padding: 10px;
    border-radius: 7px;
    border: 1px solid #555;
    background: #11152e;
    color: white;
}

button, .checkout-btn, .continue-btn {
    border: none;
    padding: 11px 16px;
    border-radius: 8px;
    color: white;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.update-btn {
    background: #168cff;
}

.remove-btn {
    background: #e04762;
}

.checkout-btn {
    background: linear-gradient(90deg, #6554ff, #168cff);
    width: 100%;
    text-align: center;
    padding: 15px;
    margin-top: 18px;
    font-size: 16px;
}

.continue-btn {
    background: #168cff;
    margin-top: 12px;
}

.summary h2 {
    color: #9caeff;
    margin-top: 0;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin: 18px 0;
    color: #d5dcf5;
}

.total {
    border-top: 1px solid #555;
    padding-top: 18px;
    color: #63e6e1;
    font-size: 21px;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 45px 15px;
}

.empty h2 {
    color: #9caeff;
}

.message {
    color: #ffcf70;
    margin-bottom: 15px;
}

footer {
    text-align: center;
    color: #9caeff;
    padding: 30px 10px;
    margin-top: 45px;
}

@media(max-width: 750px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }

    .cart-item {
        align-items: flex-start;
    }

    .cart-item img {
        width: 100px;
        height: 110px;
    }
}

@media(max-width: 430px) {
    nav {
        justify-content: center;
    }

    .cart-item {
        flex-direction: column;
    }
}
</style>
</head>

<body>

<nav>
    <div class="logo">ElectroCart</div>

    <div>
        <a href="index.php">Home</a>
        <a href="products.php">Products</a>
        <a href="cart.php">My Cart</a>
        <a href="my_orders.php">Orders</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">

<h1>🛒 My Shopping Cart</h1>

<?php if ($message !== ""): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if (empty($items)): ?>

    <div class="card empty">
        <h2>Your Cart is Empty!</h2>
        <p>Add some electronics products to continue shopping.</p>
        <a href="products.php" class="continue-btn">Explore Products</a>
    </div>

<?php else: ?>

<div class="cart-layout">

    <div class="card">

        <?php foreach ($items as $item): ?>

        <div class="cart-item">

            <img
                src="images/<?= htmlspecialchars($item["image"] ?? "") ?>"
                alt="<?= htmlspecialchars($item["name"]) ?>"
                onerror="this.style.display='none'"
            >

            <div class="details">

                <h3><?= htmlspecialchars($item["name"]) ?></h3>

                <p class="category">
                    Category: <?= htmlspecialchars($item["category"] ?? "Electronics") ?>
                </p>

                <p class="price">
                    ₹<?= number_format((float)$item["price"], 2) ?>
                </p>

                <p>
                    Subtotal:
                    ₹<?= number_format(
                        (float)$item["price"] * (int)$item["quantity"], 2
                    ) ?>
                </p>

                <p>
                    Available Stock: <?= (int)$item["stock"] ?>
                </p>

                <div class="quantity-form">

                    <form method="POST" class="quantity-form">

                        <input type="hidden" name="item_id"
                               value="<?= (int)$item["item_id"] ?>">

                        <input type="number" name="quantity"
                               value="<?= (int)$item["quantity"] ?>"
                               min="1"
                               max="<?= (int)$item["stock"] ?>"
                               required>

                        <button type="submit" name="update"
                                class="update-btn">
                            Update
                        </button>

                    </form>

                    <form method="POST">
                        <input type="hidden" name="item_id"
                               value="<?= (int)$item["item_id"] ?>">

                        <button type="submit" name="remove"
                                class="remove-btn"
                                onclick="return confirm('Remove this product?')">
                            Remove
                        </button>
                    </form>

                </div>

            </div>

        </div>

        <?php endforeach; ?>

    </div>

    <div class="card summary">

        <h2>Order Summary</h2>

        <div class="summary-row">
            <span>Total Items</span>
            <span><?= $total_items ?></span>
        </div>

        <div class="summary-row">
            <span>Subtotal</span>
            <span>₹<?= number_format($subtotal, 2) ?></span>
        </div>

        <div class="summary-row">
            <span>Delivery</span>
            <span>Calculated at checkout</span>
        </div>

        <div class="summary-row total">
            <span>Total</span>
            <span>₹<?= number_format($subtotal, 2) ?></span>
        </div>

        <a href="checkout.php" class="checkout-btn">
            Proceed to Checkout →
        </a>

        <a href="products.php" class="continue-btn">
            Continue Shopping
        </a>

    </div>

</div>

<?php endif; ?>

</div>

<footer>
    <strong>ElectroCart</strong><br>
    Your Favourite Electronics Shopping Destination<br>
    © 2026 ElectroCart. All Rights Reserved.
</footer>

</body>
</html>