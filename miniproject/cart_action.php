<?php
session_start();

// 1. รับค่าและ Sanitize (Security: แปลงเป็นตัวเลขทันทีเพื่อกัน Injection)
$p_id = isset($_GET['p_id']) ? (int)$_GET['p_id'] : 0;
$act  = isset($_GET['act']) ? $_GET['act'] : 'error';
$qty  = isset($_GET['qty']) ? (int)$_GET['qty'] : 1; // รับค่าจำนวน (ค่าเริ่มต้น 1)

// ตรวจสอบว่ามีตะกร้าหรือยัง
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// --- Case 1: เพิ่มสินค้า (Add) ---
// รองรับทั้งการกดปุ่ม + (เพิ่มทีละ 1) และการใส่จำนวนจากหน้า Product Detail
if ($act == 'add' && $p_id > 0) {
    if (isset($_SESSION['cart'][$p_id])) {
        // มีของเดิมอยู่แล้ว -> บวกเพิ่มตามจำนวนที่ส่งมา
        $_SESSION['cart'][$p_id] += $qty;
    } else {
        // ยังไม่มีของ -> เพิ่มใหม่ตามจำนวนที่ส่งมา
        $_SESSION['cart'][$p_id] = $qty;
    }
}

// --- Case 2: ลดจำนวนสินค้า (Decrease) ---
// สำหรับปุ่มลบ (-) ในหน้าตะกร้า
if ($act == 'decrease' && $p_id > 0) {
    if (isset($_SESSION['cart'][$p_id])) {
        $_SESSION['cart'][$p_id]--; // ลดลง 1
        
        // ถ้าลดแล้วเหลือ 0 หรือน้อยกว่า ให้ลบสินค้านั้นทิ้งเลย
        if ($_SESSION['cart'][$p_id] <= 0) {
            unset($_SESSION['cart'][$p_id]);
        }
    }
}

// --- Case 3: ลบสินค้าออก (Delete) ---
// สำหรับปุ่ม Remove
if ($act == 'delete' && $p_id > 0) {
    unset($_SESSION['cart'][$p_id]);
}

// --- Case 4: อัปเดตแบบ Mass Update (เผื่อใช้ในอนาคต) ---
// เช่น กดปุ่ม "Update Cart" ทีเดียวหลายรายการ
if ($act == 'update' && isset($_POST['amount'])) {
    foreach ($_POST['amount'] as $p_id => $amount) {
        $amount = (int)$amount;
        if ($amount > 0) {
            $_SESSION['cart'][$p_id] = $amount;
        } else {
            unset($_SESSION['cart'][$p_id]); // ถ้าแก้เป็น 0 ให้ลบ
        }
    }
}

// ดีดกลับไปหน้าตะกร้าเสมอ
header("Location: cart.php");
exit();
?>