<?php 
require_once 'header.php'; 

if (!isset($_SESSION['user_id'])) { header("location: login.php"); exit(); }

if (!isset($_GET['id'])) { header("location: my_orders.php"); exit(); }

$order_id = mysqli_real_escape_string($conn, $_GET['id']);
$user_id = $_SESSION['user_id'];

// 1. ดึงข้อมูล Order Header (และเช็คว่าเป็นของ User คนนี้จริงหรือไม่ เพื่อความปลอดภัย)
$sql_order = "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'";
$query_order = mysqli_query($conn, $sql_order);
$order = mysqli_fetch_assoc($query_order);

if (!$order) {
    echo "<script>alert('ไม่พบคำสั่งซื้อ หรือคุณไม่มีสิทธิ์เข้าถึง'); window.location='my_orders.php';</script>";
    exit();
}

// 2. ดึงรายการสินค้า (Details)
$sql_details = "SELECT d.*, p.name, p.image 
                FROM order_details d 
                LEFT JOIN products p ON d.product_id = p.id 
                WHERE d.order_id = '$order_id'";
$query_details = mysqli_query($conn, $sql_details);
?>

<style>
    .view-container { max-width: 900px; margin: 50px auto; padding: 30px; background: #111; border: 1px solid #333; border-radius: 10px; color: #fff; }
    
    .view-header { border-bottom: 1px solid #333; padding-bottom: 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px; }
    .view-title h2 { font-family: 'Cinzel', serif; margin-bottom: 5px; }
    .view-meta { color: #888; font-size: 0.9rem; }
    
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
    .info-box h4 { border-bottom: 2px solid #444; padding-bottom: 10px; margin-bottom: 15px; color: #aaa; }
    .info-box p { margin-bottom: 8px; color: #ddd; }

    .item-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    .item-table th { text-align: left; padding: 10px; border-bottom: 1px solid #444; color: #aaa; }
    .item-table td { padding: 15px 10px; border-bottom: 1px solid #222; }
    .item-img { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; background: #333; vertical-align: middle; margin-right: 15px; }

    .total-row { text-align: right; font-size: 1.2rem; font-weight: bold; padding-top: 20px; color: #fff; }
    
    .btn-back { color: #aaa; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 20px; transition: 0.3s; }
    .btn-back:hover { color: #fff; }

    @media (max-width: 600px) { .info-grid { grid-template-columns: 1fr; } }
</style>

<div class="container">
    <a href="my_orders.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to My Orders</a>

    <div class="view-container">
        <div class="view-header">
            <div class="view-title">
                <h2>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h2>
                <div class="view-meta">Ordered on: <?php echo date("d F Y, H:i", strtotime($order['order_date'])); ?></div>
            </div>
            <div>
                Status: <span style="font-weight:bold; color:#ffc107; text-transform:uppercase;"><?php echo $order['status']; ?></span>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-box">
                <h4>ที่อยู่จัดส่ง</h4>
                <p><strong>ชื่อ:</strong> <?php echo htmlspecialchars($order['cus_name']); ?></p>
                <p><strong>เบอร์โทร:</strong> <?php echo htmlspecialchars($order['cus_phone']); ?></p>
                <p><strong>ที่อยู่:</strong><br><?php echo nl2br(htmlspecialchars($order['cus_address'])); ?></p>
            </div>
            <div class="info-box">
                <h4>การชำระเงิน</h4>
                <p>ยังไม่ได้ชำระเงิน / รอตรวจสอบ</p>
                </div>
        </div>

        <table class="item-table">
            <thead>
                <tr>
                    <th width="60%">Product</th>
                    <th width="20%">Price</th>
                    <th width="20%">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php while($item = mysqli_fetch_assoc($query_details)): ?>
                <tr>
                    <td>
                        <img src="uploads/<?php echo $item['image']; ?>" class="item-img" onerror="this.src='https://via.placeholder.com/50'">
                        <?php echo htmlspecialchars($item['name']); ?> 
                        <span style="color:#777; font-size:0.9em;">x <?php echo $item['quantity']; ?></span>
                    </td>
                    <td><?php echo number_format($item['price']); ?></td>
                    <td><?php echo number_format($item['price'] * $item['quantity']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="total-row">
            Grand Total: <?php echo number_format($order['total_price']); ?> ฿
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>