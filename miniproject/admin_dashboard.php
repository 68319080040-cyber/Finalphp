<?php 
session_start();
require_once 'db.php'; 

// --- 1. Security Check: ตรวจสอบสิทธิ์ Admin ---
// ต้องมีทั้ง user_id และ role ต้องเป็น 'admin'
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // ถ้าไม่ใช่ admin ให้ดีดออกไปหน้า login หรือหน้าแรก
    header('Location: login.php?error=access_denied');
    exit();
}

// --- 2. Data Fetching (Optimization) ---

// ดึงยอดขายรวม (เฉพาะที่จ่ายเงินแล้ว)
$sql_sales = "SELECT COALESCE(SUM(total_price), 0) as total FROM orders WHERE status = 'paid'";
$res_sales = mysqli_query($conn, $sql_sales);
$total_sales = mysqli_fetch_assoc($res_sales)['total'];

// ดึงจำนวนออเดอร์ที่รอตรวจสอบ
$sql_waiting = "SELECT COUNT(*) as count FROM orders WHERE status = 'waiting'";
$res_waiting = mysqli_query($conn, $sql_waiting);
$waiting_orders = mysqli_fetch_assoc($res_waiting)['count'];

// ดึงจำนวนสินค้าทั้งหมด
$sql_products = "SELECT COUNT(*) as count FROM products";
$res_products = mysqli_query($conn, $sql_products);
$total_products = mysqli_fetch_assoc($res_products)['count'];

// ดึงจำนวนลูกค้า (สมมติว่า role user ทั่วไปคือ 'customer' หรือไม่ใช่ 'admin')
$sql_users = "SELECT COUNT(*) as count FROM users WHERE role != 'admin'"; 
$res_users = mysqli_query($conn, $sql_users);
$total_users = mysqli_fetch_assoc($res_users)['count'];

