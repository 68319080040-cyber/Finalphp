<?php 
require_once 'header.php'; 
require_once 'db.php'; 

// 1. ตรวจสอบ Session แบบ Server-side (เร็วกว่าและปลอดภัยกว่า)
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// 2. ดึง User ID (ใช้ Prepared Statement)
// ถ้าในระบบ Login มีการเก็บ $_SESSION['user_id'] ไว้แล้ว ให้ใช้ตัวนั้นเลยจะประหยัด Query ไป 1 รอบ
$user_id = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $u_username = $_SESSION['username'];
    $stmt_user = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt_user->bind_param("s", $u_username);
    $stmt_user->execute();
    $res_user = $stmt_user->get_result();
    if ($row_user = $res_user->fetch_assoc()) {
        $user_id = $row_user['id'];
    }
    $stmt_user->close();
}

// 3. ดึงรายการ Wishlist (ใช้ Prepared Statement)
$sql = "SELECT p.*, w.id as wishlist_id 
        FROM wishlist w 
        JOIN products p ON w.product_id = p.id 
        WHERE w.user_id = ? 
        ORDER BY w.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Mapping โฟลเดอร์รูปภาพ
$category_folders = [
    'mouse' => 'mouse/', 'keyboard' => 'keyboard/', 'headphone' => 'headphone/',
    'headset' => 'headphone/', 'monitor' => 'monitor/', 'controller' => 'controller/'
];
?>

<link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@300;400;600&family=Inter:wght@400;700&display=swap" rel="stylesheet">

<style>
    /* ... (CSS เดิมของคุณ ดีอยู่แล้วครับ ก๊อปมาใส่ได้เลย หรือจะใช้ตัวนี้ก็ได้) ... */
    :root { --font-th: 'Anuphan', sans-serif; --font-en: 'Inter', sans-serif; --primary-dark: #111; --border-color: #f0f0f0; }
    body { font-family: var(--font-th); background-color: #ffffff; color: var(--primary-dark); }
    .wishlist-container { max-width: 1200px; margin: 60px auto; padding: 0 20px; }
    .page-title { text-align: center; font-family: var(--font-en); font-weight: 700; font-size: 2.2rem; letter-spacing: -1px; margin-bottom: 50px; }
    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 30px; }
    .product-card { background: #fff; border: 1px solid var(--border-color); padding: 20px; border-radius: 16px; text-align: center; transition: all 0.3s; position: relative; }
    .product-card:hover { border-color: #ddd; transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.05); }
    .product-card img { width: 100%; height: 200px; object-fit: contain; margin-bottom: 20px; transition: 0.5s; }
    .product-card:hover img { transform: scale(1.05); }
    .product-name { font-family: var(--font-th); font-weight: 600; font-size: 1.05rem; margin-bottom: 8px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
    .product-price { font-family: var(--font-en); font-weight: 700; font-size: 1.2rem; margin-bottom: 20px; }
    .action-group { display: flex; gap: 12px; }
    .btn-add { flex: 1; background: var(--primary-dark); color: #fff; padding: 12px; border-radius: 10px; text-decoration: none; font-weight: 600; transition: 0.3s; display: flex; align-items: center; justify-content: center; }
    .btn-add:hover { background: #333; }
    .btn-trash { width: 48px; height: 48px; border: 1px solid #eee; background: #fff; color: #ff4d4d; border-radius: 10px; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; }
    .btn-trash:hover { background: #fff5f5; border-color: #ffcccc; color: #ff0000; }
    .empty-state { text-align: center; padding: 100px 20px; }
    .btn-back { color: var(--primary-dark); text-decoration: none; border-bottom: 2px solid var(--primary-dark); }
</style>

<div class="wishlist-container">
    <h1 class="page-title">MY FAVORITES</h1>

    <?php if ($result->num_rows > 0): ?>
        <div class="product-grid" id="wishlist-grid">
            <?php while ($row = $result->fetch_assoc()): 
                // ป้องกัน XSS และจัดการ Path รูปภาพ
                $p_id = htmlspecialchars($row['id']);
                $p_name = htmlspecialchars($row['name']);
                $p_price = number_format($row['price']);
                
                $type = strtolower($row['type']);
                $folder = isset($category_folders[$type]) ? $category_folders[$type] : 'other/';
                $img_path = "image/" . $folder . $row['image'];
            ?>
                <div class="product-card" id="item-<?= $p_id; ?>">
                    <img src="<?= htmlspecialchars($img_path); ?>" alt="<?= $p_name; ?>" onerror="this.src='image/no-image.png'">
                    
                    <div class="product-name" title="<?= $p_name; ?>"><?= $p_name; ?></div>
                    <div class="product-price">฿<?= $p_price; ?></div>
                    
                    <div class="action-group">
                        <a href="cart_action.php?act=add&p_id=<?= $p_id; ?>" class="btn-add">ADD TO BAG</a>
                        
                        <button type="button" onclick="removeFromWishlist(<?= $p_id; ?>)" class="btn-trash" title="ลบออกจากรายการโปรด">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>ไม่มีรายการที่ถูกใจในขณะนี้</h3>
            <a href="index.php" class="btn-back">กลับไปเลือกซื้อสินค้า</a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function removeFromWishlist(pId) {
    Swal.fire({
        title: 'ลบออกจากรายการโปรด?',
        text: "คุณสามารถเลือกสินค้าใหม่ได้ทุกเมื่อ",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#111',
        cancelButtonColor: '#fff',
        confirmButtonText: '<span style="color:#fff; font-family:Anuphan;">ใช่, ลบออก</span>',
        cancelButtonText: '<span style="color:#111; font-family:Anuphan;">ยกเลิก</span>',
        background: '#fff',
        customClass: {
            popup: 'swal-popup-custom' // แนะนำให้เพิ่ม CSS class นี้ถ้าต้องการปรับแต่ง popup
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // ใช้ Fetch API เพื่อลบสินค้า
            fetch(`wishlist_action.php?p_id=${pId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(data => {
                // ตรวจสอบ Response จาก Server (ปรับให้ตรงกับสิ่งที่ wishlist_action.php echo ออกมา)
                // สมมติว่า server echo คำว่า 'removed' หรือว่างเปล่าถ้าสำเร็จ
                if (data.includes('removed') || data.trim() === '') {
                    const item = document.getElementById(`item-${pId}`);
                    if (item) {
                        // Animation ก่อนลบ
                        item.style.transition = 'all 0.4s ease';
                        item.style.opacity = '0';
                        item.style.transform = 'scale(0.8)';
                        
                        setTimeout(() => {
                            item.remove();
                            // ถ้าลบจนหมด ให้รีโหลดหน้าเพื่อโชว์ Empty State
                            const remainingItems = document.querySelectorAll('.product-card');
                            if (remainingItems.length === 0) {
                                location.reload();
                            }
                        }, 400);
                    }
                    
                    // Optional: แจ้งเตือนเล็กๆ ว่าลบแล้ว
                    const Toast = Swal.mixin({
                        toast: true, position: 'top-end', showConfirmButton: false, timer: 1500
                    });
                    Toast.fire({ icon: 'success', title: 'ลบสำเร็จ' });

                } else {
                    Swal.fire('Error', 'ไม่สามารถลบสินค้าได้: ' + data, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
            });
        }
    })
}
</script>

<?php 
$stmt->close(); // ปิด Statement
require_once 'footer.php'; 
?>