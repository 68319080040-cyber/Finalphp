<?php 
// ไม่ต้อง start_session ตรงนี้ เพราะ header.php ทำหน้าที่นั้นแล้ว
// ดึง Header มาใช้ (ได้ทั้ง Navbar, CSS หลัก, และ DB Connection)
require_once 'header.php'; 

// --- รับค่า Filter และ Search ---
// ใช้ trim เพื่อตัดช่องว่างที่อาจติดมา
$cat = isset($_GET['cat']) ? trim($_GET['cat']) : 'all';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : "";

// --- เตรียม Query (Secure Way) ---
// ใช้เทคนิค Dynamic Query Building เพื่อรองรับทั้ง Category และ Search พร้อมกัน
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = "";

if ($cat !== 'all') {
    $sql .= " AND type = ?";
    $types .= "s";
    $params[] = $cat;
}

if (!empty($search_query)) {
    $sql .= " AND name LIKE ?";
    $types .= "s";
    $params[] = "%" . $search_query . "%";
}

$sql .= " ORDER BY id DESC";

// สร้าง Statement
$stmt = $conn->prepare($sql);

// ถ้ามีการส่งค่า (types ไม่ว่าง) ให้ Bind params
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<style>
    /* --- Layout Specifics --- */
    .main-container { display: flex; max-width: 1440px; margin: 0 auto; padding: 40px; min-height: 80vh; }
    
    /* Sidebar */
    .sidebar { width: 260px; flex-shrink: 0; position: sticky; top: 100px; height: fit-content; }
    .sidebar h3 { font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 24px; color: #86868b; }
    .category-list { list-style: none; }
    .category-list li { margin-bottom: 8px; }
    .category-list a { 
        display: block; padding: 12px 16px; color: #1d1d1f; 
        text-decoration: none; font-size: 0.95rem; font-weight: 500; border-radius: 12px; transition: 0.3s; 
    }
    .category-list a:hover { background: rgba(0,0,0,0.03); }
    .category-list a.active { background: #000; color: #fff; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

    .content-area { flex: 1; padding-left: 60px; }
    .page-title { font-size: 2.5rem; font-weight: 800; letter-spacing: -1px; margin-bottom: 10px; color: #000; }
    .page-subtitle { color: #86868b; margin-bottom: 40px; font-size: 1rem; }

    /* Product Grid & Card */
    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 30px; }
    .product-card { 
        background: #fff; border-radius: 20px; overflow: hidden; 
        transition: all 0.4s ease;
        display: flex; flex-direction: column; border: 1px solid rgba(0,0,0,0.04);
        position: relative;
    }
    .product-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.06); }
    
    .img-box { 
        width: 100%; aspect-ratio: 1/1; background: #fbfbfd; display: flex; 
        align-items: center; justify-content: center; position: relative; overflow: hidden;
    }
    .img-box img { width: 80%; height: 80%; object-fit: contain; transition: 0.6s cubic-bezier(0.34, 1.56, 0.64, 1); }
    .product-card:hover .img-box img { transform: scale(1.1); }

    .details { padding: 20px; flex: 1; display: flex; flex-direction: column; }
    .p-cat { font-size: 0.75rem; color: #86868b; text-transform: uppercase; font-weight: 700; margin-bottom: 4px; }
    .p-name a { 
        font-size: 1.05rem; color: #1d1d1f; text-decoration: none; font-weight: 600;
        line-height: 1.4; transition: 0.2s; display: block; margin-bottom: 8px;
    }
    .p-name a:hover { color: #0071e3; }
    
    .p-price { font-size: 1.1rem; font-weight: 700; color: #000; margin-top: auto; padding-top: 15px; display: flex; justify-content: space-between; align-items: center;}
    
    /* Add Button (Minimal style) */
    .btn-icon-add {
        width: 36px; height: 36px; border-radius: 50%; background: #f5f5f7; 
        display: flex; align-items: center; justify-content: center; 
        color: #1d1d1f; border: none; cursor: pointer; transition: 0.2s;
    }
    .btn-icon-add:hover { background: #000; color: #fff; }
    .btn-out-sm { background: #eee; color: #ccc; cursor: not-allowed; }

    /* Badges */
    .badge { 
        position: absolute; top: 15px; left: 15px; padding: 4px 10px; 
        border-radius: 6px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; 
        z-index: 10; background: rgba(255,255,255,0.95); box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .bg-pre { color: #0071e3; border: 1px solid rgba(0,113,227,0.2); }
    .bg-out { color: #ff3b30; border: 1px solid rgba(255,59,48,0.2); }

    /* No Result */
    .no-result { grid-column: 1 / -1; text-align: center; padding: 60px; color: #86868b; }

    @media (max-width: 992px) {
        .main-container { flex-direction: column; padding: 20px; }
        .sidebar { width: 100%; position: relative; top: 0; margin-bottom: 30px; overflow-x: auto; }
        .category-list { display: flex; gap: 10px; padding-bottom: 5px; }
        .category-list a { white-space: nowrap; background: #fff; border: 1px solid #eee; }
        .content-area { padding-left: 0; }
    }
</style>

<div class="main-container">
    <aside class="sidebar">
        <h3>Collections</h3>
        <ul class="category-list">
            <li><a href="product.php?cat=all" class="<?php echo ($cat == 'all') ? 'active' : ''; ?>">All Masterpieces</a></li>
            <li><a href="product.php?cat=mouse" class="<?php echo ($cat == 'mouse') ? 'active' : ''; ?>">Gaming Mice</a></li>
            <li><a href="product.php?cat=keyboard" class="<?php echo ($cat == 'keyboard') ? 'active' : ''; ?>">Keyboards</a></li>
            <li><a href="product.php?cat=headphone" class="<?php echo ($cat == 'headphone') ? 'active' : ''; ?>">Audio & Sound</a></li>
            <li><a href="product.php?cat=monitor" class="<?php echo ($cat == 'monitor') ? 'active' : ''; ?>">Monitors</a></li>
            <li><a href="product.php?cat=accessory" class="<?php echo ($cat == 'accessory') ? 'active' : ''; ?>">Accessories</a></li>
        </ul>
    </aside>

    <main class="content-area">
        <h1 class="page-title">
            <?php 
                if(!empty($search_query)) echo "Search: \"" . htmlspecialchars($search_query) . "\"";
                elseif($cat == 'all') echo "The Collections";
                else echo ucfirst($cat) . " Series";
            ?>
        </h1>
        <p class="page-subtitle">
            <?php echo $result->num_rows; ?> products found
        </p>

        <div class="product-grid">
            <?php
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $qty = (int)$row['amount'];
                    $status = $row['status'] ?? 'ready';
                    
                    // Logic จัดการ path รูปภาพ
                    $folder = strtolower($row['type']);
                    // map folder กรณีชื่อใน db ไม่ตรงกับชื่อโฟลเดอร์จริง
                    if($folder == 'headset') $folder = 'headphone'; 
                    $img_path = "image/".$folder."/".$row['image'];
            ?>
                <div class="product-card">
                    <div class="img-box">
                        <?php if ($status == 'preorder'): ?>
                            <span class="badge bg-pre">Pre-order</span>
                        <?php elseif ($qty == 0): ?>
                            <span class="badge bg-out">Sold Out</span>
                        <?php endif; ?>
                        
                        <a href="product_detail.php?id=<?php echo $row['id']; ?>">
                            <img src="<?php echo $img_path; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" onerror="this.src='image/no-image.png';">
                        </a>
                    </div>
                    
                    <div class="details">
                        <div class="p-cat"><?php echo htmlspecialchars($row['type']); ?></div>
                        <div class="p-name">
                            <a href="product_detail.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></a>
                        </div>
                        
                        <div class="p-price">
                            <span>฿<?php echo number_format($row['price']); ?></span>
                            
                            <?php if ($qty > 0 || $status == 'preorder'): ?>
                                <button onclick="checkAuthAndAdd(<?php echo $row['id']; ?>)" class="btn-icon-add" title="Add to Cart">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            <?php else: ?>
                                <button class="btn-icon-add btn-out-sm" disabled><i class="fa-solid fa-slash"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php 
                } // end while
            } else {
                echo '<div class="no-result"><i class="fa-regular fa-folder-open" style="font-size: 3rem; margin-bottom: 15px;"></i><br>No products found matching your criteria.</div>';
            }
            ?>
        </div>
    </main>
</div>

<script>
    // ดึงค่าการ Login จาก Session ผ่าน PHP (true/false)
    const isLoggedIn = <?php echo isset($_SESSION['username']) ? 'true' : 'false'; ?>;

    function checkAuthAndAdd(p_id) {
        if (isLoggedIn) { 
            // ถ้า Login แล้ว -> ส่งไปหน้าเพิ่มสินค้า
            window.location.href = 'cart_action.php?act=add&p_id=' + p_id; 
        } else { 
            // ถ้ายังไม่ Login -> เรียกฟังก์ชัน openModal จาก header.php
            // ส่ง parameter login_error เพื่อให้ modal รู้ว่าต้องแสดงข้อความอะไร (optional)
            if(typeof openModal === 'function') {
                openModal('login');
            } else {
                alert('Please Login First'); // Fallback กรณี header ไม่โหลด
            }
        }
    }
</script>

</body>
</html>