// ดึงออเดอร์ล่าสุด 5 รายการ
$sql_recent = "SELECT * FROM orders ORDER BY order_date DESC LIMIT 5";
$rs_recent = mysqli_query($conn, $sql_recent);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SIRIT ADMIN</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Anuphan:wght@400;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --p-dark: #1d1d1f;
            --p-accent: #0071e3;
            --p-gray: #f5f5f7;
            --sidebar-w: 260px;
            --success: #34c759;
            --info: #0071e3;
            --warning: #ff9f0a;
            --danger: #ff3b30;
            --shadow: 0 4px 24px rgba(0,0,0,0.04);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Plus Jakarta Sans', 'Anuphan', sans-serif; 
            background-color: #fbfbfd; 
            color: var(--p-dark); 
            display: flex; 
            min-height: 100vh; 
            overflow-x: hidden; /* ป้องกัน scroll แนวนอน */
        }

        /* --- Sidebar --- */
        .sidebar {
            width: var(--sidebar-w); 
            background: var(--p-dark); 
            color: white;
            position: fixed; 
            top: 0; left: 0; height: 100vh; 
            padding: 2rem 1.2rem;
            display: flex; flex-direction: column; 
            z-index: 1000;
            transition: transform 0.3s ease;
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
        .sign-out { color: #ff453a !important; margin-top: auto; }

        /* --- Mobile Overlay --- */
        .sidebar-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); z-index: 999;
            backdrop-filter: blur(2px);
        }

        /* --- Main Content --- */
        .main-content { 
            margin-left: var(--sidebar-w); 
            width: calc(100% - var(--sidebar-w)); 
            padding: 2.5rem 3rem; 
            transition: margin-left 0.3s ease, width 0.3s ease;
        }
        
        /* Header & Mobile Toggle */
        .page-header { margin-bottom: 2.5rem; display: flex; align-items: center; gap: 15px; }
        .menu-toggle { 
            display: none; font-size: 1.5rem; cursor: pointer; color: var(--p-dark); background: none; border: none; 
        }
        .header-text h1 { font-size: 2rem; font-weight: 800; letter-spacing: -0.5px; margin-bottom: 5px; }
        .header-text p { color: #86868b; font-size: 0.95rem; }

        /* --- Stats Grid --- */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
            gap: 20px; 
            margin-bottom: 40px;
        }
        .stat-card { 
            background: white; padding: 24px; border-radius: 20px; 
            box-shadow: var(--shadow); border: 1px solid rgba(0,0,0,0.02);
            transition: transform 0.2s ease;
        }
        .stat-card:hover { transform: translateY(-3px); }

        .icon-box { 
            width: 45px; height: 45px; border-radius: 12px; 
            display: flex; align-items: center; justify-content: center; 
            font-size: 1.1rem; margin-bottom: 1rem;
        }

        .stat-card h3 { font-size: 1.6rem; font-weight: 800; margin-bottom: 2px; }
        .stat-card p { color: #86868b; font-size: 0.8rem; font-weight: 600; }

        .bg-success { background: #e8f7ed; color: var(--success); }
        .bg-info { background: #e1f2ff; color: var(--info); }
        .bg-warning { background: #fff4e5; color: var(--warning); }
        .bg-danger { background: #ffebeb; color: var(--danger); }

        /* --- Recent Orders Table --- */
        .section-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; }
        
        .table-container { 
            background: white; border-radius: 20px; padding: 5px; 
            box-shadow: var(--shadow); border: 1px solid rgba(0,0,0,0.02); 
            overflow: hidden; /* Important for border-radius */
        }
        
        /* Table Responsive Wrapper */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch; /* Smooth scroll on mobile */
            padding: 0 20px 20px 20px;
        }

        table { width: 100%; border-collapse: collapse; min-width: 600px; /* บังคับความกว้างขั้นต่ำ */ }
        th { text-align: left; padding: 18px 10px; font-size: 0.75rem; color: #86868b; text-transform: uppercase; font-weight: 700; border-bottom: 1px solid #f5f5f7; white-space: nowrap; }
        td { padding: 18px 10px; border-bottom: 1px solid #f5f5f7; vertical-align: middle; font-size: 0.9rem; font-weight: 500; }
        tr:last-child td { border-bottom: none; }
        
        .status-badge { padding: 5px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; display: inline-block; white-space: nowrap; }
        
        .btn-view { 
            text-decoration: none; background: white; border: 1px solid #d2d2d7; color: var(--p-dark); 
            padding: 6px 14px; border-radius: 8px; font-size: 0.75rem; font-weight: 600; 
            transition: 0.1s; display: inline-block;
        }
        .btn-view:hover { background: var(--p-gray); border-color: #999; }

        /* --- Responsive Design (Mobile/Tablet) --- */
        @media (max-width: 992px) {
            .sidebar { 
                transform: translateX(-100%); /* ซ่อน Sidebar */
            }
            .sidebar.active { 
                transform: translateX(0); /* แสดง Sidebar */
            }
            .main-content { 
                margin-left: 0; width: 100%; padding: 2rem 1.5rem; 
            }
            .menu-toggle { display: block; } /* แสดงปุ่ม Hamburger */
            
            /* แสดง Overlay เมื่อเปิดเมนู */
            .sidebar-overlay.active { display: block; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; } /* เรียงการ์ดแนวตั้งบนมือถือ */
            .header-text h1 { font-size: 1.6rem; }
        }
    </style>
</head>
<body>

    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <aside class="sidebar" id="sidebar">
        <a href="#" class="brand">
            <i class="fa-solid fa-shield-halved" style="color: var(--p-accent);"></i> SIRIT ADMIN
        </a>
        <nav class="nav-menu">
            <a href="admin_dashboard.php" class="nav-link active"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="admin_product.php" class="nav-link"><i class="fa-solid fa-box-archive"></i> Inventory</a>
            <a href="admin_order.php" class="nav-link"><i class="fa-solid fa-receipt"></i> Orders</a>
            <a href="index.php" target="_blank" class="nav-link"><i class="fa-solid fa-arrow-up-right-from-square"></i> Storefront</a>
        </nav>
        <a href="logout.php" class="nav-link sign-out"><i class="fa-solid fa-power-off"></i> Sign Out</a>
    </aside>

    <main class="main-content">
        <header class="page-header">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>
            
            <div class="header-text">
                <h1>Dashboard</h1>
                <p>Overview of your store performance.</p>
            </div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon-box bg-success"><i class="fa-solid fa-sack-dollar"></i></div>
                <h3>฿<?php echo number_format($total_sales, 2); ?></h3>
                <p>Total Revenue (Paid)</p>
            </div>

            <div class="stat-card">
                <div class="icon-box bg-warning"><i class="fa-solid fa-clock"></i></div>
                <h3><?php echo number_format($waiting_orders); ?></h3>
                <p>Pending Orders</p>
            </div>

            <div class="stat-card">
                <div class="icon-box bg-info"><i class="fa-solid fa-cubes"></i></div>
                <h3><?php echo number_format($total_products); ?></h3>
                <p>Products</p>
            </div>

            <div class="stat-card">
                <div class="icon-box bg-danger"><i class="fa-solid fa-users"></i></div>
                <h3><?php echo number_format($total_users); ?></h3>
                <p>Customers</p>
            </div>
        </div>

        <div class="section-title">
            <i class="fa-solid fa-clock-rotate-left" style="color: var(--p-accent);"></i> Recent Orders
        </div>
        
        <div class="table-container">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($rs_recent) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($rs_recent)): ?>
                            <tr>
                                <td style="font-weight: 700;">#<?php echo str_pad($row['id'], 5, "0", STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($row['cus_name']); ?></td>
                                <td style="color: #86868b;"><?php echo date("d M, H:i", strtotime($row['order_date'])); ?></td>
                                <td style="font-weight: 700;">฿<?php echo number_format($row['total_price']); ?></td>
                                <td>
                                    <?php 
                                        // แสดง Badge สีตามสถานะ
                                        if($row['status'] == 'waiting') echo '<span class="status-badge bg-warning">Waiting</span>';
                                        else if($row['status'] == 'paid') echo '<span class="status-badge bg-success">Paid</span>';
                                        else if($row['status'] == 'cancelled') echo '<span class="status-badge bg-danger">Cancelled</span>';
                                        else echo '<span class="status-badge bg-info">'.$row['status'].'</span>';
                                    ?>
                                </td>
                                <td>
                                    <a href="admin_order_details.php?id=<?php echo $row['id']; ?>" class="btn-view">Detail</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center; padding: 40px; color: #aaa;">No orders found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            
            // ป้องกันการเลื่อนหน้าจอหลักเมื่อเปิดเมนู
            if (sidebar.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = 'auto';
            }
        }
    </script>
</body>
</html>