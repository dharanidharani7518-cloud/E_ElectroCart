<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$product_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$product_id || $product_id < 1) {
    die("Invalid Product ID. <a href='products.php'>Go Back</a>");
}

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    die("Product Not Found. <a href='products.php'>Go Back</a>");
}

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo clean($product["name"]); ?> | ElectroCart</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    color: white;
    min-height: 100vh;

    background:
        radial-gradient(circle at 15% 15%, #25104d, transparent 35%),
        radial-gradient(circle at 85% 75%, #102e62, transparent 35%),
        linear-gradient(135deg, #050510, #100d25, #080d20);

    background-attachment: fixed;
}

/* HEADER */

header {
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;

    background: rgba(10, 10, 30, 0.9);
    backdrop-filter: blur(15px);
    border-bottom: 1px solid #40366e;
}

.logo {
    font-size: 28px;
    font-weight: bold;
    color: #a78bfa;
}

.logo span {
    color: #38bdf8;
}

nav {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

nav a {
    color: white;
    text-decoration: none;
}

nav a:hover {
    color: #38bdf8;
}

/* PAGE */

.container {
    max-width: 1150px;
    margin: 55px auto;
    padding: 0 20px;
}

.back-link {
    display: inline-block;
    color: #a5b4fc;
    text-decoration: none;
    margin-bottom: 25px;
}

/* PRODUCT DETAILS */

.product-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 45px;

    padding: 35px;

    background: linear-gradient(145deg, #211b43, #10182e);
    border: 1px solid #494078;
    border-radius: 25px;

    box-shadow: 0 20px 50px rgba(0,0,0,0.5);
}

/* IMAGE */

.product-image {
    background: #f5f5f5;
    border-radius: 20px;
    min-height: 400px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 400px;
    object-fit: contain;
    padding: 20px;
    transition: 0.4s;
}

.product-image img:hover {
    transform: scale(1.08);
}

/* INFORMATION */

.product-info {
    padding: 15px 5px;
}

.category {
    display: inline-block;
    padding: 9px 17px;
    background: #34245f;
    color: #c4b5fd;
    border-radius: 25px;
    font-size: 13px;
    margin-bottom: 20px;
}

.product-info h1 {
    font-size: 34px;
    margin-bottom: 20px;
    line-height: 1.3;
}

.description {
    color: #c4b5fd;
    line-height: 1.8;
    font-size: 16px;
    margin-bottom: 25px;
}

.price {
    color: #67e8f9;
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 20px;
}

.stock {
    color: #86efac;
    margin-bottom: 25px;
}

.quantity {
    margin-bottom: 25px;
}

.quantity label {
    display: block;
    margin-bottom: 10px;
}

.quantity input {
    width: 100px;
    padding: 12px;
    background: #100f28;
    color: white;
    border: 1px solid #51478b;
    border-radius: 10px;
    font-size: 16px;
}

/* BUTTONS */

.buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.btn {
    padding: 14px 23px;
    border: none;
    border-radius: 12px;
    color: white;
    text-decoration: none;
    font-size: 15px;
    cursor: pointer;
    background: linear-gradient(135deg, #743cff, #168cff);
    box-shadow: 0 8px 20px rgba(80,50,220,0.3);
    transition: 0.3s;
}

.btn:hover {
    transform: translateY(-4px);
}

.secondary-btn {
    background: #302752;
    border: 1px solid #6755a2;
}

/* FOOTER */

footer {
    margin-top: 70px;
    padding: 30px;
    text-align: center;
    background: #09091b;
    border-top: 1px solid #37305f;
    color: #a5b4fc;
}

/* MOBILE */

@media(max-width: 750px) {

    header {
        justify-content: center;
    }

    nav {
        justify-content: center;
    }

    .product-details {
        grid-template-columns: 1fr;
        padding: 18px;
        gap: 20px;
    }

    .product-image {
        min-height: 280px;
    }

    .product-image img {
        height: 280px;
    }

    .product-info h1 {
        font-size: 27px;
    }

    .price {
        font-size: 27px;
    }

    .buttons {
        flex-direction: column;
    }

    .btn {
        text-align: center;
    }
}

</style>
</head>

<body>

<header>

    <div class="logo">
        Electro<span>Cart</span>
    </div>

    <nav>
        <a href="index.php">Home</a>
        <a href="products.php">Products</a>
        <a href="cart.php">Cart</a>
        <a href="orders.php">Orders</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<div class="container">

    <a href="products.php" class="back-link">
        ← Back to Products
    </a>

    <div class="product-details">

        <div class="product-image">

            <?php if (!empty($product["image"])) { ?>

                <img
                    src="images/<?php echo clean($product["image"]); ?>"
                    alt="<?php echo clean($product["name"]); ?>"
                >

            <?php } else { ?>

                <img
                    src="https://placehold.co/500x400/eeeeee/333333?text=No+Image"
                    alt="No Product Image"
                >

            <?php } ?>

        </div>

        <div class="product-info">

            <span class="category">
                <?php echo clean($product["category"]); ?>
            </span>

            <h1>
                <?php echo clean($product["name"]); ?>
            </h1>

            <p class="description">
                <?php echo nl2br(clean($product["description"])); ?>
            </p>

            <div class="price">
                ₹<?php echo number_format((float)$product["price"], 2); ?>
            </div>

            <p class="stock">
                <?php if ((int)$product["stock"] > 0) { ?>
                    ✔ In Stock (<?php echo (int)$product["stock"]; ?> available)
                <?php } else { ?>
                    ✖ Out of Stock
                <?php } ?>
            </p>

            <div class="quantity">

                <label for="quantity">Select Quantity</label>

                <input
                    type="number"
                    id="quantity"
                    value="1"
                    min="1"
                    max="<?php echo max(1, (int)$product["stock"]); ?>"
                    <?php echo (int)$product["stock"] < 1 ? "disabled" : ""; ?>
                >

            </div>

            <div class="buttons">

                <?php if ((int)$product["stock"] > 0) { ?>
<form action="add_to_cart.php" method="POST">
    <input
        type="hidden"
        name="product_id"
        value="<?php echo (int)$product["id"]; ?>"
    >

    <input
        type="hidden"
        name="quantity"
        id="cart_quantity"
        value="1"
    >

    <button type="submit" class="btn">
        🛒 Add to Cart
    </button>
</form>
<form action="add_to_wishlist.php" method="POST">
    <input
        type="hidden"
        name="product_id"
        value="<?php echo (int)$product['id']; ?>"
    >

    <button type="submit" class="btn">
        ❤️ Add to Wishlist
    </button>
</form>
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
                    

                <?php } else { ?>

                    <button class="btn" disabled>
                        Out of Stock
                    </button>

                <?php } ?>

                <a href="products.php" class="btn secondary-btn">
                    Continue Shopping
                </a>

            </div>

        </div>

    </div>

</div>

<footer>
    <h3>ElectroCart</h3>
    <p>Your Favourite Electronics Shopping Destination</p>
    <p>© 2026 ElectroCart. All Rights Reserved.</p>
</footer>

<script>
function addToCart() {
    alert("Add to Cart feature will be connected in the next step!");
}
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>