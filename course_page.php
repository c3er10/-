<?php

session_start();

include "db.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: auth_page.php");
    exit;

}

$type = $_SESSION["account_type"];

$stmt = $pdo->query(
    "SELECT * FROM products ORDER BY product_id DESC"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<title>Flower Touch Store</title>

<style>

body {
    margin:0;
    background:#f4f8f1;
    font-family:Arial;
}

header {
    background:#51845c;
    color:white;
    text-align:center;
    padding:25px;
}

nav {
    background:white;
    padding:15px;
    text-align:center;
}

nav a {
    display:inline-block;
    background:#51845c;
    color:white;
    padding:12px 18px;
    margin:5px;
    text-decoration:none;
    border-radius:7px;
}

.container {
    width:90%;
    margin:30px auto;
}

.products {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
}

.card {
    background:white;
    padding:15px;
    text-align:center;
    border-radius:12px;
    box-shadow:0 3px 10px #ddd;
}

.card img {
    width:100%;
    height:190px;
    object-fit:contain;
}

.price {
    color:#51845c;
    font-weight:bold;
}

</style>

</head>

<body>

<header>

<h1>🌷 Flower Touch</h1>

<h3>كل وردة تحكي حكاية</h3>

مرحباً:

<?php echo htmlspecialchars($_SESSION["username"]); ?>

</header>


<?php if ($type == "admin") { ?>

<nav>

<a href="formCRUD.php">إضافة وإدارة المنتجات</a>

<a href="formCRUD.php?page=users">إدارة المستخدمين</a>

<a href="course_page.php">عرض المنتجات</a>

<a href="auth_page.php?logout=1">تسجيل خروج</a>

</nav>

<?php } else { ?>

<nav>

<a href="auth_page.php?logout=1">تسجيل خروج</a>

</nav>

<?php } ?>


<div class="container">

<h2>منتجات متجرنا 🌷</h2>

<div class="products">

<?php foreach ($products as $p) { ?>

<div class="card">

<?php if (!empty($p["image"])) { ?>

<img src="uploads/<?php echo htmlspecialchars($p["image"]); ?>">

<?php } ?>

<h3>

<?php echo htmlspecialchars($p["product_name"]); ?>

</h3>

<p class="price">

السعر: <?php echo $p["price"]; ?>

</p>

<p>

الخصم: <?php echo $p["discount"]; ?>

</p>

<p>

المبلغ المتبقي: <?php echo $p["remaining"]; ?>

</p>

</div>

<?php } ?>

</div>

</div>

</body>

</html>