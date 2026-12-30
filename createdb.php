<?php

$host = "localhost";
$username = "root";
$password = "";

$pdo = new PDO(
    "mysql:host=$host;charset=utf8mb4",
    $username,
    $password
);

$pdo->exec("
CREATE DATABASE IF NOT EXISTS flower_touch
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
");

$pdo->exec("USE flower_touch");


// جدول المستخدمين

$pdo->exec("
CREATE TABLE IF NOT EXISTS users (

    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    account_type ENUM('admin','enduser') NOT NULL DEFAULT 'enduser'

)
");


// جدول المنتجات

$pdo->exec("
CREATE TABLE IF NOT EXISTS products (

    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    remaining DECIMAL(10,2) NOT NULL,
    image VARCHAR(255)

)
");


// إضافة المدير

$stmt = $pdo->prepare(
    "SELECT user_id FROM users WHERE username = ?"
);

$stmt->execute(["admin"]);

if (!$stmt->fetch()) {

    $hash = password_hash("admin123", PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users
        (username,password,account_type)
        VALUES (?,?,?)
    ");

    $stmt->execute([
        "admin",
        $hash,
        "admin"
    ]);

}

?>

<h2>تم إنشاء قاعدة البيانات بنجاح 🌷</h2>

<p>اسم قاعدة البيانات: flower_touch</p>

<p>اسم المدير: admin</p>

<p>كلمة المرور: admin123</p>

<a href="auth_page.php">الانتقال إلى تسجيل الدخول</a>