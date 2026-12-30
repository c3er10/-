<?php

session_start();

include "db.php";

$msg = "";

if (isset($_GET["logout"])) {

    session_unset();
    session_destroy();

    header("Location: auth_page.php");
    exit;

}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $action = $_POST["action_type"];


    if ($action == "register") {

        $stmt = $pdo->prepare(
            "SELECT user_id FROM users WHERE username = ?"
        );

        $stmt->execute([$username]);

        if ($stmt->fetch()) {

            $msg = "اسم المستخدم موجود مسبقاً";

        } else {

            $hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                INSERT INTO users
                (username,password,account_type)
                VALUES (?,?,?)
            ");

            $stmt->execute([
                $username,
                $hash,
                "enduser"
            ]);

            $msg = "تم إنشاء الحساب بنجاح";

        }

    }


    if ($action == "login") {

        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE username = ?"
        );

        $stmt->execute([$username]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify(
            $password,
            $user["password"]
        )) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["account_type"] = $user["account_type"];

            header("Location: course_page.php");
            exit;

        } else {

            $msg = "بيانات الدخول غير صحيحة";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<title>Flower Touch</title>

<style>

body {
    background:#f4f8f1;
    font-family:Arial;
}

.box {
    width:380px;
    margin:80px auto;
    padding:30px;
    background:white;
    border-radius:15px;
    text-align:center;
    box-shadow:0 3px 15px #ccc;
}

h2 {
    color:#51845c;
}

input {
    width:90%;
    padding:12px;
    margin:10px;
    border:1px solid #9cbea2;
    border-radius:7px;
}

button {
    background:#51845c;
    color:white;
    padding:12px 20px;
    border:none;
    border-radius:7px;
    cursor:pointer;
    margin:5px;
}

.msg {
    color:#d33;
}

</style>

</head>

<body>

<div class="box">

<h2>🌷 Flower Touch</h2>

<h3>مرحباً بك في متجرنا</h3>

<form method="POST">

<input type="text"
name="username"
placeholder="اسم المستخدم"
required>

<input type="password"
name="password"
placeholder="كلمة المرور"
required>

<button type="submit"
name="action_type"
value="login">

تسجيل الدخول

</button>

<button type="submit"
name="action_type"
value="register">

إنشاء حساب

</button>

</form>

<p class="msg">

<?php echo htmlspecialchars($msg); ?>

</p>

</div>

</body>
</html>