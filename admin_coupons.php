<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $code = strtoupper(trim($_POST["coupon_code"] ?? ""));
    $discount = (int)($_POST["discount_percent"] ?? 0);
    $expiry = $_POST["expiry_date"] ?? "";

    if (
        !preg_match("/^[A-Z0-9_-]{3,50}$/", $code) ||
        $discount < 1 || $discount > 90 ||
        $expiry === "" || $expiry < date("Y-m-d")
    ) {
        $message = "Please enter valid coupon details.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO coupons
            (coupon_code, discount_percent, expiry_date)
            VALUES (?, ?, ?)"
        );

        $stmt->bind_param("sis", $code, $discount, $expiry);

        if ($stmt->execute()) {
            $message = "Coupon created successfully!";
        } else {
            $message = "Coupon code already exists or could not be saved.";
        }

        $stmt->close();
    }
}

$result = $conn->query(
    "SELECT * FROM coupons ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Coupons | ElectroCart</title>

<style>
body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg,#080b20,#241044);
    color: white;
}
.container {
    max-width: 850px;
    margin: auto;
}
h1 {
    color: #a78bfa;
    text-align: center;
}
.box {
    background: rgba(255,255,255,.08);
    padding: 25px;
    margin: 20px 0;
    border-radius: 15px;
}
input {
    width: 100%;
    padding: 13px;
    margin: 10px 0 18px;
    box-sizing: border-box;
    border-radius: 8px;
    border: 1px solid #555;
    background: #17172d;
    color: white;
}
button, a {
    padding: 12px 18px;
    background: #6d28d9;
    color: white;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    cursor: pointer;
}
.coupon {
    padding: 15px;
    margin: 12px 0;
    background: #241044;
    border-radius: 10px;
}
</style>
</head>

<body>
<div class="container">

<h1>🎟️ Admin Coupon Management</h1>

<a href="admin.php">← Back to Admin</a>

<div class="box">

<h2>Create New Coupon</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

<label>Coupon Code</label>
<input type="text" name="coupon_code"
placeholder="Example: SAVE10" required>

<label>Discount Percentage</label>
<input type="number" name="discount_percent"
min="1" max="90" required>

<label>Expiry Date</label>
<input type="date" name="expiry_date"
min="<?php echo date('Y-m-d'); ?>" required>

<button type="submit">Create Coupon</button>

</form>
</div>

<div class="box">

<h2>Available Coupons</h2>

<?php while ($coupon = $result->fetch_assoc()): ?>

<div class="coupon">

<h3><?php echo htmlspecialchars($coupon["coupon_code"]); ?></h3>

<p>Discount:
<?php echo (int)$coupon["discount_percent"]; ?>%</p>

<p>Expiry:
<?php echo htmlspecialchars($coupon["expiry_date"]); ?></p>

<p>Status:
<?php echo htmlspecialchars($coupon["status"]); ?></p>

</div>

<?php endwhile; ?>

</div>
</div>
</body>
</html>