<?php
session_start();
require_once 'db.php';

// รับค่า Order ID และแปลงเป็นตัวเลขเพื่อความปลอดภัย
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id == 0) {
    header("Location: product.php"); // ถ้าไม่มีเลขที่ออเดอร์ ดีดกลับหน้าสินค้า
    exit();
}

// 1. ดึงข้อมูลหัวบิล (Orders) และข้อมูลลูกค้า (Users)
$sql_order = "SELECT o.*, u.username 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              WHERE o.id = $order_id";
$result_order = mysqli_query($conn, $sql_order);
$order = mysqli_fetch_assoc($result_order);

if (!$order) {
    echo "ไม่พบคำสั่งซื้อ";
    exit();
}

// 2. ดึงรายการสินค้าในบิลนี้ (Order Details + Products)
$sql_details = "SELECT d.*, p.name, p.image 
                FROM order_details d 
                JOIN products p ON d.product_id = p.id 
                WHERE d.order_id = $order_id";
$result_details = mysqli_query($conn, $sql_details);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmed #<?php echo $order_id; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #121212; color: #fff; font-family: 'Kanit', sans-serif; padding-top: 40px; }
        .container { max-width: 700px; margin: 0 auto; padding: 20px; }
        
        .receipt-box {
            background: #1e1e1e;
            padding: 30px;
            border-radius: 10px;
            border: 1px solid #333;
            box-shadow: 0 0 25px rgba(0,0,0,0.5);
            position: relative;
            overflow: hidden;
        }
        
        /* แถบสีด้านบน */
        .receipt-box::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: linear-gradient(90deg, #ff0055, #00ff88);
        }

        .header-icon { text-align: center; margin-bottom: 20px; }
        .header-icon i { font-size: 4rem; color: #00ff88; text-shadow: 0 0 15px rgba(0, 255, 136, 0.4); }
        .header-title { text-align: center; font-size: 1.8rem; font-weight: bold; margin-bottom: 5px; }
        .header-desc { text-align: center; color: #aaa; margin-bottom: 30px; }

        .order-info { display: flex; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #333; padding-bottom: 15px; }
        .order-info div span { color: #aaa; font-size: 0.9rem; }
        .order-info div strong { display: block; font-size: 1.1rem; margin-top: 3px; }

        /* ตารางรายการ */
        .item-list { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .item-list th { text-align: left; color: #aaa; font-weight: normal; padding: 10px 0; border-bottom: 1px solid #333; }
        .item-list td { padding: 15px 0; border-bottom: 1px solid #2a2a2a; }
        .item-list .price { text-align: right; }
        
        .total-section { text-align: right; margin-top: 20px; font-size: 1.2rem; }
        .total-section .label { color: #aaa; margin-right: 15px; }
        .total-section .amount { color: #00ff88; font-weight: bold; font-size: 1.5rem; }

        .btn-group { margin-top: 30px; text-align: center; }
        .btn { padding: 10px 25px; border-radius: 5px; text-decoration: none; color: white; display: inline-block; margin: 0 5px; transition: 0.3s; cursor: pointer; border: none; font-family: 'Kanit'; font-size: 1rem; }
        .btn-home { background: #333; }
        .btn-home:hover { background: #444; }
        .btn-print { background: #ff0055; }
        .btn-print:hover { opacity: 0.8; }

        /* สำหรับเวลาสั่งปริ้นท์ ไม่ให้เห็นพื้นหลังดำ */
        @media print {
            body { background-color: #fff; color: #000; padding: 0; }
            .receipt-box { border: none; box-shadow: none; padding: 0; }
            .btn-group { display: none; } /* ซ่อนปุ่มเวลาปริ้นท์ */
            .header-icon i { color: #000; text-shadow: none; }
            .total-section .amount { color: #000; }
            .receipt-box::before { display: none; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="receipt-box">
            <div class="header-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1 class="header-title">สั่งซื้อสำเร็จ!</h1>
            <p class="header-desc">ขอบคุณที่ช้อปปิ้งกับ SIRIT SHOP</p>

            <div class="order-info">
                <div>
                    <span>เลขที่คำสั่งซื้อ</span>
                    <strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong>
                </div>
                <div style="text-align: right;">
                    <span>วันที่สั่งซื้อ</span>
                    <strong><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></strong>
                </div>
            </div>

            <table class="item-list">
                <thead>
                    <tr>
                        <th width="60%">รายการสินค้า</th>
                        <th width="15%" style="text-align: center;">จำนวน</th>
                        <th width="25%" style="text-align: right;">ราคา</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($result_details)): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($row['name']); ?>
                            <div style="font-size: 0.8rem; color: #666;">รหัสสินค้า: <?php echo $row['product_id']; ?></div>
                        </td>
                        <td style="text-align: center; color: #aaa;">x <?php echo $row['quantity']; ?></td>
                        <td class="price"><?php echo number_format($row['price'] * $row['quantity'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="total-section">
                <span class="label">ยอดรวมสุทธิ</span>
                <span class="amount">฿<?php echo number_format($order['total_price'], 2); ?></span>
            </div>

            <div class="btn-group">
    <a href="product.php" class="btn btn-home"><i class="fas fa-arrow-left"></i> กลับหน้าแรก</a>
    <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print"></i> พิมพ์ใบเสร็จ</button>
    
    <a href="payment.php?id=<?php echo $order_id; ?>" class="btn" style="background: #00ff88; color: #000;">
        <i class="fas fa-money-bill-wave"></i> ไปหน้าชำระเงินเลย
    </a>
</div>
        </div>
    </div>

</body>
</html>