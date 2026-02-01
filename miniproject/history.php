<?php 
// 1. ตั้งค่า Timezone
date_default_timezone_set('Asia/Bangkok'); 

require_once 'header.php'; 
require_once 'db.php'; 

// ตรวจสอบ Login
if (!isset($_SESSION['username'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit();
}

// 2. Performance: Sync Timezone
$conn->query("SET time_zone = '+07:00'");

// 3. ดึง User ID (Logic เดิมของคุณ)
$current_user_id = 0;
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
} else {
    $u_username = $_SESSION['username'];
    $u_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $u_stmt->bind_param("s", $u_username);
    $u_stmt->execute();
    $u_res = $u_stmt->get_result();
    if ($u_row = $u_res->fetch_assoc()) {
        $current_user_id = $u_row['id'];
        $_SESSION['user_id'] = $current_user_id;
    }
    $u_stmt->close(); 
}

// --- ส่วนที่เพิ่ม: PAGINATION LOGIC ---

// กำหนดจำนวนรายการต่อหน้า
$limit = 10; 

// หาหน้าที่ปัจจุบัน ถ้าไม่มีให้เป็นหน้า 1
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

// คำนวณจุดเริ่มต้น (Offset)
$start = ($page - 1) * $limit;

// 4.1 หาจำนวน Order ทั้งหมดของ User นี้ก่อน (เพื่อคำนวณจำนวนหน้า)
$count_sql = "SELECT COUNT(*) as total FROM orders WHERE user_id = ?";
$stmt_count = $conn->prepare($count_sql);
$stmt_count->bind_param("i", $current_user_id);
$stmt_count->execute();
$res_count = $stmt_count->get_result();
$row_count = $res_count->fetch_assoc();
$total_records = $row_count['total'];
$total_pages = ceil($total_records / $limit); // ปัดเศษขึ้น

// 4.2 ดึงข้อมูล Orders แบบจำกัดจำนวน (LIMIT)
$orders_sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT ?, ?";
$stmt = $conn->prepare($orders_sql);
$stmt->bind_param("iii", $current_user_id, $start, $limit);
$stmt->execute();
$result = $stmt->get_result();
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
    /* ... CSS เดิมของคุณ (เก็บไว้ทั้งหมด) ... */
    :root {
        --p-blue: #0071e3;
        --p-black: #1d1d1f;
        --p-gray: #f5f5f7;
        --p-text-sub: #86868b;
        --p-border: #d2d2d7;
    }
    body { background-color: #fff; color: var(--p-black); font-family: 'Plus Jakarta Sans', sans-serif; }
    .history-container { max-width: 1000px; margin: 40px auto; padding: 0 24px; min-height: 80vh; }
    .page-header { margin-bottom: 40px; border-bottom: 1px solid var(--p-gray); padding-bottom: 20px; }
    .page-title { font-size: 2.5rem; font-weight: 700; margin-bottom: 8px; color: var(--p-black); letter-spacing: -0.02em; }
    .page-subtitle { color: var(--p-text-sub); font-size: 1rem; }
    
    .table-wrapper { border-radius: 18px; overflow: hidden; border: 1px solid rgba(0,0,0,0.08); background: #fff; box-shadow: 0 4px 24px rgba(0,0,0,0.04); overflow-x: auto; }
    .history-table { width: 100%; border-collapse: collapse; min-width: 700px; }
    .history-table th { background: #fafafa; padding: 20px 24px; text-align: left; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--p-text-sub); border-bottom: 1px solid var(--p-border); }
    .history-table td { padding: 24px; border-bottom: 1px solid var(--p-gray); font-size: 0.95rem; vertical-align: middle; }
    .history-table tr:last-child td { border-bottom: none; }
    .history-table tr:hover { background-color: #fcfcfc; transition: background 0.2s; }

    .status-badge { padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; white-space: nowrap; letter-spacing: 0.02em; }
    .status-pending { background: #fff8e6; color: #b25e09; border: 1px solid #ffeeba; }
    .status-waiting { background: #e5f1ff; color: #0071e3; border: 1px solid #cce4ff; }
    .status-paid { background: #e6ffec; color: #1e7e34; border: 1px solid #c3e6cb; }
    .status-cancelled { background: #fff0f0; color: #da291c; border: 1px solid #fadbd8; }

    .btn-detail { background: #fff; border: 1px solid var(--p-border); padding: 8px 18px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease; color: var(--p-black); white-space: nowrap; }
    .btn-detail:hover { background: var(--p-gray); border-color: #999; }
    .btn-pay-now { background: var(--p-blue); color: #fff; padding: 9px 20px; border-radius: 20px; text-decoration: none; font-size: 0.85rem; font-weight: 600; margin-left: 8px; transition: 0.2s; display: inline-block; white-space: nowrap; box-shadow: 0 2px 10px rgba(0, 113, 227, 0.2); }
    .btn-pay-now:hover { background: #005bb5; transform: translateY(-1px); box-shadow: 0 4px 15px rgba(0, 113, 227, 0.3); }

    .detail-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); justify-content: center; align-items: center; padding: 20px; box-sizing: border-box; }
    .modal-box { background: #fff; width: 100%; max-width: 500px; border-radius: 24px; padding: 32px; position: relative; animation: modalPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow: 0 20px 60px rgba(0,0,0,0.15); max-height: 90vh; overflow-y: auto; }
    @keyframes modalPop { from { transform: scale(0.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    .modal-close { position: absolute; top: 20px; right: 20px; width: 32px; height: 32px; background: var(--p-gray); border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--p-black); font-weight: bold; transition: 0.2s; font-size: 14px; }
    .modal-close:hover { background: #e0e0e0; }

    .receipt-header { margin-bottom: 24px; text-align: center; }
    .receipt-id { font-size: 1.5rem; font-weight: 800; color: var(--p-black); margin: 0; letter-spacing: -0.5px; }
    .item-list { border-top: 2px dashed var(--p-gray); margin-top: 20px; padding-top: 10px; }
    .item-entry { display: flex; justify-content: space-between; padding: 15px 0; font-size: 0.95rem; border-bottom: 1px solid #f5f5f5; }
    .receipt-footer { margin-top: 24px; padding-top: 20px; border-top: 2px solid var(--p-black); }
    .total-label { font-size: 1rem; font-weight: 600; color: var(--p-text-sub); }
    .total-value { font-size: 1.6rem; font-weight: 800; color: var(--p-blue); }
    .empty-state { text-align: center; padding: 100px 0; }
    .empty-icon { font-size: 4rem; color: #e5e5e5; margin-bottom: 20px; }

    /* --- ส่วนที่เพิ่ม: CSS สำหรับ Pagination --- */
    .pagination-container { margin-top: 30px; display: flex; justify-content: center; gap: 8px; }
    .page-link {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 40px; height: 40px; border-radius: 50%;
        text-decoration: none; font-size: 0.9rem; font-weight: 600;
        color: var(--p-black); transition: 0.2s;
    }
    .page-link:hover { background: var(--p-gray); }
    .page-link.active { background: var(--p-black); color: #fff; pointer-events: none; }
    .page-link.disabled { color: #ccc; pointer-events: none; }
</style>

<div class="history-container">
    <div class="page-header">
        <h1 class="page-title">Order History</h1>
        <p class="page-subtitle">ตรวจสอบรายการสั่งซื้อและสถานะการจัดส่งของคุณ</p>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="table-wrapper">
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date & Time</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): 
                        $order_id_display = str_pad($row['id'], 6, '0', STR_PAD_LEFT);
                        $status = htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8');
                        $dateObj = new DateTime($row['order_date']);
                        $date_display = $dateObj->format('d M Y • H:i');
                        $date_modal = $dateObj->format('d F Y, H:i');
                        $status_map = [
                            'pending'   => ['cls' => 'status-pending', 'txt' => 'Waiting for Payment'],
                            'waiting'   => ['cls' => 'status-waiting', 'txt' => 'Verifying Payment'],
                            'paid'      => ['cls' => 'status-paid', 'txt' => 'Completed'],
                            'cancelled' => ['cls' => 'status-cancelled', 'txt' => 'Cancelled']
                        ];
                        $curr = $status_map[$row['status']] ?? ['cls' => 'status-waiting', 'txt' => ucfirst($status)];
                    ?>
                    <tr>
                        <td style="font-weight: 700; color: var(--p-blue);">#<?php echo $order_id_display; ?></td>
                        <td style="color: var(--p-text-sub);"><?php echo $date_display; ?></td>
                        <td style="font-weight: 700;">฿<?php echo number_format($row['total_price'], 2); ?></td>
                        <td><span class="status-badge <?php echo $curr['cls']; ?>"><?php echo $curr['txt']; ?></span></td>
                        <td>
                            <button class="btn-detail" onclick="showOrderDetails(<?php echo $row['id']; ?>)">
                                <i class="fa-regular fa-file-lines"></i> Detail
                            </button>
                            <?php if($row['status'] == 'pending'): ?>
                                <a href="payment.php?id=<?php echo $row['id']; ?>" class="btn-pay-now">Pay Now</a>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <div id="modal-<?php echo $row['id']; ?>" class="detail-modal" onclick="closeIfOutside(event, <?php echo $row['id']; ?>)">
                        <div class="modal-box">
                            <div class="modal-close" onclick="closeOrderDetails(<?php echo $row['id']; ?>)">✕</div>
                            <div class="receipt-header">
                                <i class="fa-solid fa-receipt" style="font-size: 2rem; color: var(--p-blue); margin-bottom: 15px;"></i>
                                <h3 class="receipt-id">Order #<?php echo $order_id_display; ?></h3>
                                <p style="color: var(--p-text-sub); font-size: 0.9rem; margin-top:5px;"><?php echo $date_modal; ?></p>
                            </div>
                            <div class="item-list">
                                <?php 
                                    $oid = $row['id'];
                                    // สร้าง Statement ใหม่ใน Loop เพื่อความชัวร์เรื่อง Pointer
                                    $item_conn = new mysqli($servername, $username, $password, $dbname); // หรือใช้ $conn เดิมแต่ระวังเรื่อง stmt ซ้อน
                                    // ในที่นี้ใช้ conn เดิมได้ แต่ต้อง prepare ใหม่
                                    $item_sql = "SELECT d.*, p.name FROM order_details d JOIN products p ON d.product_id = p.id WHERE d.order_id = ?";
                                    $item_stmt = $conn->prepare($item_sql);
                                    $item_stmt->bind_param("i", $oid);
                                    $item_stmt->execute();
                                    $item_res = $item_stmt->get_result();
                                    while($item = $item_res->fetch_assoc()):
                                ?>
                                <div class="item-entry">
                                    <div style="flex:1; padding-right:15px;">
                                        <span style="color:var(--p-blue); font-weight:700; margin-right:5px; font-size: 0.9em;"><?php echo $item['quantity']; ?>x</span> 
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </div>
                                    <div style="font-weight: 600;">฿<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                                </div>
                                <?php endwhile; $item_stmt->close(); ?>
                            </div>
                            <div class="receipt-footer">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span class="total-label">Grand Total</span>
                                    <span class="total-value">฿<?php echo number_format($row['total_price'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination-container">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>" class="page-link"><i class="fa-solid fa-chevron-left"></i></a>
            <?php else: ?>
                <span class="page-link disabled"><i class="fa-solid fa-chevron-left"></i></span>
            <?php endif; ?>

            <?php for($i=1; $i<=$total_pages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="page-link active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>" class="page-link"><i class="fa-solid fa-chevron-right"></i></a>
            <?php else: ?>
                <span class="page-link disabled"><i class="fa-solid fa-chevron-right"></i></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state">
            <i class="fa-solid fa-basket-shopping empty-icon"></i>
            <h2 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 10px;">No orders found</h2>
            <p style="color: var(--p-text-sub); margin-bottom: 30px;">คุณยังไม่มีรายการสั่งซื้อในขณะนี้</p>
            <a href="product.php" class="btn-pay-now" style="padding: 12px 35px; background:var(--p-black);">Start Shopping</a>
        </div>
    <?php endif; ?>
</div>

<?php 
$stmt->close(); 
$conn->close();
?>

<script>
    function showOrderDetails(id) {
        document.getElementById('modal-' + id).style.display = "flex";
        document.body.style.overflow = "hidden";
    }
    function closeOrderDetails(id) {
        document.getElementById('modal-' + id).style.display = "none";
        document.body.style.overflow = "auto";
    }
    function closeIfOutside(event, id) {
        if (event.target.classList.contains('detail-modal')) {
            closeOrderDetails(id);
        }
    }
</script>

<?php require_once 'footer.php'; ?>