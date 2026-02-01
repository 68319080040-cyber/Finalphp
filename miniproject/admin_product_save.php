<?php
session_start();
require_once 'db.php';

// Check Admin (ถ้ามีไฟล์ตรวจสอบสิทธิ์แยก ให้เปิดใช้บรรทัดนี้)
// require_once 'admin_check.php'; 

// ตรวจสอบว่า Admin Login หรือยัง (Double Check เพื่อความชัวร์)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// --- Config การอัปโหลด ---
$allowed_exts = ['jpg', 'jpeg', 'png', 'webp']; // อนุญาตแค่นามสกุลรูปภาพ
$max_size = 5 * 1024 * 1024; // จำกัดขนาดไฟล์ 5MB
$base_upload_path = 'image/'; 

// Map โฟลเดอร์ปลายทาง
$category_folders = [
    'mouse' => 'mouse/', 
    'keyboard' => 'keyboard/', 
    'headphone' => 'headphone/',
    'monitor' => 'monitor/', 
    'controller' => 'controller/'
];

// รับค่า Action
$action = $_REQUEST['action'] ?? $_REQUEST['act'] ?? '';

// รับและล้างค่าข้อมูล (Sanitize)
$id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
$name = trim($_POST['name'] ?? '');
$type = trim($_POST['type'] ?? '');
$price = floatval($_POST['price'] ?? 0);
$amount = intval($_POST['amount'] ?? 0);
$detail = trim($_POST['detail'] ?? '');

// ฟังก์ชันสำหรับตรวจสอบและอัปโหลดรูป
function uploadImage($file, $type, $category_folders, $allowed_exts, $base_upload_path) {
    if ($file['error'] == 0) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // 1. เช็คนามสกุลไฟล์
        if (!in_array($ext, $allowed_exts)) {
            echo "<script>alert('❌ อนุญาตเฉพาะไฟล์รูปภาพ (JPG, PNG, WEBP) เท่านั้น'); window.history.back();</script>";
            exit();
        }

        // 2. ตั้งชื่อไฟล์ใหม่ (Unique) ป้องกันชื่อซ้ำ
        $new_name = uniqid("IMG_") . '.' . $ext;
        
        // 3. กำหนดโฟลเดอร์ปลายทาง
        $sub_folder = isset($category_folders[$type]) ? $category_folders[$type] : '';
        $target_dir = $base_upload_path . $sub_folder;
        
        // สร้างโฟลเดอร์ถ้ายังไม่มี
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

        if (move_uploaded_file($file['tmp_name'], $target_dir . $new_name)) {
            return $new_name; // ส่งชื่อไฟล์กลับไปบันทึก
        }
    }
    return null; // อัปโหลดไม่สำเร็จ หรือไม่ได้เลือกไฟล์
}

// ฟังก์ชันลบรูปเก่า (Garbage Collection)
function deleteOldImage($conn, $id, $base_upload_path, $category_folders) {
    $sql = "SELECT image, type FROM products WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row && !empty($row['image'])) {
        $sub_folder = isset($category_folders[$row['type']]) ? $category_folders[$row['type']] : '';
        $file_path = $base_upload_path . $sub_folder . $row['image'];
        
        if (file_exists($file_path)) {
            unlink($file_path); // ลบไฟล์ทิ้ง
        }
    }
}


// ==========================================
// 1. INSERT (เพิ่มสินค้า)
// ==========================================
if ($action == 'insert') {
    $image_name = "";
    
    // จัดการรูปภาพ
    if (isset($_FILES['upload_image'])) {
        $uploaded = uploadImage($_FILES['upload_image'], $type, $category_folders, $allowed_exts, $base_upload_path);
        if ($uploaded) {
            $image_name = $uploaded;
        }
    }

    // ใช้ Prepared Statement (ปลอดภัย 100%)
    $sql = "INSERT INTO products (name, type, price, detail, amount, image) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    // s=string, d=double(float), i=integer
    mysqli_stmt_bind_param($stmt, "ssdsis", $name, $type, $price, $detail, $amount, $image_name);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('✅ เพิ่มสินค้าเรียบร้อยแล้ว'); window.location='admin_product.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// ==========================================
// 2. UPDATE (แก้ไขสินค้า)
// ==========================================
elseif ($action == 'update') {
    
    // เช็คว่ามีการอัปโหลดรูปใหม่ไหม
    if (isset($_FILES['upload_image']) && $_FILES['upload_image']['error'] == 0) {
        
        // 1. ลบรูปเก่าก่อน (สำคัญ! เพื่อไม่ให้ไฟล์ขยะล้น Server)
        deleteOldImage($conn, $id, $base_upload_path, $category_folders);

        // 2. อัปรูปใหม่
        $new_image = uploadImage($_FILES['upload_image'], $type, $category_folders, $allowed_exts, $base_upload_path);

        // SQL แบบอัปเดตรูปด้วย
        $sql = "UPDATE products SET name=?, type=?, price=?, detail=?, amount=?, image=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssdsisi", $name, $type, $price, $detail, $amount, $new_image, $id);

    } else {
        // SQL แบบไม่อัปเดตรูป (ใช้รูปเดิม)
        $sql = "UPDATE products SET name=?, type=?, price=?, detail=?, amount=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssdsii", $name, $type, $price, $detail, $amount, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('✅ แก้ไขข้อมูลสำเร็จ'); window.location='admin_product.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// ==========================================
// 3. DELETE (ลบสินค้า)
// ==========================================
elseif ($action == 'del') {
    if ($id > 0) {
        // 1. ลบรูปภาพออกจากโฟลเดอร์ก่อน
        deleteOldImage($conn, $id, $base_upload_path, $category_folders);

        // 2. ลบข้อมูลจาก Database
        $sql = "DELETE FROM products WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('🗑️ ลบสินค้าเรียบร้อย'); window.location='admin_product.php';</script>";
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    } else {
        echo "<script>alert('❌ ID ไม่ถูกต้อง'); window.location='admin_product.php';</script>";
    }
}

mysqli_close($conn);
?>