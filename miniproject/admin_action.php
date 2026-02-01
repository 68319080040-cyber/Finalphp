<?php
// admin_action.php
require_once 'db.php';
// require_once 'admin_check.php';

if (isset($_GET['id']) && isset($_GET['act'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $status = mysqli_real_escape_string($conn, $_GET['act']); // ค่าที่ส่งมาคือ paid หรือ cancelled

    $sql = "UPDATE orders SET status = '$status' WHERE id = '$id'";
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('อัปเดตสถานะออเดอร์ #" . $id . " เรียบร้อย!'); window.location='admin_order.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
} else {
    header("Location: admin_order.php");
}
?>