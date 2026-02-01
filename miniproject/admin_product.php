<?php 
session_start();
require_once 'db.php'; 

// --- 1. Security Check: ตรวจสอบสิทธิ์ Admin (แบบเข้มงวด) ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php?error=access_denied');
    exit();
}

// Config โฟลเดอร์รูปตาม Category
$category_folders = [
    'mouse' => 'mouse/', 
    'keyboard' => 'keyboard/', 
    'headphone' => 'headphone/',
    'headset' => 'headphone/', 
    'monitor' => 'monitor/', 
    'controller' => 'controller/'
];
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory | SIRIT ADMIN</title>
    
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
            --shadow: 0 4px 24px rgba(0,0,0,0.04);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Plus Jakarta Sans', 'Anuphan', sans-serif; 
            background-color: #fbfbfd; 
            color: var(--p-dark); 
            display: flex; 
            min-height: 100vh; 
            overflow-x: hidden;
        }

        /* --- Sidebar --- */
        .sidebar {
            width: var(--sidebar-w); 
            background: var(--p-dark); 
            color: white;
            position: fixed; top: 0; left: 0; height: 100vh; 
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
        .logout-link { color: #ff453a !important; margin-top: auto; }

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
        
        /* Header Section */
        .page-header { 
            display: flex; justify-content: space-between; align-items: flex-end; 
            margin-bottom: 2.5rem; gap: 20px;
        }
        .header-left { display: flex; align-items: center; gap: 15px; }
        .menu-toggle { display: none; font-size: 1.5rem; cursor: pointer; background: none; border: none; color: var(--p-dark); }
        
        .header-title h1 { font-size: 2rem; font-weight: 800; letter-spacing: -0.5px; margin-bottom: 5px; }
        .header-title p { color: #86868b; font-size: 0.95rem; }

        .btn-add { 
            background: var(--p-dark); color: white; padding: 12px 24px; 
            text-decoration: none; border-radius: 12px; font-weight: 600; font-size: 0.9rem;
            transition: 0.2s; display: inline-flex; align-items: center; gap: 8px; white-space: nowrap;
        }
        .btn-add:hover { background: var(--p-accent); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,113,227,0.3); }

        /* --- Inventory Table --- */
        .table-container { 
            background: white; border-radius: 20px; padding: 5px;
            box-shadow: var(--shadow); border: 1px solid rgba(0,0,0,0.02); 
            overflow: hidden;
        }
        
        /* Table Responsive Wrapper */
        .table-responsive {
            width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;
            padding-bottom: 10px;
        }

        table { width: 100%; border-collapse: collapse; min-width: 800px; /* บังคับความกว้างขั้นต่ำ */ }
        
        th { 
            background: #fafafa; padding: 18px 20px; text-align: left; 
            font-size: 0.75rem; text-transform: uppercase; color: #86868b; letter-spacing: 0.5px; font-weight: 700;
            border-bottom: 1px solid #f2f2f2; white-space: nowrap;
        }
        td { padding: 16px 20px; border-bottom: 1px solid #f9f9f9; vertical-align: middle; font-size: 0.9rem; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: #fbfbfd; }

        /* Product Info Styling */
        .product-info { display: flex; align-items: center; gap: 15px; }
        .img-thumb { 
            width: 50px; height: 50px; object-fit: contain; 
            background: #fff; border-radius: 10px; border: 1px solid #eee; padding: 2px;
        }
        
        /* Badges */
        .badge { 
            padding: 6px 12px; border-radius: 8px; font-weight: 700; font-size: 0.75rem;
            display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
        }
        .badge::before { content: ""; width: 6px; height: 6px; border-radius: 50%; }
        
        .bg-success { background: #e8f7ed; color: var(--success); }
        .bg-success::before { background: var(--success); }
        
        .bg-warning { background: #fff4e5; color: var(--warning); }
        .bg-warning::before { background: var(--warning); }
        
        .bg-danger { background: #ffebeb; color: var(--danger); }
        .bg-danger::before { background: var(--danger); }

        /* Actions */
        .action-group { display: flex; gap: 8px; justify-content: flex-end; }
        .btn-icon { 
            width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; 
            border-radius: 10px; text-decoration: none; transition: 0.2s; border: none; cursor: pointer;
            font-size: 0.9rem;
        }
        .edit-btn { background: var(--p-gray); color: var(--p-dark); }
        .edit-btn:hover { background: #e1e1e6; }
        .del-btn { background: #ffebeb; color: var(--danger); }
        .del-btn:hover { background: #ffdede; }

        .empty-state { padding: 80px 20px; text-align: center; color: #86868b; }

        /* --- Responsive Design --- */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .sidebar-overlay.active { display: block; }
            .main-content { margin-left: 0; width: 100%; padding: 2rem 1.5rem; }
            .menu-toggle { display: block; }
        }

        @media (max-width: 600px) {
            .page-header { flex-direction: column; align-items: flex-start; gap: 15px; }
            .btn-add { width: 100%; justify-content: center; }
            .header-left { width: 100%; }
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
            <a href="admin_product.php" class="nav-link active"><i class="fa-solid fa-box-archive"></i> Inventory</a>
            <a href="admin_order.php" class="nav-link"><i class="fa-solid fa-receipt"></i> Orders</a>
            <a href="index.php" target="_blank" class="nav-link"><i class="fa-solid fa-arrow-up-right-from-square"></i> Storefront</a>
        </nav>
        <a href="logout.php" class="nav-link logout-link"><i class="fa-solid fa-power-off"></i> Sign Out</a>
    </aside>

    <main class="main-content">
        <header class="page-header">
            <div class="header-left">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="header-title">
                    <h1>Inventory</h1>
                    <p>Manage your products and stock.</p>
                </div>
            </div>
            
            <a href="admin_product_form.php" class="btn-add">
                <i class="fa-solid fa-plus"></i> Add Product
            </a>
        </header>

        <div class="table-container">
            <div class="table-responsive">
                <?php
                // Query เฉพาะ Column ที่จำเป็น
                $sql = "SELECT id, name, type, price, amount, image FROM products ORDER BY id DESC";
                $result = mysqli_query($conn, $sql);

                if (mysqli_num_rows($result) > 0) { 
                ?>
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        while ($row = mysqli_fetch_assoc($result)) {
                            $type = strtolower(trim($row['type']));
                            $folder = isset($category_folders[$type]) ? $category_folders[$type] : '';
                            // เช็คว่ามีรูปหรือไม่ ถ้าไม่มีให้ใช้รูป placeholder
                            $img_path = "image/" . $folder . $row['image'];
                            
                            $amount = intval($row['amount']);
                            if($amount <= 0) {
                                $badge_class = 'bg-danger'; $badge_text = 'Out of Stock';
                            } elseif ($amount <= 5) {
                                $badge_class = 'bg-warning'; $badge_text = "Low ($amount)";
                            } else {
                                $badge_class = 'bg-success'; $badge_text = "In Stock ($amount)";
                            }
                        ?>
                        <tr>
                            <td>
                                <div class="product-info">
                                    <img src="<?php echo $img_path; ?>" class="img-thumb" onerror="this.src='https://placehold.co/100x100?text=No+Img'">
                                    <div>
                                        <div style="font-weight: 700; font-size: 0.95rem; color: var(--p-dark);"><?php echo htmlspecialchars($row['name']); ?></div>
                                        <div style="font-size: 0.75rem; color: #86868b; margin-top: 2px;">ID: #<?php echo str_pad($row['id'], 4, "0", STR_PAD_LEFT); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span style="text-transform: capitalize; font-size: 0.85rem; font-weight: 600; color: #6e6e73;">
                                    <?php echo htmlspecialchars($row['type']); ?>
                                </span>
                            </td>
                            <td style="font-weight: 700;">฿<?php echo number_format($row['price']); ?></td>
                            <td>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo $badge_text; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="admin_product_form.php?id=<?php echo $row['id']; ?>" class="btn-icon edit-btn" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <a href="admin_product_save.php?act=del&id=<?php echo $row['id']; ?>" class="btn-icon del-btn" title="Delete" onclick="return confirm('⚠️ Are you sure you want to delete this product?');">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <?php } else { ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-box-open" style="font-size: 3rem; color: #e5e5e5; margin-bottom: 15px;"></i>
                        <h3>No Products Found</h3>
                        <p style="margin-bottom: 20px;">Start by adding your first product to the inventory.</p>
                    </div>
                <?php } ?>
            </div>
        </div>
    </main>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            
            document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : 'auto';
        }
    </script>

</body>
</html>
<?php mysqli_close($conn); ?>