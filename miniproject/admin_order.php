<?php 
session_start();
require_once 'db.php'; 

// --- 1. Security Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php?error=access_denied');
    exit();
}

// --- 2. Configuration & Filter ---
$limit = 20; // ** กำหนดจำนวนรายการต่อหน้า **
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where_clause = " WHERE 1=1 "; 

$allowed_filters = ['waiting', 'paid', 'cancelled'];
if (in_array($filter, $allowed_filters)) {
    $where_clause .= " AND o.status = '$filter' ";
}

// --- 3. Count Total Rows (นับจำนวนทั้งหมดก่อนแบ่งหน้า) ---
// เราต้องนับก่อนเพื่อรู้ว่ามีกี่หน้า
$count_sql = "SELECT o.id, 
        (SELECT COUNT(*) FROM order_details od 
         JOIN products p ON od.product_id = p.id 
         WHERE od.order_id = o.id 
         AND (LOWER(p.name) LIKE '%pre-order%' OR LOWER(p.type) = 'preorder')) as pre_count
        FROM orders o 
        $where_clause";

if ($filter == 'preorder') {
    $count_sql .= " HAVING pre_count > 0 ";
}

// ใช้ Subquery count เพื่อรองรับ HAVING
$total_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM ($count_sql) as subquery");
$total_row_data = mysqli_fetch_assoc($total_result);
$total_orders = $total_row_data['count'];
$total_pages = ceil($total_orders / $limit);

// --- 4. Query Data (ดึงข้อมูลตาม Limit) ---
$sql = "SELECT o.*, 
        (SELECT COUNT(*) FROM order_details od 
         JOIN products p ON od.product_id = p.id 
         WHERE od.order_id = o.id 
         AND (LOWER(p.name) LIKE '%pre-order%' OR LOWER(p.type) = 'preorder')) as pre_count
        FROM orders o 
        $where_clause";

if ($filter == 'preorder') {
    $sql .= " HAVING pre_count > 0 ";
}

