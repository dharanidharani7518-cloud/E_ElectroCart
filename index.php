<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$name = htmlspecialchars($_SESSION["name"]);
$role = $_SESSION["role"];

$sql = "SELECT * FROM products ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>ElectroCart | Premium Electronics Store</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    color: white;
    background:
        radial-gradient(circle at 15% 15%, #25104d, transparent 35%),
        radial-gradient(circle at 85% 70%, #102e62, transparent 35%),
        linear-gradient(135deg, #050510, #100d25, #080d20);
    background-attachment: fixed;
}

/* HEADER */

header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 6%;
    background: rgba(10, 10, 30, 0.85);
    backdrop-filter: blur(15px);
    border-bottom: 1px solid #34305e;
    position: sticky;
    top: 0;
    z-index: 100;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 28px;
    font-weight: bold;
    color: #a78bfa;
}

.logo span {
    color: #38bdf8;
}

.search-box {
    display: flex;
    background: #191832;
    border: 1px solid #494078;
    border-radius: 30px;
    overflow: hidden;
}

.search-box input {
    padding: 12px 18px;
    background: transparent;
    color: white;
    border: none;
    outline: none;
    width: 220px;
}

.search-box button {
    padding: 12px 18px;
    background: linear-gradient(135deg, #743cff, #168cff);
    color: white;
    border: none;
    cursor: pointer;
}

nav {
    display: flex;
    gap: 18px;
    flex-wrap: wrap;
}

nav a {
    color: white;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}

nav a:hover {
    color: #38bdf8;
}

/* WELCOME */

.welcome {
    padding: 25px 6%;
    color: #c4b5fd;
}

/* HERO */

.hero {
    margin: 20px 6% 55px;
    min-height: 350px;
    border-radius: 25px;
    padding: 65px 7%;
    display: flex;
    align-items: center;
    background:
        radial-gradient(circle at 80% 20%, #5731a5, transparent 35%),
        linear-gradient(120deg, #17102f, #142b59, #10172f);
    box-shadow: 0 20px 50px rgba(0,0,0,0.5);
    border: 1px solid #51418b;
}

.hero-content {
    max-width: 650px;
}

.hero h1 {
    font-size: clamp(35px, 5vw, 55px);
    margin-bottom: 20px;
    line-height: 1.2;
}

.hero h1 span {
    color: #60a5fa;
}

.hero p {
    color: #d1d5db;
    font-size: 17px;
    line-height: 1.7;
    margin-bottom: 25px;
}

.shop-btn {
    display: inline-block;
    padding: 14px 28px;
    border-radius: 30px;
    color: white;
    text-decoration: none;
    background: linear-gradient(135deg, #803cff, #168cff);
    box-shadow: 0 8px 25px #4220a7;
    transition: 0.3s;
}

.shop-btn:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px #5140dc;
}

/* SECTION */

.section {
    padding: 20px 6% 55px;
}

.section-title {
    font-size: 30px;
    margin-bottom: 10px;
}

.section-subtitle {
    color: #a5b4fc;
    margin-bottom: 30px;
}

/* CATEGORY */

.category-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 25px;
}

.category-card {
    display: block;
    text-decoration: none;
    color: white;
    background: linear-gradient(145deg, #211b43, #10182f);
    border: 1px solid #423b72;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 12px 25px rgba(0,0,0,0.4);
    transition: 0.35s;
}

.category-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 18px 35px rgba(88, 70, 255, 0.3);
    border-color: #818cf8;
}

.category-card img {
    width: 100%;
    height: 190px;
    object-fit: cover;
    display: block;
    transition: 0.4s;
}

.category-card:hover img {
    transform: scale(1.06);
}

.category-info {
    padding: 20px;
    text-align: center;
    position: relative;
    background: #15132e;
}

.category-info h3 {
    font-size: 20px;
    margin-bottom: 8px;
}

.category-info p {
    color: #a5b4fc;
    font-size: 14px;
}

/* PRODUCTS */

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 28px;
}

.product-card {
    background: linear-gradient(145deg, #201b40, #10182e);
    border: 1px solid #423b72;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 12px 30px rgba(0,0,0,0.45);
    transition: 0.35s;
}

.product-card:hover {
    transform: translateY(-9px);
    border-color: #818cf8;
    box-shadow: 0 20px 35px rgba(69, 91, 255, 0.3);
}

.product-image {
    width: 100%;
    height: 250px;
    background: #f5f5f5;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 12px;
    transition: 0.4s;
}

.product-card:hover .product-image img {
    transform: scale(1.08);
}

.product-info {
    padding: 20px;
}

.product-info h3 {
    font-size: 19px;
    margin-bottom: 10px;
}

.product-info p {
    color: #c4b5fd;
    font-size: 14px;
    margin-bottom: 10px;
    line-height: 1.5;
}

.price {
    color: #67e8f9;
    font-size: 23px;
    font-weight: bold;
    margin: 12px 0;
}

.category-label {
    display: inline-block;
    background: #31245c;
    color: #c4b5fd;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    margin-bottom: 12px;
}

.view-btn {
    display: block;
    text-align: center;
    text-decoration: none;
    background: linear-gradient(135deg, #743cff, #168cff);
    color: white;
    padding: 12px;
    border-radius: 10px;
    margin-top: 10px;
    transition: 0.3s;
}

.view-btn:hover {
    opacity: 0.85;
}

/* FOOTER */

footer {
    margin-top: 50px;
    padding: 35px 6%;
    text-align: center;
    background: #09091b;
    border-top: 1px solid #37305f;
    color: #a5b4fc;
}

footer h2 {
    color: #a78bfa;
    margin-bottom: 12px;
}

/* MOBILE */

@media(max-width: 700px) {
    header {
        justify-content: center;
    }

    nav {
        justify-content: center;
    }

    .search-box input {
        width: 170px;
    }

    .hero {
        padding: 40px 25px;
        min-height: 300px;
    }

    .hero h1 {
        font-size: 34px;
    }

    .section-title {
        font-size: 25px;
    }

    .category-grid,
    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .category-card img {
        height: 130px;
    }

    .product-image {
        height: 155px;
    }

    .category-info,
    .product-info {
        padding: 12px;
    }

    .category-info h3,
    .product-info h3 {
        font-size: 15px;
    }

    .product-info p {
        font-size: 12px;
    }
}

@media(max-width: 380px) {
    .category-grid,
    .product-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">Electro<span>Cart</span></div>

    <form class="search-box" action="products.php" method="GET">
        <input type="text" name="search" placeholder="Search electronics...">
        <button type="submit">Search</button>
    </form>

    <nav>
        <a href="index.php">Home</a>
        <a href="products.php">Products</a>
        <a href="cart.php">Cart</a>
        <a href="orders.php">Orders</a>

        <?php if ($role === "admin") { ?>
            <a href="admin.php">Admin Panel</a>
        <?php } ?>

        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="welcome">
    <h3>Welcome back, <?php echo $name; ?> 👋</h3>
</div>

<section class="hero">
    <div class="hero-content">
        <h1>Upgrade Your <span>Digital Life</span></h1>

        <p>
            Discover premium electronics, smart gadgets,
            laptops, headphones and more at ElectroCart.
            Find your favourite technology in one place.
        </p>

        <a href="products.php" class="shop-btn">
            Explore Products →
        </a>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Shop By Category</h2>
    <p class="section-subtitle">
        Explore our latest electronics collections
    </p>

    <div class="category-grid">

        <a href="products.php?category=Mobiles" class="category-card">
            <img src="images/mobile.jpg" alt="Mobiles">
            <div class="category-info">
                <h3>Smartphones</h3>
                <p>Explore latest mobile phones</p>
            </div>
        </a>

        <a href="products.php?category=Laptops" class="category-card">
            <img src="images/laptop.jpg" alt="Laptops">
            <div class="category-info">
                <h3>Laptops</h3>
                <p>Powerful laptops for everyone</p>
            </div>
        </a>

        <a href="products.php?category=Headphones" class="category-card">
            <img src="images/headphones.jpg" alt="Headphones">
            <div class="category-info">
                <h3>Headphones</h3>
                <p>Enjoy premium sound quality</p>
            </div>
        </a>

        <a href="products.php?category=Smart Watches" class="category-card">
            <img src="images/watch.jpg" alt="Smart Watches">
            <div class="category-info">
                <h3>Smart Watches</h3>
                <p>Technology on your wrist</p>
            </div>
        </a>

        <a href="products.php?category=Accessories" class="category-card">
            <img src="images/mouse.jpg" alt="Accessories">
            <div class="category-info">
                <h3>Accessories</h3>
                <p>Useful everyday gadgets</p>
            </div>
        </a>

        <a href="products.php?category=Speakers" class="category-card">
            <img src="images/headphones.jpg" alt="Audio Gadgets">
            <div class="category-info">
                <h3>Audio Gadgets</h3>
                <p>Discover amazing audio products</p>
            </div>
        </a>

    </div>
</section>

<section class="section">
    <h2 class="section-title">Featured Products</h2>
    <p class="section-subtitle">
        Discover our latest products
    </p>

    <div class="product-grid">

        <?php if ($result && $result->num_rows > 0) { ?>

            <?php while ($product = $result->fetch_assoc()) { ?>

                <div class="product-card">

                    <div class="product-image">
                        <?php if (!empty($product["image"])) { ?>
                            <img
                                src="images/<?php echo htmlspecialchars($product["image"]); ?>"
                                alt="<?php echo htmlspecialchars($product["name"]); ?>"
                            >
                        <?php } else { ?>
                            <img
                                src="https://placehold.co/400x300/eeeeee/333333?text=No+Image"
                                alt="No Image"
                            >
                        <?php } ?>
                    </div>

                    <div class="product-info">

                        <span class="category-label">
                            <?php echo htmlspecialchars($product["category"]); ?>
                        </span>

                        <h3>
                            <?php echo htmlspecialchars($product["name"]); ?>
                        </h3>

                        <p>
                            <?php echo htmlspecialchars($product["description"]); ?>
                        </p>

                        <div class="price">
                            ₹<?php echo number_format((float)$product["price"], 2); ?>
                        </div>

                        <p>
                            Stock: <?php echo (int)$product["stock"]; ?>
                        </p>

                        <a href="products.php" class="view-btn">
                            View Products
                        </a>

                    </div>
                </div>

            <?php } ?>

        <?php } else { ?>

            <p>No products available right now.</p>

        <?php } ?>

    </div>
</section>

<footer>
    <h2>ElectroCart</h2>
    <p>Your Favourite Electronics Shopping Destination</p>
    <p>© 2026 ElectroCart. All Rights Reserved.</p>
</footer>

</body>
</html>