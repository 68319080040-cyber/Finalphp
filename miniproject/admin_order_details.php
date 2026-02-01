<?php
session_start();
require_once 'db.php';

// 1. Security Check: ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. รับค่า ID และตรวจสอบความปลอดภัย
if (!isset($_GET['id'])) {
    header("Location: admin_order.php");
    exit();
}

$order_id = intval($_GET['id']); // แปลงเป็นตัวเลขทันทีเพื่อความปลอดภัย

// 3. ดึงข้อมูลออเดอร์ (Header)
$sql_order = "SELECT o.*, 
             (SELECT COUNT(*) FROM order_details od 
              JOIN products p ON od.product_id = p.id 
              WHERE od.order_id = o.id AND (LOWER(TRIM(p.status)) LIKE '%pre%')) as pre_count
              FROM orders o WHERE o.id = '$order_id'";
$rs_order = mysqli_query($conn, $sql_order);
$order = mysqli_fetch_assoc($rs_order);

if (!$order) {
    echo "<script>alert('ไม่พบข้อมูลออเดอร์'); window.location='admin_order.php';</script>";
    exit();
}

// 4. ดึงรายการสินค้า (Items)
$sql_items = "SELECT d.*, p.name, p.image, p.type, p.status as p_status
              FROM order_details d 
              LEFT JOIN products p ON d.product_id = p.id 
              WHERE d.order_id = '$order_id'";
$rs_items = mysqli_query($conn, $sql_items);

