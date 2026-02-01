<?php
session_start();
require_once 'db.php';

// ปิด Error reporting สำหรับ Production (ถ้าจะเช็คบั๊กให้แก้เป็น 1)
error_reporting(E_ALL);
ini_set('display_errors', 0); 

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'])) {
    // ป้องกัน SQL Injection
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $pay_date = mysqli_real_escape_string($conn, $_POST['pay_date']); 
    
    // 1. ตรวจสอบว่าเลือกไฟล์รูปหรือยัง
    if (!isset($_FILES['slip_image']) || $_FILES['slip_image']['error'] !== UPLOAD_ERR_OK) {
        die("<script>alert('กรุณาเลือกรูปสลิปเพื่อยืนยันการชำระเงินครับ'); window.history.back();</script>");
    }

    $file = $_FILES['slip_image'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = array("jpg", "jpeg", "png", "webp");
    
    // ตรวจสอบนามสกุลไฟล์
    if (!in_array($ext, $allowed)) {
        die("<script>alert('ขออภัย! อนุญาตเฉพาะไฟล์ภาพ .jpg, .png, .webp เท่านั้น'); window.history.back();</script>");
    }

    // ตั้งชื่อไฟล์ใหม่: กันชื่อซ้ำและดูเป็นระเบียบ
    $new_name = "slip_" . $order_id . "_" . date('Ymd_His') . "." . $ext;
    
    // 2. จัดการโฟลเดอร์เก็บรูป (กูแนะนำให้แยกเก็บใน image/slips จะได้ไม่ปนกับรูปสินค้า)
    $upload_dir = 'image/slips/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $target = $upload_dir . $new_name;

    // 3. ย้ายไฟล์รูปไปเก็บใน Server
    if (move_uploaded_file($file['tmp_name'], $target)) {
        
        // 4. อัปเดต DB: เปลี่ยนสถานะเป็น 'waiting' และบันทึกข้อมูล
        $sql = "UPDATE orders SET 
                status = 'waiting', 
                slip_image = '$new_name', 
                pay_date = '$pay_date' 
                WHERE id = '$order_id'";

        if (mysqli_query($conn, $sql)) {
            echo "<script>
                    alert('✅ แจ้งชำระเงินเรียบร้อย! ขอบคุณที่ใช้บริการ SIRIT SHOP\\nออเดอร์ #$order_id กำลังรอการตรวจสอบ');
                    window.location='index.php'; 
                  </script>";
        } else {
            // ลบไฟล์ทิ้งถ้าอัปเดต DB ไม่สำเร็จ (Rollback ไฟล์)
            unlink($target);
            echo "Error DB: " . mysqli_error($conn);
        }
    } else {
        echo "❌ อัปโหลดรูปไม่สำเร็จ! กรุณาตรวจสอบโฟลเดอร์ $upload_dir ว่าเขียนไฟล์ได้หรือไม่ (Permission 777)";
    }
} else {
    header("Location: history.php");
    exit();
}
?>