$sql .= " ORDER BY o.id DESC LIMIT $offset, $limit"; // ** ใส่ Limit ตรงนี้ **
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management | SIRIT ADMIN</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Anuphan:wght@400;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --p-dark: #1d1d1f;
            --p-accent: #0071e3;
            --p-gray: #f5f5f7;
            --sidebar-w: 260px;
            --success: #34c759;
            --warning: #ff9f0a;
            --danger: #ff3b30;
            --preorder: #5856d6;
            --shadow: 0 4px 24px rgba(0,0,0,0.04);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Plus Jakarta Sans', 'Anuphan', sans-serif; 
            background-color: #fbfbfd; color: var(--p-dark); 
            display: flex; min-height: 100vh; overflow-x: hidden;
        }

        /* --- Sidebar & Layout --- */
        .sidebar {
            width: var(--sidebar-w); background: var(--p-dark); color: white;
            position: fixed; top: 0; left: 0; height: 100vh; padding: 2rem 1.2rem;
            display: flex; flex-direction: column; z-index: 1000; transition: transform 0.3s ease;
        }
        .brand { 
            font-size: 1.4rem; font-weight: 800; display: flex; align-items: center; gap: 12px; 
            margin-bottom: 3rem; color: white; text-decoration: none; padding-left: 10px;
        }
        .nav-link {
            display: flex; align-items: center; gap: 14px; color: #a1a1a6;
            text-decoration: none; padding: 14px 18px; border-radius: 12px;
            margin-bottom: 5px; transition: 0.2s; font-weight: 500; font-size: 0.95rem;
        }
        .nav-link:hover { background: rgba(255,255,255,0.08); color: white; }
        .nav-link.active { background: var(--p-accent); color: white; font-weight: 600; box-shadow: 0 4px 12px rgba(0, 113, 227, 0.2); }
        .logout-link { color: #ff453a !important; margin-top: auto; }

        .main-content { 
            margin-left: var(--sidebar-w); width: calc(100% - var(--sidebar-w)); 
            padding: 2.5rem 3rem; transition: margin-left 0.3s ease, width 0.3s ease;
        }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; backdrop-filter: blur(2px); }

        /* --- Components --- */
        .page-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; gap: 20px; }
        .header-title h1 { font-size: 2rem; font-weight: 800; margin-bottom: 5px; }
        .header-title p { color: #86868b; font-size: 0.95rem; }
        .menu-toggle { display: none; font-size: 1.5rem; border: none; background: none; color: var(--p-dark); cursor: pointer; }
        
        .stat-badge {
            background: white; padding: 10px 20px; border-radius: 14px;
            box-shadow: var(--shadow); border: 1px solid rgba(0,0,0,0.04);
            text-align: right;
        }
        .stat-value { font-size: 1.5rem; font-weight: 800; color: var(--p-accent); display: block; line-height: 1.2; }
        .stat-label { font-size: 0.75rem; color: #86868b; font-weight: 600; text-transform: uppercase; }

        .tabs-container { display: flex; gap: 8px; margin-bottom: 1.5rem; overflow-x: auto; padding-bottom: 5px; }
        .tab-btn { 
            padding: 10px 20px; border-radius: 12px; text-decoration: none; 
            color: #6e6e73; font-weight: 600; font-size: 0.9rem; transition: 0.2s; white-space: nowrap; background: #eaeaef;
        }
        .tab-btn.active { background: var(--p-dark); color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }

        /* --- Table --- */
        .table-container { 
            background: white; border-radius: 20px; padding: 5px;
            box-shadow: var(--shadow); border: 1px solid rgba(0,0,0,0.02); overflow: hidden;
        }
        .table-responsive { width: 100%; overflow-x: auto; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; min-width: 900px; }
        th { background: #fafafa; padding: 18px 20px; text-align: left; font-size: 0.75rem; text-transform: uppercase; color: #86868b; font-weight: 700; border-bottom: 1px solid #f2f2f2; white-space: nowrap; }
        td { padding: 18px 20px; border-bottom: 1px solid #f9f9f9; vertical-align: middle; font-size: 0.9rem; }
        tr:hover { background: #fbfbfd; }

        .badge { padding: 6px 12px; border-radius: 8px; font-weight: 700; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 6px; }
        .bg-waiting { background: #fff4e5; color: var(--warning); border: 1px solid rgba(255, 159, 10, 0.1); }
        .bg-paid { background: #e8f7ed; color: var(--success); border: 1px solid rgba(52, 199, 89, 0.1); }
        .bg-cancelled { background: #ffebeb; color: var(--danger); border: 1px solid rgba(255, 59, 48, 0.1); }
        .bg-pre { background: #f5f5fd; color: var(--preorder); border: 1px solid rgba(88, 86, 214, 0.1); }
        
        .slip-thumb { width: 40px; height: 40px; border-radius: 8px; object-fit: cover; border: 1px solid #eee; cursor: zoom-in; transition: 0.2s; }
        .slip-thumb:hover { transform: scale(2); z-index: 10; box-shadow: 0 10px 20px rgba(0,0,0,0.1); position: relative; }
        
        .action-group { display: flex; gap: 8px; }
        .btn-icon { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; border-radius: 10px; text-decoration: none; transition: 0.2s; border: none; font-size: 0.85rem; cursor: pointer; }
        .btn-view { background: var(--p-gray); color: var(--p-dark); }
        .btn-approve { background: #e8f7ed; color: var(--success); }
        .btn-cancel { background: #ffebeb; color: var(--danger); }
        .btn-icon:hover { transform: translateY(-2px); filter: brightness(0.95); }

        /* --- Pagination CSS --- */
        .pagination { display: flex; justify-content: center; gap: 6px; margin-top: 2rem; align-items: center; flex-wrap: wrap; }
        .page-link { 
            width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; 
            border-radius: 10px; background: white; color: var(--p-dark); text-decoration: none; 
            font-weight: 600; font-size: 0.9rem; transition: 0.2s; border: 1px solid #eee;
        }
        .page-link:hover { background: var(--p-gray); border-color: #d2d2d7; }
        .page-link.active { background: var(--p-dark); color: white; border-color: var(--p-dark); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .page-link.disabled { opacity: 0.4; pointer-events: none; }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .sidebar-overlay.active { display: block; }
            .main-content { margin-left: 0; width: 100%; padding: 2rem 1.5rem; }
            .menu-toggle { display: block; }
        }
    </style>
</head>
<body>

    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <aside class="sidebar" id="sidebar">
        <a href="admin_dashboard.php" class="brand">
            <i class="fa-solid fa-bolt-lightning" style="color: var(--p-accent);"></i> SIRIT ADMIN
        </a>
        <nav class="nav-menu">
            <a href="admin_dashboard.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="admin_product.php" class="nav-link"><i class="fa-solid fa-box-archive"></i> Inventory</a>
            <a href="admin_order.php" class="nav-link active"><i class="fa-solid fa-receipt"></i> Orders</a>
            <a href="index.php" target="_blank" class="nav-link"><i class="fa-solid fa-arrow-up-right-from-square"></i> Storefront</a>
        </nav>
        <a href="logout.php" class="nav-link logout-link"><i class="fa-solid fa-power-off"></i> Sign Out</a>
    </aside>

    <main class="main-content">
        <header class="page-header">
            <div style="display:flex; align-items:center; gap:15px;">
                <button class="menu-toggle" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
                <div class="header-title">
                    <h1>Orders</h1>
                    <p>Track orders, check slips, and approve status.</p>
                </div>
            </div>
            <div class="stat-badge">
                <span class="stat-label">Total Found</span>
                <span class="stat-value"><?php echo number_format($total_orders); ?></span>
            </div>
        </header>

        <div class="tabs-container">
            <a href="admin_order.php" class="tab-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All Orders</a>
            <a href="admin_order.php?filter=waiting" class="tab-btn <?php echo $filter == 'waiting' ? 'active' : ''; ?>">Waiting</a>
            <a href="admin_order.php?filter=preorder" class="tab-btn <?php echo $filter == 'preorder' ? 'active' : ''; ?>">Pre-order</a>
            <a href="admin_order.php?filter=paid" class="tab-btn <?php echo $filter == 'paid' ? 'active' : ''; ?>">Paid</a>
            <a href="admin_order.php?filter=cancelled" class="tab-btn <?php echo $filter == 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Slip</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $is_pre = (intval($row['pre_count']) > 0);
                                $st = $row['status'];
                                $img_src = !empty($row['slip_image']) ? "image/slips/" . $row['slip_image'] : "";
                            ?>
                            <tr>
                                <td style="font-weight: 800; color: var(--p-accent);">#<?php echo str_pad($row['id'], 5, "0", STR_PAD_LEFT); ?></td>
                                <td>
                                    <div style="font-weight: 700;"><?php echo htmlspecialchars($row['cus_name']); ?></div>
                                    <div style="font-size: 0.8rem; color: #86868b;"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($row['cus_phone']); ?></div>
                                </td>
                                <td style="font-weight: 700;">฿<?php echo number_format($row['total_price']); ?></td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.85rem;"><?php echo date("d M Y", strtotime($row['order_date'])); ?></div>
                                    <div style="font-size: 0.75rem; color: #d2d2d7;"><?php echo date("H:i", strtotime($row['order_date'])); ?></div>
                                </td>
                                <td>
                                    <?php
                                        if ($st == 'waiting') echo '<span class="badge bg-waiting"><i class="fa-regular fa-clock"></i> Waiting</span>';
                                        elseif ($st == 'paid') echo $is_pre ? '<span class="badge bg-pre"><i class="fa-solid fa-cube"></i> Pre-order</span>' : '<span class="badge bg-paid"><i class="fa-solid fa-check"></i> Paid</span>';
                                        elseif ($st == 'cancelled') echo '<span class="badge bg-cancelled"><i class="fa-solid fa-xmark"></i> Cancelled</span>';
                                    ?>
                                </td>
                                <td>
                                    <?php if ($img_src): ?>
                                        <a href="<?php echo $img_src; ?>" target="_blank"><img src="<?php echo $img_src; ?>" class="slip-thumb"></a>
                                    <?php else: echo '<span style="color:#ddd;">-</span>'; endif; ?>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="admin_order_details.php?id=<?php echo $row['id']; ?>" class="btn-icon btn-view"><i class="fa-regular fa-eye"></i></a>
                                        <?php if ($st == 'waiting'): ?>
                                            <a href="admin_action.php?id=<?php echo $row['id']; ?>&act=paid" class="btn-icon btn-approve" onclick="return confirm('✅ Confirm payment?');"><i class="fa-solid fa-check"></i></a>
                                            <a href="admin_action.php?id=<?php echo $row['id']; ?>&act=cancelled" class="btn-icon btn-cancel" onclick="return confirm('❌ Cancel order?');"><i class="fa-solid fa-xmark"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 60px 20px; color:#86868b;">
                                    <i class="fa-solid fa-box-open" style="font-size: 2rem; opacity: 0.3; margin-bottom: 10px;"></i><br>No orders found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a href="?page=<?php echo max(1, $page-1); ?>&filter=<?php echo $filter; ?>" class="page-link <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                <i class="fa-solid fa-chevron-left"></i>
            </a>

            <?php 
                // แสดงหน้าแบบย่อ (เช่น 1 2 ... 5 6 7 ... 10) เพื่อไม่ให้ยาวเกินไป
                $start_loop = max(1, $page - 2);
                $end_loop = min($total_pages, $page + 2);
                
                if ($start_loop > 1) { 
                    echo '<a href="?page=1&filter='.$filter.'" class="page-link">1</a>';
                    if ($start_loop > 2) echo '<span style="color:#aaa;">...</span>';
                }

                for ($i = $start_loop; $i <= $end_loop; $i++) {
                    $active = ($i == $page) ? 'active' : '';
                    echo '<a href="?page='.$i.'&filter='.$filter.'" class="page-link '.$active.'">'.$i.'</a>';
                }

                if ($end_loop < $total_pages) {
                    if ($end_loop < $total_pages - 1) echo '<span style="color:#aaa;">...</span>';
                    echo '<a href="?page='.$total_pages.'&filter='.$filter.'" class="page-link">'.$total_pages.'</a>';
                }
            ?>

            <a href="?page=<?php echo min($total_pages, $page+1); ?>&filter=<?php echo $filter; ?>" class="page-link <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
        </div>
        <?php endif; ?>

    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.querySelector('.sidebar-overlay').classList.toggle('active');
        }
    </script>

</body>
</html>
<?php mysqli_close($conn); ?>