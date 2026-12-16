<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

// Search
$search = trim($_GET["search"] ?? "");

// Category filter
$category = trim($_GET["category"] ?? "");

// Sorting
$sort = $_GET["sort"] ?? "latest";

$allowedSorts = [
    "latest" => "id DESC",
    "price_low" => "price ASC",
    "price_high" => "price DESC",
    "name" => "name ASC"
];

$orderBy = $allowedSorts[$sort] ?? "id DESC";

// SQL query
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = "";

// Search condition
if ($search !== "") {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $types .= "ss";
}

// Category condition
if ($category !== "") {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY " . $orderBy;

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Query preparation failed.");
}

if (!empty($params)) {
    $bindParams = [$types];

    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }

    call_user_func_array([$stmt, "bind_param"], $bindParams);
}

$stmt->execute();
$result = $stmt->get_result();

// Get available categories
$categoryResult = $conn->query(
    "SELECT DISTINCT category FROM products
     WHERE category IS NOT NULL AND category != ''
     ORDER BY category ASC"
);

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>All Products | ElectroCart</title>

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
        radial-gradient(circle at 10% 15%, #25104d, transparent 35%),
        radial-gradient(circle at 90% 75%, #102e62, transparent 35%),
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
    gap: 18px;

    background: rgba(10, 10, 30, 0.9);
    backdrop-filter: blur(15px);

    border-bottom: 1px solid #40366e;
    box-shadow: 0 8px 25px rgba(0,0,0,0.4);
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
    text-decoration: none;
    color: white;
    transition: 0.3s;
}

nav a:hover {
    color: #38bdf8;
}

/* PAGE TITLE */

.page-title {
    padding: 45px 6% 25px;
}

.page-title h1 {
    font-size: 36px;
    margin-bottom: 12px;
}

.page-title p {
    color: #b8b5df;
}

/* FILTER AREA */

.filter-area {
    margin: 10px 6% 35px;
    padding: 25px;

    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;

    background: linear-gradient(145deg, #211b43, #10182e);
    border: 1px solid #494078;
    border-radius: 18px;

    box-shadow: 0 12px 30px rgba(0,0,0,0.4);
}

.filter-area input,
.filter-area select {
    padding: 13px 15px;
    border-radius: 10px;
    border: 1px solid #51478b;
    background: #100f28;
    color: white;
    outline: none;
    min-width: 180px;
}

.filter-area input {
    flex: 1;
}

.filter-area button {
    padding: 13px 22px;
    border: none;
    border-radius: 10px;
    color: white;
    font-weight: bold;
    cursor: pointer;

    background: linear-gradient(135deg, #743cff, #168cff);
}

.reset-btn {
    color: #c4b5fd;
    text-decoration: none;
    padding: 10px;
}

/* PRODUCTS */

.products-section {
    padding: 0 6% 60px;
}

.products-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 25px;
}

.products-heading h2 {
    font-size: 27px;
}

.products-heading p {
    color: #a5b4fc;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 28px;
}

.product-card {
    background: linear-gradient(145deg, #211b43, #10182e);
    border: 1px solid #423b72;
    border-radius: 20px;
    overflow: hidden;

    box-shadow: 0 12px 30px rgba(0,0,0,0.45);
    transition: 0.35s;
}

.product-card:hover {
    transform: translateY(-9px);
    border-color: #818cf8;
    box-shadow: 0 20px 35px rgba(69,91,255,0.3);
}

.product-image {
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

.category-label {
    display: inline-block;
    background: #31245c;
    color: #c4b5fd;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    margin-bottom: 12px;
}

.product-info h3 {
    font-size: 19px;
    margin-bottom: 10px;
}

.description {
    color: #c4b5fd;
    font-size: 14px;
    line-height: 1.5;
    min-height: 42px;
}

.price {
    font-size: 24px;
    font-weight: bold;
    color: #67e8f9;
    margin: 15px 0;
}

.stock {
    color: #a5b4fc;
    font-size: 13px;
    margin-bottom: 12px;
}

.view-btn {
    display: block;
    text-align: center;
    text-decoration: none;
    color: white;
    padding: 13px;
    border-radius: 10px;
    background: linear-gradient(135deg, #743cff, #168cff);
    transition: 0.3s;
}

.view-btn:hover {
    opacity: 0.85;
}

/* EMPTY MESSAGE */

.empty-box {
    padding: 50px 20px;
    text-align: center;
    background: #17132f;
    border: 1px solid #494078;
    border-radius: 18px;
    grid-column: 1 / -1;
}

.empty-box h2 {
    margin-bottom: 12px;
}

.empty-box p {
    color: #b8b5df;
}

footer {
    text-align: center;
    padding: 30px;
    background: #09091b;
    border-top: 1px solid #37305f;
    color: #a5b4fc;
}

/* MOBILE */

@media(max-width: 650px) {

    header {
        justify-content: center;
    }

    nav {
        justify-content: center;
    }

    .page-title h1 {
        font-size: 28px;
    }

    .filter-area {
        margin: 10px 4% 30px;
    }

    .filter-area input,
    .filter-area select,
    .filter-area button {
        width: 100%;
    }

    .products-section {
        padding-left: 4%;
        padding-right: 4%;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .product-image {
        height: 155px;
    }

    .product-info {
        padding: 12px;
    }

    .product-info h3 {
        font-size: 15px;
    }

    .description {
        font-size: 12px;
    }

    .price {
        font-size: 19px;
    }
}

@media(max-width: 380px) {
    .product-grid {
        grid-template-columns: 1fr;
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

        <?php if (($_SESSION["role"] ?? "") === "admin") { ?>
            <a href="admin.php">Admin</a>
        <?php } ?>

        <a href="logout.php">Logout</a>
    </nav>

</header>

<section class="page-title">
    <h1>Explore Our Products</h1>
    <p>Find your favourite electronics at ElectroCart.</p>
</section>

<!-- SEARCH AND FILTER -->

<form method="GET" action="products.php" class="filter-area">

    <input
        type="text"
        name="search"
        placeholder="Search products..."
        value="<?php echo clean($search); ?>"
    >

    <select name="category">

        <option value="">All Categories</option>

        <?php if ($categoryResult) { ?>

            <?php while ($cat = $categoryResult->fetch_assoc()) { ?>

                <option
                    value="<?php echo clean($cat["category"]); ?>"
                    <?php echo ($category === $cat["category"]) ? "selected" : ""; ?>
                >
                    <?php echo clean($cat["category"]); ?>
                </option>

            <?php } ?>

        <?php } ?>

    </select>

    <select name="sort">

        <option value="latest" <?php echo $sort === "latest" ? "selected" : ""; ?>>
            Latest Products
        </option>

        <option value="price_low" <?php echo $sort === "price_low" ? "selected" : ""; ?>>
            Price: Low to High
        </option>

        <option value="price_high" <?php echo $sort === "price_high" ? "selected" : ""; ?>>
            Price: High to Low
        </option>

        <option value="name" <?php echo $sort === "name" ? "selected" : ""; ?>>
            Name: A to Z
        </option>

    </select>

    <button type="submit">Apply Filter</button>

    <a href="products.php" class="reset-btn">Reset</a>

</form>

<!-- PRODUCT LIST -->

<section class="products-section">

    <div class="products-heading">
        <h2>All Products</h2>

        <p>
            <?php echo $result->num_rows; ?> Products Found
        </p>
    </div>

    <div class="product-grid">

        <?php if ($result->num_rows > 0) { ?>

            <?php while ($product = $result->fetch_assoc()) { ?>

                <div class="product-card">

                    <div class="product-image">

                        <?php if (!empty($product["image"])) { ?>

                            <img
                                src="images/<?php echo clean($product["image"]); ?>"
                                alt="<?php echo clean($product["name"]); ?>"
                            >

                        <?php } else { ?>

                            <img
                                src="https://placehold.co/400x300/eeeeee/333333?text=No+Image"
                                alt="No Product Image"
                            >

                        <?php } ?>

                    </div>

                    <div class="product-info">

                        <span class="category-label">
                            <?php echo clean($product["category"]); ?>
                        </span>

                        <h3>
                            <?php echo clean($product["name"]); ?>
                        </h3>

                        <p class="description">
                            <?php echo clean($product["description"]); ?>
                        </p>

                        <div class="price">
                            ₹<?php echo number_format((float)$product["price"], 2); ?>
                        </div>

                        <p class="stock">
                            Stock Available: <?php echo (int)$product["stock"]; ?>
                        </p>

                        <a href="product_details.php?id=<?php echo (int)$product["id"]; ?>" class="view-btn">
    View Details
</a>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="empty-box">
                <h2>No Products Found 😕</h2>
                <p>Try another search or select a different category.</p>
            </div>

        <?php } ?>

    </div>

</section>

<footer>
    <h3>ElectroCart</h3>
    <p>Your Favourite Electronics Shopping Destination</p>
    <p>© 2026 ElectroCart. All Rights Reserved.</p>
</footer>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>