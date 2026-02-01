<?php 
session_start();
require_once 'db.php'; 

// --- เพิ่มตรงนี้: บังคับ Timezone PHP ให้เป็นไทย (เพื่อความชัวร์ 100%) ---
date_default_timezone_set('Asia/Bangkok');

// ตรวจสอบว่ามีการส่งข้อมูลมาจริงไหม
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'])) {
    
    // ป้องกัน SQL Injection
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $pay_date = mysqli_real_escape_string($conn, $_POST['pay_date']);
    
    // 1. ตรวจสอบไฟล์ที่อัปโหลด
    if (isset($_FILES['slip_image']) && $_FILES['slip_image']['error'] == 0) {
        $file_name = $_FILES['slip_image']['name'];
        $file_tmp  = $_FILES['slip_image']['tmp_name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // กำหนดนามสกุลไฟล์ที่อนุญาต
        $allowed = array("jpg", "jpeg", "png", "webp");

        if (in_array($ext, $allowed)) {
            // ตั้งชื่อไฟล์ใหม่: ใช้ ID + เวลาปัจจุบัน (กันชื่อซ้ำ)
            $new_filename = "slip_" . $order_id . "_" . time() . "." . $ext;
            
            // --- เช็คโฟลเดอร์: ใช้ image/slips/ ตามที่คุยกัน ---
            $upload_dir = 'image/slips/';
            
            // ถ้าไม่มีโฟลเดอร์ ให้สร้างให้อัตโนมัติ (Permission 0777)
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $target_path = $upload_dir . $new_filename;

            // ย้ายไฟล์จาก Temp ไปยังโฟลเดอร์จริง
            if (move_uploaded_file($file_tmp, $target_path)) {
                
                // 2. อัปเดตข้อมูลในตาราง orders
                // เปลี่ยนสถานะเป็น 'waiting' (รอตรวจสอบ)
                $sql = "UPDATE orders SET 
                        status = 'waiting', 
                        slip_image = '$new_filename', 
                        pay_date = '$pay_date' 
                        WHERE id = '$order_id'";
                
                if (mysqli_query($conn, $sql)) {
                    // --- สำเร็จ: ดีดไปหน้า history.php ---
                    echo "<script>
                            alert('✅ แจ้งชำระเงินเรียบร้อยแล้ว! ระบบกำลังตรวจสอบข้อมูล');
                            window.location='history.php';
                          </script>";
                } else {
                    // กรณี Database error (ลบไฟล์ทิ้งด้วย เพื่อไม่ให้เป็นขยะ)
                    unlink($target_path); 
                    error_log("DB Error: " . mysqli_error($conn));
                    echo "<script>alert('❌ เกิดข้อผิดพลาดในการบันทึกข้อมูล'); window.history.back();</script>";
                }
            } else {
                echo "<script>alert('❌ ไม่สามารถบันทึกไฟล์ภาพได้ (Permission Error)'); window.history.back();</script>";
            }
        } else {
            echo "<script>alert('❌ อนุญาตเฉพาะไฟล์ภาพ (jpg, png, webp) เท่านั้น'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('❌ กรุณาแนบไฟล์สลิปการโอนเงิน'); window.history.back();</script>";
    }
} else {
    // ถ้าไม่ได้มาจากการ POST ให้ส่งกลับไปหน้าประวัติ
    header("Location: history.php");
    exit();
}
?>