<?php 
session_start();
require_once 'db.php'; // บรรทัดนี้สำคัญมาก เพราะมันดึง Timezone ไทยที่เราตั้งไว้มาใช้
require_once 'header.php';

// 1. ดึง ID ออเดอร์
$order_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

if ($order_id == '') {
    echo "<script>alert('ไม่พบเลขที่สั่งซื้อ!'); window.location='index.php';</script>";
    exit();
}

// 2. ดึงยอดเงิน
$sql = "SELECT total_price FROM orders WHERE id = '$order_id'";
$res = mysqli_query($conn, $sql);
$order = mysqli_fetch_assoc($res);

if (!$order) {
    echo "<script>alert('ข้อมูลคำสั่งซื้อไม่ถูกต้อง'); window.location='index.php';</script>";
    exit();
}

// 3. ตั้งค่า PromptPay 
$promptpay_id = "0812345678"; // <--- อย่าลืมแก้เป็นเบอร์พร้อมเพย์มึงนะ!
$amount = $order['total_price'];
$qr_link = "https://promptpay.io/$promptpay_id/$amount.png";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Payment - SIRIT SHOP</title>
    <link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@300;400;600&family=Plus+Jakarta+Sans:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --p-dark: #1d1d1f;
            --p-gray: #f5f5f7;
            --p-accent: #0071e3;
            --p-success: #34c759;
            --font-main: 'Plus Jakarta Sans', 'Anuphan', sans-serif;
        }

        body {
            background-color: var(--p-gray);
            color: var(--p-dark);
            font-family: var(--font-main);
            -webkit-font-smoothing: antialiased;
        }

        .payment-card {
            margin: 120px auto 60px;
            max-width: 500px;
            background: #ffffff;
            padding: 40px;
            border-radius: 30px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.02);
        }

        .order-tag {
            background: var(--p-gray);
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 700;
            color: #86868b;
            display: inline-block;
            margin-bottom: 20px;
        }

        .qr-section {
            background: #fff;
            padding: 20px;
            border: 1px solid #f2f2f2;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 20px;
        }

        .qr-img {
            width: 240px;
            height: auto;
            display: block;
        }

        .bank-info {
            margin: 20px 0;
            padding: 20px;
            background: #fbfbfd;
            border-radius: 15px;
        }

        .total-box {
            margin: 25px 0;
            padding: 20px;
            background: var(--p-dark);
            color: #fff;
            border-radius: 20px;
        }

        .total-box span {
            display: block;
            font-size: 0.9rem;
            opacity: 0.7;
        }

        .total-box strong {
            font-size: 1.8rem;
            letter-spacing: -1px;
        }

        /* Form Styling */
        .upload-section {
            text-align: left;
            margin-top: 30px;
        }

        label {
            display: block;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: #424245;
        }

        input[type="datetime-local"],
        input[type="file"] {
            width: 100%;
            padding: 12px 15px;
            border-radius: 12px;
            border: 1px solid #d2d2d7;
            font-family: var(--font-main);
            margin-bottom: 20px;
            box-sizing: border-box;
        }

        .btn-pay {
            width: 100%;
            padding: 18px;
            background: var(--p-accent);
            color: #fff;
            border: none;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-pay:hover {
            background: #0077ed;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 113, 227, 0.2);
        }

        .cancel-link {
            display: inline-block;
            margin-top: 25px;
            color: #86868b;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.3s;
        }
        .cancel-link:hover { color: var(--p-dark); }
    </style>
</head>
<body>

<div class="container" style="display: flex; justify-content: center;">
    <div class="payment-card">
        <div class="order-tag">ORDER #<?php echo str_pad($order_id, 5, "0", STR_PAD_LEFT); ?></div>
        
        <h2 style="font-weight: 800; letter-spacing: -1px; margin-bottom: 10px;">แจ้งชำระเงิน</h2>
        <p style="color: #86868b; font-size: 0.95rem; margin-bottom: 30px;">สแกน QR Code ผ่านแอปธนาคารเพื่อชำระเงิน</p>

        <div class="qr-section">
            <img src="<?php echo $qr_link; ?>" class="qr-img" alt="PromptPay QR Code">
            <div style="margin-top: 10px; font-weight: 700; color: #003d6b;">
                <i class="fas fa-university"></i> Thai QR Payment
            </div>
        </div>

        <div class="bank-info">
            <p style="margin: 0; font-size: 0.85rem; color: #86868b;">หรือโอนเข้าบัญชีธนาคาร</p>
            <p style="margin: 5px 0; color: var(--p-success); font-weight: 800; font-size: 1.1rem;">ธนาคารกสิกรไทย: 123-4-56789-0</p>
            <p style="margin: 0; font-weight: 700; font-size: 0.9rem;">ชื่อบัญชี: IT Shop Online Co., Ltd.</p>
        </div>

        <div class="total-box">
            <span>Total Amount Due</span>
            <strong>฿<?php echo number_format($order['total_price'], 2); ?></strong>
        </div>

        <form action="payment_action.php" method="POST" enctype="multipart/form-data" class="upload-section">
            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">

            <label><i class="far fa-calendar-alt"></i> วันที่และเวลาที่โอน (Transfer Date & Time)</label>
            <input type="datetime-local" name="pay_date" 
                   value="<?php echo date('Y-m-d\TH:i'); ?>" 
                   required>

            <label><i class="fas fa-file-invoice-dollar"></i> อัปโหลดสลิปหลักฐาน (Upload Slip)</label>
            <input type="file" name="slip_image" accept="image/*" required>

            <button type="submit" class="btn-pay">
                <i class="fas fa-paper-plane"></i> ยืนยันการแจ้งชำระเงิน
            </button>
        </form>

        <a href="index.php" class="cancel-link">ยกเลิกและกลับหน้าหลัก</a>
    </div>
</div>

<?php require_once 'footer.php'; ?>
</body>
</html>