<?php
session_start();
require_once 'db.php';

// 1. ตั้งค่า Timezone ให้เป็นไทย (สำคัญมาก)
date_default_timezone_set('Asia/Bangkok');

// 2. ตรวจสอบว่ามีการส่งค่าแบบ POST มาจริงหรือไม่
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location: index.php');
    exit();
}

// 3. ตรวจสอบสิทธิ์และการ Login
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('กรุณาเข้าสู่ระบบก่อนสั่งซื้อ'); window.location='login.php';</script>";
    exit();
}

// 4. ตรวจสอบว่ามีของในตะกร้าไหม
if (empty($_SESSION['cart'])) {
    echo "<script>alert('ไม่มีสินค้าในตะกร้า'); window.location='index.php';</script>";
    exit();
}

// --- เริ่มต้นกระบวนการบันทึก ---
$u_id = $_SESSION['user_id'];
$name = $_POST['cus_name'];
$phone = $_POST['cus_phone'];
$address = $_POST['cus_address'];
$now = date('Y-m-d H:i:s'); // เวลาปัจจุบัน (ไทย)

// เชื่อมต่อ Timezone MySQL ให้ตรงกัน (ป้องกันเวลาใน Database เพี้ยน)
$conn->query("SET time_zone = '+07:00'");

// เปิด Transaction (เริ่มการทำงานแบบมัดรวม ถ้าพังจุดไหนให้ยกเลิกทั้งหมด)
$conn->begin_transaction();

try {
    // ---------------------------------------------------------
    // STEP 1: คำนวณราคารวมใหม่ที่ฝั่ง Server (ป้องกันการ Hack ราคา)
    // ---------------------------------------------------------
    $total_price = 0;
    $product_ids = array_keys($_SESSION['cart']);
    
    $db_products = []; // เก็บราคาจริงจาก DB

    if (!empty($product_ids)) {
        // สร้าง ? ตามจำนวนสินค้า เช่น (?,?,?)
        $ids_placeholder = implode(',', array_fill(0, count($product_ids), '?'));
        $types = str_repeat('i', count($product_ids));
        
        $stmt_price = $conn->prepare("SELECT id, price FROM products WHERE id IN ($ids_placeholder)");
        $stmt_price->bind_param($types, ...$product_ids);
        $stmt_price->execute();
        $result_price = $stmt_price->get_result();
        
        while ($row = $result_price->fetch_assoc()) {
            $db_products[$row['id']] = $row['price'];
        }
        $stmt_price->close();
        
        // Loop คำนวณยอดรวม
        foreach ($_SESSION['cart'] as $p_id => $qty) {
            if (isset($db_products[$p_id])) {
                $total_price += $db_products[$p_id] * $qty;
            }
        }
    }

    // ---------------------------------------------------------
    // STEP 2: บันทึกข้อมูลลงตาราง orders
    // ---------------------------------------------------------
    $sql_order = "INSERT INTO orders (user_id, cus_name, cus_address, cus_phone, total_price, status, order_date, created_at) 
                  VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)";
    
    $stmt = $conn->prepare($sql_order);
    
    // แก้ไข Type Binding:
    // i = int (user_id)
    // s = string (name)
    // s = string (address)
    // s = string (phone)
    // d = double (total_price) **แก้จาก i เป็น d เพื่อรองรับทศนิยม**
    // s = string (order_date)
    // s = string (created_at)
    $stmt->bind_param("isssdss", $u_id, $name, $address, $phone, $total_price, $now, $now);
    
    if (!$stmt->execute()) {
        throw new Exception("Error saving order: " . $stmt->error);
    }
    
    $order_id = $conn->insert_id; // ได้เลข Order ID ล่าสุด
    $stmt->close();

    // ---------------------------------------------------------
    // STEP 3: บันทึกรายละเอียดสินค้า (Order Details)
    // ---------------------------------------------------------
    $sql_detail = "INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
    $stmt_detail = $conn->prepare($sql_detail);

    foreach ($_SESSION['cart'] as $p_id => $qty) {
        if (isset($db_products[$p_id])) {
            $price_per_item = $db_products[$p_id];
            // i, i, i, d (ราคาเป็นทศนิยมได้)
            $stmt_detail->bind_param("iiid", $order_id, $p_id, $qty, $price_per_item);
            $stmt_detail->execute();
        }
    }
    $stmt_detail->close();

    // ---------------------------------------------------------
    // STEP 4: สำเร็จ! ยืนยันข้อมูลและเคลียร์ตะกร้า
    // ---------------------------------------------------------
    $conn->commit(); // ยืนยันการบันทึก (Commit Transaction)
    unset($_SESSION['cart']); // ล้างตะกร้า
    
    // ส่งไปหน้า Payment
    echo "<script>
            alert('บันทึกคำสั่งซื้อสำเร็จ! รหัสสั่งซื้อ: #$order_id'); 
            window.location='payment.php?id=$order_id';
          </script>";

} catch (Exception $e) {
    $conn->rollback(); // ยกเลิกข้อมูลทั้งหมดถ้ามี error (Rollback Transaction)
    
    // แสดง Error
    echo "<script>alert('เกิดข้อผิดพลาด: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
}

$conn->close();
?>