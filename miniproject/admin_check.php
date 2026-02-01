<?php
// ตรวจสอบว่า Session เริ่มทำงานหรือยัง ถ้ายังให้ start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. เช็คว่าล็อกอินหรือยัง? (ดูจาก user_id)
// 2. เช็คว่าเป็น Admin หรือไม่? (ดูจาก role)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    
    // ถ้าไม่ผ่านเงื่อนไข ให้ดีดกลับไปหน้า Login หรือหน้าแรกทันที
    // ใช้ header() ทำงานเร็วกว่า script alert และปลอดภัยกว่า
    header("Location: login.php"); 
    
    // สำคัญมาก! ต้อง exit() เพื่อหยุดการทำงานของโค้ดส่วนที่เหลือทันที
    exit(); 
}
?>