<?php
// db.php
$servername = "localhost";
$username = "root";      // ปกติ XAMPP จะเป็น root
$password = "";          // ปกติ XAMPP จะว่างไว้
$dbname = "it_shop_db";

// 1. สร้างการเชื่อมต่อ
$conn = new mysqli($servername, $username, $password, $dbname);

// 2. ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// ใช้ชื่อ Location แทนตัวเลขเพื่อความชัวร์
$conn->query("SET time_zone = 'Asia/Bangkok'");