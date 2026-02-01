<?php
session_start();
require_once 'db.php';

if (isset($_POST['register_btn'])) {
    // ใช้ trim() ตัดช่องว่างหัวท้ายที่ user เผลอพิมพ์มา
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. ตรวจสอบข้อมูลเบื้องต้น
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $_SESSION['error'] = "กรุณากรอกข้อมูลให้ครบถ้วน";
        header("location: index.php?register_error=empty");
        exit;
    } 

    // 2. ตรวจสอบรูปแบบอีเมล (สำคัญ)
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "รูปแบบอีเมลไม่ถูกต้อง";
        header("location: index.php?register_error=email");
        exit;
    }
    
    // 3. ตรวจสอบรหัสผ่านตรงกัน
    if ($password !== $confirm_password) {
        $_SESSION['error'] = "รหัสผ่านยืนยันไม่ตรงกัน";
        header("location: index.php?register_error=password");
        exit;
    }

    // 4. ตรวจสอบว่า Username หรือ Email ซ้ำหรือไม่
    $check_query = "SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ss", $email, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['error'] = "ชื่อผู้ใช้หรืออีเมลนี้ถูกใช้งานแล้ว";
        header("location: index.php?register_error=duplicate");
        exit;
    } 
    
    // 5. บันทึกข้อมูล
    // แนะนำ: ถ้าตาราง users มี field 'role' ให้กำหนดค่า default เป็น 'user'
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // ตรวจสอบโครงสร้างตารางของคุณ ถ้ามี column 'role' ให้เพิ่ม , 'user' เข้าไป
    $insert_query = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')"; 
    // **หมายเหตุ:** หากตาราง users คุณไม่มีคอลัมน์ role ให้ลบ , 'user' และคำว่า role ออก
    // หรือถ้าตั้ง Default ใน Database ไว้แล้ว ก็ใช้โค้ดเดิมได้เลย:
    // $insert_query = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";

    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("sss", $username, $email, $password_hash);

    if ($stmt->execute()) {
        $_SESSION['success'] = "สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ";
        // ส่ง parameter login_error=success เพื่อให้เปิดหน้า Login รอเลย
        header("location: index.php?login_error=success"); 
        exit;
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดจากระบบ: " . $stmt->error;
        header("location: index.php?register_error=db");
        exit;
    }
} else {
    header("location: index.php");
    exit;
}
?>