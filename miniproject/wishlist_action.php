<?php
session_start();
require_once 'db.php';

// เช็คว่า Login หรือยัง
if (!isset($_SESSION['user_id'])) {
    echo 'auth_error';
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_GET['p_id']) ? (int)$_GET['p_id'] : 0;

if ($product_id > 0) {
    // เช็คว่ามีอยู่แล้วไหม
    $check = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check->bind_param("ii", $user_id, $product_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // มีแล้ว -> ลบออก
        $del = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $del->bind_param("ii", $user_id, $product_id);
        $del->execute();
        echo 'removed';
    } else {
        // ยังไม่มี -> เพิ่ม
        $add = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $add->bind_param("ii", $user_id, $product_id);
        $add->execute();
        echo 'added';
    }
}
?>