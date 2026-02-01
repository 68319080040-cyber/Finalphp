<?php 
session_start();
require_once 'db.php'; 

// ตรวจสอบว่ามีการกดปุ่ม Login มาจริงหรือไม่
if (!isset($_POST['login_btn'])) {
    header("location: index.php");
    exit();
}

// 1. รับค่าและทำความสะอาดข้อมูล (Sanitization)
$username_or_email = trim($_POST['username_or_email']);
$password = trim($_POST['password']);
$redirect_url = isset($_POST['current_url']) ? $_POST['current_url'] : 'index.php';

// --- Security: ป้องกัน Open Redirect Vulnerability ---
// ตรวจสอบว่า URL ที่จะเด้งกลับ ต้องเป็น path ภายในเว็บเราเท่านั้น (ไม่มี http://เว็บอื่น)
// หรือถ้าเป็น index.php หรือ login_db.php ให้บังคับกลับ index
if (empty($redirect_url) || strpos($redirect_url, 'login_db.php') !== false || !preg_match('/^\/?[\w\.\-\/]+(\?.*)?$/', $redirect_url)) {
    $redirect_url = 'index.php';
}

// ลบ Parameter login_error=1 ออกจาก URL เพื่อความสวยงาม
$redirect_url = preg_replace('/(&|\?)login_error=1/', '', $redirect_url);
// ลบเครื่องหมาย ? หรือ & ที่ห้อยท้ายเกินมา (ถ้ามี)
$redirect_url = rtrim($redirect_url, '?&');


// 2. ตรวจสอบข้อมูลใน DB (Prepared Statement)
$sql = "SELECT id, username, password, role FROM users WHERE username = ? OR email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $username_or_email, $username_or_email);
$stmt->execute();
$result = $stmt->get_result();

// ตัวแปรสำหรับเช็คสถานะ Login
$login_success = false;

if ($result->num_rows == 1) {
    $row = $result->fetch_assoc();
    
    // ตรวจสอบรหัสผ่าน
    if (password_verify($password, $row['password'])) {
        $login_success = true;

        // --- Security: ป้องกัน Session Fixation ---
        // สร้าง Session ID ใหม่ทันทีที่ Login ผ่าน และลบอันเก่าทิ้ง
        session_regenerate_id(true); 

        // เก็บข้อมูลลง Session
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        
        // ลบ Error เก่า (ถ้ามี)
        unset($_SESSION['error']);
    }
}

// 3. จัดการการ Redirect
if ($login_success) {
    // -> Login ผ่าน: กลับไปหน้าเดิม
    header("location: " . $redirect_url);
    exit();

} else {
    // -> Login ไม่ผ่าน
    // Security: ใช้ข้อความ Error กลางๆ เพื่อไม่ให้ Hacker เดา Username ได้
    $_SESSION['error'] = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง"; 

    // เช็คว่า URL เดิมมี Query String หรือยัง เพื่อต่อท้ายให้ถูก
    $connector = (strpos($redirect_url, '?') !== false) ? '&' : '?';
    header("location: " . $redirect_url . $connector . "login_error=1");
    exit();
}
?>