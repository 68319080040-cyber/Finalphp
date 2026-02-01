<?php
session_start();
require_once 'db.php';

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ตรวจสอบว่ามีค่าส่งมาครบถ้วน
if (isset($_POST['order_id']) && isset($_POST['status'])) {
    
    $id = intval($_POST['order_id']); // แปลงเป็นตัวเลขทันทีเพื่อความปลอดภัย
    $new_status = $_POST['status'];

    // 1. Whitelist Check: อนุญาตเฉพาะสถานะที่กำหนดเท่านั้น
    $allowed_status = ['waiting', 'paid', 'cancelled', 'sent'];
    if (!in_array($new_status, $allowed_status)) {
        echo "<script>alert('❌ สถานะไม่ถูกต้อง'); history.back();</script>";
        exit();
    }

    // เริ่มระบบ Transaction (สำคัญมาก! เพื่อความถูกต้องของข้อมูล)
    mysqli_begin_transaction($conn);

    try {
        // 2. ตรวจสอบสถานะเดิมก่อน
        $sql_check = "SELECT status FROM orders WHERE id = ?";
        $stmt_check = mysqli_prepare($conn, $sql_check);
        mysqli_stmt_bind_param($stmt_check, "i", $id);
        mysqli_stmt_execute($stmt_check);
        $res_check = mysqli_stmt_get_result($stmt_check);
        $row = mysqli_fetch_assoc($res_check);
        $old_status = $row['status'];

        // --- Logic คืนสต็อก (Restock) ---
        // ถ้าเปลี่ยนเป็น 'cancelled' และสถานะเดิมไม่ใช่ 'cancelled' -> ต้องคืนของเข้าคลัง
        if ($new_status == 'cancelled' && $old_status != 'cancelled') {
            
            // ดึงรายการสินค้าในออเดอร์นี้มาทั้งหมด
            $sql_items = "SELECT product_id, qty FROM order_details WHERE order_id = ?";
            $stmt_items = mysqli_prepare($conn, $sql_items);
            mysqli_stmt_bind_param($stmt_items, "i", $id);
            mysqli_stmt_execute($stmt_items);
            $res_items = mysqli_stmt_get_result($stmt_items);

            // วนลูปคืนสินค้าทีละชิ้น
            while ($item = mysqli_fetch_assoc($res_items)) {
                $p_id = $item['product_id'];
                $qty = $item['qty'];

                // คืนค่า amount ในตาราง products
                $sql_restock = "UPDATE products SET amount = amount + ? WHERE id = ?";
                $stmt_restock = mysqli_prepare($conn, $sql_restock);
                mysqli_stmt_bind_param($stmt_restock, "ii", $qty, $p_id);
                mysqli_stmt_execute($stmt_restock);
            }
        }
        
        // --- Logic ตัดสต็อกซ้ำ (กรณีเผื่อ admin กด cancel ผิด แล้วกดกลับมาเป็น paid) ---
        // ถ้าสถานะเดิมเป็น 'cancelled' แล้วเปลี่ยนกลับมาเป็นสถานะอื่น -> ต้องตัดของออกใหม่
        elseif ($old_status == 'cancelled' && $new_status != 'cancelled') {
             $sql_items = "SELECT product_id, qty FROM order_details WHERE order_id = ?";
             $stmt_items = mysqli_prepare($conn, $sql_items);
             mysqli_stmt_bind_param($stmt_items, "i", $id);
             mysqli_stmt_execute($stmt_items);
             $res_items = mysqli_stmt_get_result($stmt_items);
 
             while ($item = mysqli_fetch_assoc($res_items)) {
                 $p_id = $item['product_id'];
                 $qty = $item['qty'];
 
                 // ตัดค่า amount ออกจากตาราง products
                 $sql_destock = "UPDATE products SET amount = amount - ? WHERE id = ?";
                 $stmt_destock = mysqli_prepare($conn, $sql_destock);
                 mysqli_stmt_bind_param($stmt_destock, "ii", $qty, $p_id);
                 mysqli_stmt_execute($stmt_destock);
             }
        }

        // 3. อัปเดตสถานะหลักในตาราง orders
        $sql_update = "UPDATE orders SET status = ? WHERE id = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "si", $new_status, $id);
        
        if (!mysqli_stmt_execute($stmt_update)) {
            throw new Exception("Update Status Failed");
        }

        // ยืนยันการทำงานทั้งหมด (Commit)
        mysqli_commit($conn);

        echo "<script>
                alert('✅ อัปเดตสถานะสำเร็จ!'); 
                window.location='admin_order_details.php?id=" . $id . "';
              </script>";

    } catch (Exception $e) {
        // ถ้ามีอะไรผิดพลาด ให้ยกเลิกทั้งหมด (Rollback) ข้อมูลจะไม่พัง
        mysqli_rollback($conn);
        echo "<script>alert('❌ เกิดข้อผิดพลาด: " . $e->getMessage() . "'); history.back();</script>";
    }

} else {
    header("Location: admin_order.php");
    exit();
}
?>