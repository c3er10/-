<?php

session_start();

include "db.php";

if (!isset($_SESSION["user_id"]) ||
    $_SESSION["account_type"] != "admin") {

    header("Location: course_page.php");
    exit;

}

$page = $_GET["page"] ?? "products";


// حذف منتج

if (isset($_GET["delete_id"])) {

    $stmt = $pdo->prepare(
        "SELECT image FROM products WHERE product_id=?"
    );

    $stmt->execute([$_GET["delete_id"]]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product && $product["image"] &&
        is_file("uploads/" . basename($product["image"]))) {

        unlink("uploads/" . basename($product["image"]));

    }

    $stmt = $pdo->prepare(
        "DELETE FROM products WHERE product_id=?"
    );

    $stmt->execute([$_GET["delete_id"]]);

    header("Location: formCRUD.php");
    exit;

}


// إضافة أو تعديل منتج

if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_POST["save_product"])) {

    $name = trim($_POST["product_name"]);

    $price = (float)$_POST["price"];

    $discount = (float)$_POST["discount"];

    if ($price < 0 || $discount < 0 || $discount > $price) {
        die("يرجى التأكد من السعر والخصم");
    }

    $remaining = $price - $discount;

    $image = $_POST["old_image"] ?? "";


    if (isset($_FILES["image"]) &&
        $_FILES["image"]["error"] == 0) {

        $extension = strtolower(
            pathinfo(
                $_FILES["image"]["name"],
                PATHINFO_EXTENSION
            )
        );

        $allowed = ["jpg","jpeg","png","webp"];

        if (!in_array($extension,$allowed) ||
            $_FILES["image"]["size"] > 2*1024*1024) {

            die("الصورة غير مقبولة");

        }

        $image = uniqid("flower_") . "." . $extension;

        if (!move_uploaded_file(
            $_FILES["image"]["tmp_name"],
            "uploads/" . $image
        )) {

            die("تعذر رفع الصورة");

        }

    }


    if (!empty($_POST["edit_id"])) {

        $stmt = $pdo->prepare("
            UPDATE products SET
            product_name=?,
            price=?,
            discount=?,
            remaining=?,
            image=?
            WHERE product_id=?
        ");

        $stmt->execute([
            $name,
            $price,
            $discount,
            $remaining,
            $image,
            $_POST["edit_id"]
        ]);

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO products
            (product_name,price,discount,remaining,image)
            VALUES (?,?,?,?,?)
        ");

        $stmt->execute([
            $name,
            $price,
            $discount,
            $remaining,
            $image
        ]);

    }

    header("Location: formCRUD.php");
    exit;

}


// إضافة مستخدم

if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_POST["add_user"])) {

    $username = trim($_POST["username"]);

    $password = $_POST["password"];

    $type = $_POST["account_type"];

    if (!in_array($type, ["admin","enduser"])) {
        die("نوع الحساب غير صحيح");
    }

    $hash = password_hash($password,PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users
        (username,password,account_type)
        VALUES (?,?,?)
    ");

    $stmt->execute([$username,$hash,$type]);

    header("Location: formCRUD.php?page=users");
    exit;

}


// تحديث نوع المستخدم

if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_POST["save_user"])) {

    $id = $_POST["user_id"];

    $type = $_POST["account_type"];

    if (!in_array($type, ["admin","enduser"])) {
        die("نوع الحساب غير صحيح");
    }

    if ($id == $_SESSION["user_id"] && $type != "admin") {
        die("لا يمكن تغيير صلاحية المدير الحالي");
    }

    $stmt = $pdo->prepare("
        UPDATE users SET account_type=?
        WHERE user_id=?
    ");

    $stmt->execute([$type,$id]);

    header("Location: formCRUD.php?page=users");
    exit;

}


// حذف مستخدم

if (isset($_GET["delete_user"])) {

    $id = (int)$_GET["delete_user"];

    if ($id == $_SESSION["user_id"]) {
        die("لا يمكن حذف الحساب المستخدم حالياً");
    }
    $stmt = $pdo->prepare(
        "DELETE FROM users WHERE user_id=?"
    );

    $stmt->execute([$id]);

    header("Location: formCRUD.php?page=users");
    exit;

}


// جلب المنتجات

$products = $pdo->query(
    "SELECT * FROM products ORDER BY product_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);


// جلب المستخدمين

$users = $pdo->query(
    "SELECT * FROM users ORDER BY user_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);


// بيانات التعديل

$edit = null;

if (isset($_GET["edit_id"])) {

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE product_id=?"
    );

    $stmt->execute([$_GET["edit_id"]]);

    $edit = $stmt->fetch(PDO::FETCH_ASSOC);

}

?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<title>إدارة Flower Touch</title>

<style>

body {
    background:#f4f8f1;
    font-family:Arial;
    padding:20px;
}

.box {
    background:white;
    padding:20px;
    margin:20px auto;
    max-width:950px;
    border-radius:12px;
}

input,select {
    padding:10px;
    margin:8px;
    border:1px solid #9cbea2;
    border-radius:6px;
}

button,.btn {
    background:#51845c;
    color:white;
    padding:10px 18px;
    border:none;
    border-radius:6px;
    text-decoration:none;
    cursor:pointer;
}

table {
    width:100%;
    background:white;
    border-collapse:collapse;
}

td,th {
    padding:12px;
    border:1px solid #ccc;
    text-align:center;
}

th {
    background:#51845c;
    color:white;
}

img {
    width:65px;
    height:65px;
    object-fit:contain;
}

</style>

</head>

<body>


<div class="box">

<h2>🌷 لوحة تحكم Flower Touch</h2>

<a class="btn" href="course_page.php">الرئيسية</a>

<a class="btn" href="formCRUD.php">المنتجات</a>

<a class="btn" href="formCRUD.php?page=users">المستخدمون</a>

<a class="btn" href="auth_page.php?logout=1">تسجيل خروج</a>

</div>


<?php if ($page == "products") { ?>


<div class="box">

<h2>إضافة منتج</h2>

<form method="POST" enctype="multipart/form-data">

<input type="hidden"
name="edit_id"
value="<?php echo $edit["product_id"] ?? ""; ?>">

<input type="hidden"
name="old_image"
value="<?php echo htmlspecialchars($edit["image"] ?? ""); ?>">

<br>

<input type="text"
name="product_name"
placeholder="اسم المنتج"
value="<?php echo htmlspecialchars($edit["product_name"] ?? ""); ?>"
required>

<br>

<input type="number"
step="0.01"
name="price"
placeholder="سعر المنتج"
value="<?php echo $edit["price"] ?? ""; ?>"
required>

<br>

<input type="number"
step="0.01"
name="discount"
placeholder="قيمة الخصم"
value="<?php echo $edit["discount"] ?? "0"; ?>"
required>

<br>

<label>صورة المنتج:</label>

<input type="file"
name="image"
accept=".jpg,.jpeg,.png,.webp">

<br>

<button type="submit" name="save_product">

<?php echo $edit ? "تحديث المنتج" : "حفظ المنتج"; ?>

</button>

</form>

</div>


<div class="box">

<h2>واجهة المنتجات</h2>

<table>

<tr>

<th>الصورة</th>

<th>اسم المنتج</th>

<th>السعر</th>

<th>الخصم</th>

<th>المبلغ المتبقي</th>

<th>الإجراءات</th>

</tr>

<?php foreach ($products as $p) { ?>

<tr>

<td>

<?php if ($p["image"]) { ?>

<img src="uploads/<?php echo htmlspecialchars($p["image"]); ?>">

<?php } ?>

</td>

<td><?php echo htmlspecialchars($p["product_name"]); ?></td>

<td><?php echo $p["price"]; ?></td>

<td><?php echo $p["discount"]; ?></td>

<td><?php echo $p["remaining"]; ?></td>

<td>

<a href="?edit_id=<?php echo $p["product_id"]; ?>">
تعديل
</a>

|

<a href="?delete_id=<?php echo $p["product_id"]; ?>"
onclick="return confirm('هل تريد حذف المنتج؟')">

حذف

</a>

</td>

</tr>

<?php } ?>

</table>

</div>


<?php } else { ?>


<div class="box">

<h2>إدارة المستخدمين</h2>

<h3>إضافة مستخدم جديد</h3>

<form method="POST">

<input type="text"
name="username"
placeholder="اسم المستخدم"
required>

<input type="password"
name="password"
placeholder="كلمة المرور"
required>

<select name="account_type">

<option value="admin">admin</option>

<option value="enduser">enduser</option>

</select>

<button type="submit" name="add_user">
حفظ المستخدم
</button>

</form>

</div>


<div class="box">

<h2>المستخدمون المسجلون</h2>
<table>

<tr>

<th>اسم المستخدم</th>

<th>نوع الحساب</th>

<th>تعديل الصلاحية</th>

<th>حذف</th>

</tr>

<?php foreach ($users as $u) { ?>

<tr>

<td>
<?php echo htmlspecialchars($u["username"]); ?>
</td>

<td>
<?php echo $u["account_type"]; ?>
</td>

<td>

<form method="POST">

<input type="hidden"
name="user_id"
value="<?php echo $u["user_id"]; ?>">

<select name="account_type">

<option value="admin"
<?php if ($u["account_type"]=="admin") echo "selected"; ?>>

admin

</option>

<option value="enduser"
<?php if ($u["account_type"]=="enduser") echo "selected"; ?>>

enduser

</option>

</select>

<button name="save_user">
تحديث
</button>

</form>

</td>

<td>

<?php if ($u["user_id"] != $_SESSION["user_id"]) { ?>

<a href="?page=users&delete_user=<?php echo $u["user_id"]; ?>"
onclick="return confirm('هل تريد حذف المستخدم؟')">

حذف

</a>

<?php } ?>

</td>

</tr>

<?php } ?>

</table>

</div>

<?php } ?>

</body>

</html>