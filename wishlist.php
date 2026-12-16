<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$user_id = (int)$_SESSION["user_id"];

// Remove wishlist item
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_id"])) {
    $remove_id = (int)$_POST["remove_id"];

    $stmt = $conn->prepare(
        "DELETE FROM wishlist WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $remove_id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: wishlist.php?removed=1");
    exit();
}

// Get wishlist products
$sql = "SELECT w.id AS wishlist_id,
               p.id AS product_id,
               p.name, p.description, p.price,
               p.image, p.stock, p.category
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        WHERE w.user_id = ?
        ORDER BY w.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Wishlist | ElectroCart</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #080b20, #241044);
    color: white;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h1 {
    text-align: center;
    color: #c4b5fd;
    margin-bottom: 30px;
}

.products {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 22px;
}

.card {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    padding: 18px;
    border-radius: 18px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    transition: 0.3s;
}

.card:hover {
    transform: translateY(-6px);
}

.card img {
    width: 100%;
    height: 200px;
    object-fit: contain;
    background: white;
    border-radius: 12px;
}

.card h2 {
    color: #a78bfa;
    font-size: 20px;
}

.price {
    color: #4ade80;
    font-size: 21px;
    font-weight: bold;
}

button, .details {
    display: inline-block;
    padding: 11px 14px;
    margin: 5px 3px;
    border: none;
    border-radius: 8px;
    color: white;
    background: #6d28d9;
    text-decoration: none;
    cursor: pointer;
}

.remove {
    background: #dc2626;
}

button:hover, .details:hover {
    opacity: 0.8;
}

.empty {
    text-align: center;
    padding: 40px;
    background: rgba(255,255,255,0.08);
    border-radius: 15px;
}

.top-link {
    display: inline-block;
    margin-bottom: 20px;
    color: #93c5fd;
    text-decoration: none;
}

@media(max-width: 600px) {
    body {
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="container">

<a class="top-link" href="index.php">← Back to Home</a>

<h1>❤️ My Wishlist</h1>

<?php if (isset($_GET["added"])): ?>
<p>❤️ Product added to your Wishlist!</p>
<?php endif; ?>

<?php if (isset($_GET["removed"])): ?>
<p>Product removed from Wishlist.</p>
<?php endif; ?>

<?php if ($result->num_rows > 0): ?>

<div class="products">

<?php while ($product = $result->fetch_assoc()): ?>

<div class="card">

<img
src="images/<?php echo htmlspecialchars($product["image"]); ?>"
alt="<?php echo htmlspecialchars($product["name"]); ?>"
onerror="this.style.display='none';"
>

<h2><?php echo htmlspecialchars($product["name"]); ?></h2>

<p>
<?php echo htmlspecialchars($product["category"]); ?>
</p>

<p class="price">
₹<?php echo number_format($product["price"], 2); ?>
</p>

<p>
Stock: <?php echo (int)$product["stock"]; ?>
</p>

<a class="details"
href="product_details.php?id=<?php echo (int)$product["product_id"]; ?>">
View Details
</a>

<?php if ((int)$product["stock"] > 0): ?>
<form action="add_to_cart.php" method="POST">
    <input type="hidden" name="product_id"
    value="<?php echo (int)$product["product_id"]; ?>">
    <input type="hidden" name="quantity" value="1">
    <button type="submit">🛒 Add to Cart</button>
</form>
<?php else: ?>
<p>Out of Stock</p>
<?php endif; ?>

<form method="POST">
    <input type="hidden" name="remove_id"
    value="<?php echo (int)$product["wishlist_id"]; ?>">
    <button type="submit" class="remove">Remove ❤️</button>
</form>

</div>

<?php endwhile; ?>

</div>

<?php else: ?>

<div class="empty">
    <h2>Your Wishlist is Empty ❤️</h2>
    <p>Add your favourite electronics products here.</p>
    <a class="details" href="products.php">Explore Products</a>
</div>

<?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
?>