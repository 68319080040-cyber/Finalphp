<?php 
session_start();
require_once 'db.php'; 
require_once 'header.php'; // สันนิษฐานว่าใน header.php มีการเปิด session ไว้แล้ว ถ้าไม่มีให้ uncomment session_start บรรทัดบน

// 1. Security Check: ต้องล็อกอินก่อน
if (!isset($_SESSION['user_id'])) {
    header("location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. ดึงข้อมูลออเดอร์ (เรียงจากล่าสุด)
$sql = "SELECT * FROM orders WHERE user_id = '$user_id' ORDER BY id DESC";
$query = mysqli_query($conn, $sql);
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Anuphan:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
    /* CSS Variables ชุดเดียวกับ Admin */
    :root {
        --p-dark: #1d1d1f;
        --p-accent: #0071e3;
        --p-gray: #f5f5f7;
        --success: #34c759;
        --warning: #ff9f0a;
        --danger: #ff3b30;
    }

    body { font-family: 'Plus Jakarta Sans', 'Anuphan', sans-serif; background-color: #fbfbfd; color: var(--p-dark); }

    .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; min-height: 60vh; }

    /* Header Section */
    .page-header { text-align: center; margin-bottom: 40px; }
    .page-header h1 { font-size: 2.5rem; font-weight: 800; letter-spacing: -1px; margin-bottom: 10px; }
    .page-header p { color: #86868b; font-size: 1.1rem; }

    /* Card & Table */
    .order-card { 
        background: white; border-radius: 24px; padding: 10px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.05); overflow: hidden;
    }
    
    .table-responsive { overflow-x: auto; }
    
    table { width: 100%; border-collapse: collapse; min-width: 600px; }
    th { text-align: left; padding: 20px; font-size: 0.8rem; color: #86868b; text-transform: uppercase; font-weight: 700; border-bottom: 1px solid var(--p-gray); }
    td { padding: 20px; border-bottom: 1px solid var(--p-gray); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover td { background-color: #fafafa; }

    /* Status Badges */
    .badge { padding: 8px 16px; border-radius: 30px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
    .bg-waiting { background: #fff4e5; color: var(--warning); }
    .bg-paid { background: #e8f7ed; color: var(--success); }
    .bg-shipped { background: #e1f2ff; color: var(--p-accent); }
    .bg-cancelled { background: #ffebeb; color: var(--danger); }

    /* Buttons */
    .btn-view { 
        text-decoration: none; background: var(--p-gray); color: var(--p-dark); 
        padding: 10px 20px; border-radius: 12px; font-weight: 700; font-size: 0.9rem;
        transition: 0.2s; display: inline-block;
    }
    .btn-view:hover { background: var(--p-dark); color: white; transform: translateY(-2px); }

    /* Empty State */
    .empty-state { text-align: center; padding: 60px 20px; }
    .empty-icon { font-size: 4rem; color: #d2d2d7; margin-bottom: 20px; }
    .btn-shop { 
        background: var(--p-accent); color: white; padding: 12px 30px; 
        border-radius: 30px; text-decoration: none; font-weight: 600; 
        margin-top: 20px; display: inline-block; transition: 0.3s;
    }
    .btn-shop:hover { box-shadow: 0 5px 15px rgba(0, 113, 227, 0.4); }

</style>

<div class="container">
    <div class="page-header">
        <h1>My Orders</h1>
        <p>ประวัติการสั่งซื้อของคุณ</p>
    </div>

    <div class="order-card">
        <?php if (mysqli_num_rows($query) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th width="15%">Order ID</th>
                            <th width="25%">Date</th>
                            <th width="20%">Amount</th>
                            <th width="25%">Status</th>
                            <th width="15%" style="text-align: right;">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($query)): ?>
                            <tr>
                                <td style="font-weight: 800; font-size: 1.1rem;">
                                    #<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?>
                                </td>
                                <td style="color: #666;">
                                    <?php echo date("d M Y", strtotime($row['order_date'])); ?>
                                    <span style="font-size: 0.8rem; color: #999; display: block;">
                                        <?php echo date("H:i", strtotime($row['order_date'])); ?>
                                    </span>
                                </td>
                                <td style="font-weight: 700;">฿<?php echo number_format($row['total_price']); ?></td>
                                <td>
                                    <?php 
                                        $st = $row['status'];
                                        if($st == 'waiting') {
                                            echo '<span class="badge bg-waiting"><i class="fas fa-clock"></i> Waiting</span>';
                                        } elseif($st == 'paid') {
                                            echo '<span class="badge bg-paid"><i class="fas fa-check-circle"></i> Paid</span>';
                                        } elseif($st == 'cancelled') {
                                            echo '<span class="badge bg-cancelled"><i class="fas fa-times-circle"></i> Cancelled</span>';
                                        } else {
                                            echo '<span class="badge bg-shipped">'.$st.'</span>';
                                        }
                                    ?>
                                </td>
                                <td style="text-align: right;">
                                    <a href="order_view.php?id=<?php echo $row['id']; ?>" class="btn-view">
                                        View <i class="fas fa-arrow-right" style="font-size: 0.8rem; margin-left: 5px;"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa-solid fa-basket-shopping empty-icon"></i>
                <h3 style="font-weight: 700; margin-bottom: 10px;">No orders found</h3>
                <p style="color: #86868b; margin-bottom: 20px;">คุณยังไม่มีประวัติการสั่งซื้อสินค้ากับเรา</p>
                <a href="index.php" class="btn-shop">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>