// Map Folder ตามประเภทสินค้า (Logic เดิมของคุณ)
$category_folders = [
    'mouse'      => 'mouse/',
    'keyboard'   => 'keyboard/',
    'headphone'  => 'headphone/',
    'headset'    => 'headphone/',
    'monitor'    => 'monitor/',
    'controller' => 'controller/'
];
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo str_pad($order_id, 5, "0", STR_PAD_LEFT); ?> | SIRIT ADMIN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Anuphan:wght@400;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --p-dark: #1d1d1f;
            --p-accent: #0071e3;
            --p-gray: #f5f5f7;
            --p-border: #d2d2d7;
            --sidebar-w: 260px;
            --success: #34c759;
            --danger: #ff3b30;
            --warning: #ff9f0a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', 'Anuphan', sans-serif; background-color: #fbfbfd; color: var(--p-dark); display: flex; min-height: 100vh; }

        /* --- Sidebar (เหมือนหน้าก่อนหน้า) --- */
        .sidebar {
            width: var(--sidebar-w); background: var(--p-dark); color: white;
            position: fixed; height: 100vh; padding: 2.5rem 1.2rem;
            display: flex; flex-direction: column; z-index: 1000;
        }
        .brand { 
            font-size: 1.5rem; font-weight: 800; display: flex; align-items: center; gap: 12px; 
            margin-bottom: 3.5rem; color: white; text-decoration: none; padding-left: 10px;
        }
        .nav-link {
            display: flex; align-items: center; gap: 14px; color: #a1a1a6;
            text-decoration: none; padding: 16px 18px; border-radius: 14px;
            margin-bottom: 8px; transition: 0.3s; font-weight: 600;
        }
        .nav-link:hover { background: rgba(255,255,255,0.08); color: white; }
        .nav-link.active { background: var(--p-accent); color: white; box-shadow: 0 10px 20px rgba(0, 113, 227, 0.3); }
        .sign-out { color: #ff453a !important; margin-top: auto; }

        /* --- Main Content --- */
        .main-content { margin-left: var(--sidebar-w); width: calc(100% - var(--sidebar-w)); padding: 3rem 4rem; }
        
        /* --- Top Bar --- */
        .top-bar { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
        .btn-back { 
            text-decoration: none; color: #86868b; font-weight: 700; font-size: 0.9rem;
            display: inline-flex; align-items: center; gap: 8px; transition: 0.2s;
            background: white; padding: 10px 20px; border-radius: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }
        .btn-back:hover { color: var(--p-dark); transform: translateX(-3px); }

        .order-id-title { font-size: 2rem; font-weight: 800; letter-spacing: -1px; margin-bottom: 5px; }
        .order-meta { color: #86868b; font-size: 0.9rem; display: flex; align-items: center; gap: 10px; }

        /* --- Grid Layout --- */
        .order-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }

        /* --- Card Styles --- */
        .card { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); border: 1px solid rgba(0,0,0,0.03); margin-bottom: 30px; }
        .card-header { display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid #f5f5f7; }
        .card-title { font-size: 1.1rem; font-weight: 800; color: var(--p-dark); }
        
        /* --- Table --- */
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 10px; font-size: 0.75rem; color: #86868b; text-transform: uppercase; font-weight: 700; }
        td { padding: 15px 10px; border-bottom: 1px solid #f5f5f7; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        
        .product-img { width: 60px; height: 60px; object-fit: contain; background: #f9f9f9; border-radius: 12px; padding: 5px; }
        .prod-name { font-weight: 700; margin-bottom: 4px; display: block; }
        .prod-type { font-size: 0.75rem; color: #86868b; background: #f5f5f7; padding: 2px 8px; border-radius: 6px; }

        /* --- Total Section --- */
        .total-section { margin-top: 20px; padding-top: 20px; border-top: 2px dashed #f5f5f7; }
        .total-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 0.95rem; color: #555; }
        .grand-total { font-size: 1.4rem; font-weight: 800; color: var(--p-accent); margin-top: 10px; }

        /* --- Forms & Inputs --- */
        .status-select { 
            width: 100%; padding: 14px; border-radius: 14px; border: 1px solid #e1e1e6; 
            font-family: inherit; font-weight: 600; margin-bottom: 15px; font-size: 0.95rem; 
            appearance: none; background: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%230071e3%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E") no-repeat right 1rem center;
            background-size: 12px;
        }
        .btn-save { 
            width: 100%; background: var(--p-dark); color: white; border: none; padding: 16px; 
            border-radius: 14px; font-weight: 700; cursor: pointer; transition: 0.3s; font-size: 1rem;
        }
        .btn-save:hover { background: var(--p-accent); box-shadow: 0 5px 15px rgba(0, 113, 227, 0.3); }

        .slip-preview { width: 100%; border-radius: 16px; border: 1px solid #eee; transition: 0.3s; cursor: zoom-in; }
        .slip-preview:hover { transform: scale(1.02); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }

        /* --- Badges --- */
        .status-badge { display: inline-block; padding: 8px 16px; border-radius: 30px; font-size: 0.85rem; font-weight: 700; }
        
        /* --- Responsive --- */
        @media (max-width: 1024px) { 
            .order-grid { grid-template-columns: 1fr; } 
            .main-content { padding: 2rem; }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="#" class="brand">
            <i class="fa-solid fa-shield-halved" style="color: var(--p-accent);"></i> SIRIT ADMIN
        </a>
        <nav class="nav-menu">
            <a href="admin_dashboard.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="admin_product.php" class="nav-link"><i class="fa-solid fa-box-archive"></i> Inventory</a>
            <a href="admin_order.php" class="nav-link active"><i class="fa-solid fa-receipt"></i> Orders</a>
            <a href="index.php" target="_blank" class="nav-link"><i class="fa-solid fa-arrow-up-right-from-square"></i> Storefront</a>
        </nav>
        <a href="logout.php" class="nav-link sign-out"><i class="fa-solid fa-power-off"></i> Sign Out</a>
    </aside>

    <main class="main-content">
        
        <div class="top-bar">
            <div>
                <a href="admin_order.php" class="btn-back"><i class="fas fa-chevron-left"></i> Back to Orders</a>
                <div style="margin-top: 20px;">
                    <h1 class="order-id-title">Order #<?php echo str_pad($order['id'], 5, "0", STR_PAD_LEFT); ?></h1>
                    <div class="order-meta">
                        <span><i class="fa-regular fa-calendar"></i> <?php echo date("d M Y", strtotime($order['order_date'])); ?></span>
                        <span>•</span>
                        <span><i class="fa-regular fa-clock"></i> <?php echo date("H:i", strtotime($order['order_date'])); ?></span>
                    </div>
                </div>
            </div>
            <button onclick="window.print()" style="background:white; border:1px solid #d2d2d7; padding:10px 15px; border-radius:12px; cursor:pointer; font-weight:600; color:#555;">
                <i class="fa-solid fa-print"></i> Print
            </button>
        </div>

        <div class="order-grid">
            <div class="left-col">
                <div class="card">
                    <div class="card-header">
                        <i class="fa-solid fa-bag-shopping" style="color: var(--p-accent); font-size: 1.2rem;"></i>
                        <span class="card-title">Order Items</span>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th width="80">Product</th>
                                <th>Description</th>
                                <th style="text-align:right;">Price</th>
                                <th style="text-align:center;">Qty</th>
                                <th style="text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($rs_items, 0); 
                            while($item = mysqli_fetch_assoc($rs_items)): 
                                $sum = $item['price'] * $item['quantity'];
                                $type = isset($item['type']) ? strtolower(trim($item['type'])) : '';
                                $folder = isset($category_folders[$type]) ? $category_folders[$type] : ''; 
                                $img_src = "image/" . $folder . $item['image'];
                            ?>
                            <tr>
                                <td>
                                    <img src="<?php echo $img_src; ?>" class="product-img" onerror="this.src='image/no-image.png'">
                                </td>
                                <td>
                                    <span class="prod-name"><?php echo htmlspecialchars($item['name']); ?></span>
                                    <span class="prod-type"><?php echo strtoupper($item['type']); ?></span>
                                    <?php if($item['p_status'] == 'preorder'): ?>
                                        <span style="color: #5856d6; font-size: 0.7rem; font-weight: 800; margin-left: 5px;">PRE-ORDER</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:right;">฿<?php echo number_format($item['price']); ?></td>
                                <td style="text-align:center; font-weight: 600;"><?php echo $item['quantity']; ?></td>
                                <td style="text-align:right; font-weight: 700;">฿<?php echo number_format($sum); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <div class="total-section">
                        <div class="total-row">
                            <span>Subtotal</span>
                            <span>฿<?php echo number_format($order['total_price'], 2); ?></span>
                        </div>
                        <div class="total-row grand-total">
                            <span>Grand Total</span>
                            <span>฿<?php echo number_format($order['total_price'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <i class="fa-solid fa-location-dot" style="color: var(--p-accent); font-size: 1.2rem;"></i>
                        <span class="card-title">Shipping Details</span>
                    </div>
                    <div style="display: flex; gap: 20px; align-items: flex-start;">
                        <div style="background: #e8f2ff; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--p-accent);">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div>
                            <p style="font-weight: 800; font-size: 1.1rem; margin-bottom: 5px;"><?php echo htmlspecialchars($order['cus_name']); ?></p>
                            <p style="color: #555; margin-bottom: 5px;"><i class="fa-solid fa-phone" style="font-size: 0.8rem; width: 20px;"></i> <?php echo htmlspecialchars($order['cus_phone']); ?></p>
                            <div style="background: #f9f9f9; padding: 15px; border-radius: 12px; margin-top: 10px; border: 1px solid #eee; line-height: 1.6;">
                                <?php echo nl2br(htmlspecialchars($order['cus_address'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-col">
                <div class="card" style="border: 2px solid var(--p-accent);">
                    <div class="card-header">
                        <i class="fa-solid fa-pen-to-square" style="color: var(--p-accent); font-size: 1.2rem;"></i>
                        <span class="card-title">Update Status</span>
                    </div>
                    
                    <div style="text-align: center; margin-bottom: 20px;">
                        <?php 
                            if($order['status']=='waiting') echo '<span class="status-badge" style="background:#fff4e5; color:#ff9f0a;">Waiting for Payment</span>';
                            elseif($order['status']=='paid') echo '<span class="status-badge" style="background:#e8f7ed; color:#34c759;">Payment Received</span>';
                            elseif($order['status']=='cancelled') echo '<span class="status-badge" style="background:#ffebeb; color:#ff3b30;">Cancelled</span>';
                        ?>
                    </div>

                    <form action="admin_order_save.php" method="POST">
                        <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                        
                        <label style="display:block; margin-bottom: 8px; font-size: 0.85rem; font-weight: 700; color: #86868b;">Change Status To:</label>
                        <select name="status" class="status-select">
                            <option value="waiting" <?php if($order['status']=='waiting') echo 'selected'; ?>>⏳ Waiting (รอตรวจสอบ)</option>
                            <option value="paid" <?php if($order['status']=='paid') echo 'selected'; ?>>✅ Paid (ชำระเงินแล้ว)</option>
                            <option value="cancelled" <?php if($order['status']=='cancelled') echo 'selected'; ?>>❌ Cancelled (ยกเลิก)</option>
                        </select>
                        <button type="submit" class="btn-save">Save Changes</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header">
                        <i class="fa-solid fa-receipt" style="color: var(--p-accent); font-size: 1.2rem;"></i>
                        <span class="card-title">Payment Slip</span>
                    </div>
                    <?php if(!empty($order['slip_image'])): ?>
                        <a href="image/slips/<?php echo $order['slip_image']; ?>" target="_blank">
                            <img src="image/slips/<?php echo $order['slip_image']; ?>" class="slip-preview" onerror="this.src='https://cdn-icons-png.flaticon.com/512/4054/4054617.png'">
                        </a>
                        <p style="text-align: center; color: #aaa; font-size: 0.8rem; margin-top: 10px;">Click to enlarge</p>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px; color: #d2d2d7; background: #f9f9f9; border-radius: 16px;">
                            <i class="fa-solid fa-image-slash fa-3x"></i>
                            <p style="margin-top: 10px; font-weight: 600;">No Slip Uploaded</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </main>
</body>
</html>