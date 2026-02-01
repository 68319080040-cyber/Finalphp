<?php
session_start();

// 1. ล้างข้อมูลในตัวแปร Session ทั้งหมด
$_SESSION = array();

// 2. (Security Upgrade) ลบ Session Cookie ที่ฝั่ง Browser
// เช็คว่าระบบมีการใช้ Cookie ในการเก็บ Session ID หรือไม่
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    // ตั้งค่า Cookie ให้หมดอายุ (ย้อนหลังเวลาปัจจุบัน)
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. ทำลาย Session บน Server
session_destroy();

// 4. ส่งกลับไปหน้าแรก พร้อมแนบ Parameter ไปบอกว่า Logout สำเร็จ
// (เผื่อจะเอาไปทำ Popup แจ้งเตือนสวยๆ ในหน้า index)
header("Location: index.php?logout_success=1");
exit();
?>