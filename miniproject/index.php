<?php 
require_once 'header.php'; 
require_once 'db.php'; 

// --- Config & Data Fetching ---
// โฟลเดอร์เก็บรูปของแต่ละประเภท
$category_folders = [
    'mouse'      => 'mouse/', 
    'keyboard'   => 'keyboard/', 
    'headphone'  => 'headphone/', 
    'headset'    => 'headphone/', 
    'monitor'    => 'monitor/', 
    'controller' => 'controller/'
];
$default_img = 'image/no-image.png'; 

// =========================================================
// 1. ส่วนตั้งค่ารูปภาพหมวดหมู่ (แก้ไขชื่อไฟล์รูปตรงนี้)
// =========================================================
$browse_categories = [
    [
        'name' => 'Mouse', 
        'type' => 'mouse', 
        'img'  => 'image/mouse/final fostlord.png' // <-- ใส่ชื่อไฟล์รูปเมาส์
    ],
    [
        'name' => 'Keyboards', 
        'type' => 'keyboard',
        'img'  => 'image/keyboard/V5M.png' // <-- ใส่ชื่อไฟล์รูปคีย์บอร์ด
    ],
    [
        'name' => 'Headphones', 
        'type' => 'headphone',
        'img'  => 'image/headphone/HXC III.png' // <-- ใส่ชื่อไฟล์รูปหูฟัง
    ],
    [
        'name' => 'Monitors', 
        'type' => 'monitor', 
        'img'  => 'image/monitor/Asus144hz.png' // <-- ใส่ชื่อไฟล์รูปจอ/อื่นๆ
    ]
];
// =========================================================

// --- Fetch Slider Data (ดึงสินค้ามาโชว์สไลด์ 5 ชิ้นล่าสุด) ---
$slider_products = [];
$slider_res = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 5");
while ($s_row = $slider_res->fetch_assoc()) {
    $folder = $category_folders[strtolower($s_row['type'])] ?? '';
    $slider_products[] = [
        'name'  => $s_row['name'],
        'price' => number_format($s_row['price']),
        'img'   => 'image/' . $folder . $s_row['image'],
        'url'   => 'product_detail.php?id=' . $s_row['id']
    ];
}

// --- Search, Filter & Pagination Logic ---
$search_query = isset($_GET['q']) ? trim($_GET['q']) : "";
$type_query   = isset($_GET['type']) ? trim($_GET['type']) : "";
$page         = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit        = 12; 
$offset       = ($page - 1) * $limit; 

$section_title = "Featured Arrivals"; 

// สร้าง SQL
$where_sql = "";
$params = [];
$types = "";

if (!empty($search_query)) {
    $section_title = "Results for: " . htmlspecialchars($search_query);
    $where_sql = "WHERE name LIKE ?";
    $params[] = "%$search_query%";
    $types .= "s";
} elseif (!empty($type_query)) {
    $section_title = ucfirst(htmlspecialchars($type_query));
    $where_sql = "WHERE type = ?";
    $params[] = $type_query;
    $types .= "s";
}

// หาจำนวนหน้าทั้งหมด
$count_sql = "SELECT COUNT(*) as total FROM products $where_sql";
$stmt_count = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_result = $stmt_count->get_result()->fetch_assoc();
$total_items = $total_result['total'];
$total_pages = ceil($total_items / $limit);

// ดึงข้อมูลสินค้า (Main Query)
$sql = "SELECT * FROM products $where_sql ORDER BY id DESC LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$params[] = $offset;
$params[] = $limit;
$types .= "ii";
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Wishlist Logic
$my_wishlist = [];
if (isset($_SESSION['username'])) {
    $u_name = $_SESSION['username'];
    $w_res = $conn->query("SELECT product_id FROM wishlist WHERE user_id = (SELECT id FROM users WHERE username = '$u_name')");
    while($w_row = $w_res->fetch_assoc()) { $my_wishlist[] = $w_row['product_id']; }
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* --- Design System (Theme: White/Clean) --- */
:root { 
    --p-bg: #ffffff;             /* พื้นหลังขาวล้วน */
    --p-bg-secondary: #f7f7f7;   /* พื้นหลังเทาอ่อนๆ สำหรับตัดขอบ */
    --p-dark: #191919;           /* สีตัวหนังสือหลัก */
    --p-text-secondary: #6e6e73; /* สีตัวหนังสือรอง */
    --p-accent: #0071e3;         /* สีฟ้า Action */
    --font-main: 'Manrope', sans-serif;
    --card-radius: 16px;
    --ease-out: cubic-bezier(0.165, 0.84, 0.44, 1);
}

body { 
    background: var(--p-bg); 
    font-family: var(--font-main); 
    color: var(--p-dark); 
    margin: 0; 
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased; 
}

/* --- Hero Slider --- */
.hero-slider { 
    min-height: 500px; /* ลดความสูงลงนิดหน่อยให้กระชับ */
    background: linear-gradient(to bottom, #fbfbfd, #ffffff);
    position: relative; 
    overflow: hidden;
    display: flex;
    align-items: center;
    border-bottom: 1px solid #eee;
}

.slider-container { 
    width: 100%;
    max-width: 1300px; 
    margin: 0 auto; 
    display: flex; 
    align-items: center; 
    padding: 40px 20px; 
    gap: 40px; 
}

.hero-text { flex: 1; z-index: 2; padding-left: 20px; }
.hero-image { flex: 1.2; text-align: center; position: relative; z-index: 1; }

.hero-title { 
    font-size: clamp(2.5rem, 5vw, 4rem); 
    font-weight: 800; 
    line-height: 1.1; 
    margin-bottom: 20px; 
    letter-spacing: -1px; 
    color: var(--p-dark);
}

.hero-price { 
    font-size: 1.5rem; 
    font-weight: 500; 
    margin-bottom: 30px; 
    color: var(--p-text-secondary); 
}

.hero-product-img { 
    max-height: 450px; 
    width: auto; 
    max-width: 100%;
    filter: drop-shadow(0 20px 40px rgba(0,0,0,0.15)); 
    transition: transform 1s var(--ease-out); 
}
.swiper-slide-active .hero-product-img { transform: scale(1.05) rotate(-3deg); }

.btn-hero {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 14px 36px;
    background: var(--p-accent);
    color: #fff;
    border-radius: 8px;
    font-weight: 700;
    text-decoration: none;
    transition: 0.3s;
    font-size: 1rem;
    box-shadow: 0 4px 15px rgba(0,113,227,0.3);
}
.btn-hero:hover { background: #0077ED; transform: translateY(-2px); }

/* --- Category Grid --- */
.category-section { padding: 50px 20px; }
.category-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; max-width: 1300px; margin-left: auto; margin-right: auto; }
.category-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr); 
    gap: 15px;
    max-width: 1300px; margin: 0 auto;
}
@media (min-width: 768px) { .category-grid { grid-template-columns: repeat(4, 1fr); gap: 20px; } }

.cat-card {
    position: relative;
    border-radius: var(--card-radius);
    overflow: hidden;
    height: 180px;
    display: block;
    text-decoration: none;
    background: var(--p-bg-secondary);
    transition: 0.3s;
}
.cat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }

.cat-card img {
    width: 100%; height: 100%; object-fit: cover;
    transition: transform 0.6s var(--ease-out);
    opacity: 0.9;
}
.cat-card:hover img { transform: scale(1.05); }

.cat-overlay {
    position: absolute; bottom: 0; left: 0; width: 100%;
    padding: 20px;
    background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
    color: white;
}
.cat-name { font-size: 1.2rem; font-weight: 700; display: block; }

/* --- Content Section --- */
.container { max-width: 1300px; margin: 0 auto; padding: 40px 20px; }
.section-header { margin-bottom: 40px; display: flex; align-items: center; gap: 15px; }
.section-header h2 { font-size: 2rem; font-weight: 800; margin: 0; }
.section-pill { width: 6px; height: 32px; background: var(--p-accent); border-radius: 10px; }

/* --- Product Grid --- */
.product-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); 
    gap: 30px; 
}

/* --- Product Card White Theme --- */
.product-card { 
    background: #fff;
    border: 1px solid #eee;
    border-radius: var(--card-radius);
    overflow: hidden;
    transition: 0.3s;
    position: relative;
}
.product-card:hover {
    box-shadow: 0 15px 30px rgba(0,0,0,0.08);
    transform: translateY(-5px);
    border-color: transparent;
}

.card-img-box { 
    background: var(--p-bg-secondary); 
    aspect-ratio: 4/3; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    position: relative;
    overflow: hidden;
    padding: 20px;
}

.card-img-box img { 
    max-width: 90%; 
    max-height: 90%; 
    object-fit: contain; 
    transition: 0.5s var(--ease-out); 
    mix-blend-mode: multiply; /* ให้พื้นหลังรูปกลืนไปกับพื้นหลัง */
}
.product-card:hover .card-img-box img { transform: scale(1.1); }

/* Wishlist Button */
.wishlist-btn { 
    position: absolute; top: 12px; right: 12px; 
    width: 36px; height: 36px; 
    border-radius: 50%; 
    background: rgba(255,255,255,0.9); 
    border: none;
    display: flex; align-items: center; justify-content: center; 
    color: #ccc; 
    cursor: pointer; 
    z-index: 10;
    transition: 0.2s;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.wishlist-btn:hover { transform: scale(1.1); color: #ff4757; }

/* Info Area */
.product-info { padding: 20px; display: flex; flex-direction: column; gap: 8px; }
.product-name { 
    font-size: 1.05rem; 
    font-weight: 600; 
    color: var(--p-dark); 
    text-decoration: none; 
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.product-price-row {
    display: flex; justify-content: space-between; align-items: center; margin-top: 5px;
}
.price-tag { font-size: 1.2rem; font-weight: 800; color: var(--p-accent); }

.btn-view {
    margin-top: 15px;
    width: 100%;
    padding: 10px;
    background: var(--p-bg-secondary);
    color: var(--p-dark);
    text-align: center;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.9rem;
    text-decoration: none;
    transition: 0.2s;
}
.btn-view:hover { background: var(--p-accent); color: white; }

/* --- Pagination --- */
.pagination-wrapper { margin-top: 50px; display: flex; justify-content: center; gap: 5px; }
.page-btn {
    width: 40px; height: 40px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 8px;
    background: var(--p-bg-secondary);
    color: var(--p-dark);
    font-weight: 700;
    text-decoration: none;
    transition: 0.2s;
}
.page-btn:hover, .page-btn.active { background: var(--p-dark); color: #fff; }

/* --- Responsive --- */
@media (max-width: 992px) {
    .slider-container { padding: 20px; }
    .hero-title { font-size: 2.5rem; }
}
@media (max-width: 768px) {
    .hero-slider { min-height: auto; display: block; }
    .slider-container { flex-direction: column-reverse; text-align: center; padding-top: 20px; }
    .hero-text { padding-left: 0; }
    .hero-product-img { max-height: 250px; }
    .category-grid { gap: 10px; }
    .cat-card { height: 140px; }
}
</style>

<div class="main-wrapper">

    <?php if (empty($search_query) && empty($type_query) && $page == 1 && count($slider_products) > 0): ?>
    <section class="hero-slider">
        <div class="swiper mySwiper">
            <div class="swiper-wrapper">
                <?php foreach ($slider_products as $item): ?>
                <div class="swiper-slide">
                    <div class="slider-container">
                        <div class="hero-text">
                            <div style="color: var(--p-accent); font-weight: 700; margin-bottom: 10px; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 1px;">New Arrival</div>
                            <h1 class="hero-title"><?php echo $item['name']; ?></h1>
                            <div class="hero-price">Starting at ฿<?php echo $item['price']; ?></div>
                            <a href="<?php echo $item['url']; ?>" class="btn-hero">
                                Buy Now <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                        <div class="hero-image">
                            <img src="<?php echo $item['img']; ?>" class="hero-product-img" alt="<?php echo htmlspecialchars($item['name']); ?>" onerror="this.src='<?php echo $default_img; ?>';">
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </section>
    <?php endif; ?>

    <?php if (empty($search_query) && $page == 1): ?>
    <div class="category-section">
        <div class="category-header">
            <h3 style="font-size: 1.5rem; font-weight: 700; margin: 0;">Browse by Category</h3>
            <a href="?type=" style="text-decoration: none; color: var(--p-accent); font-weight: 700; font-size: 0.9rem;">View All</a>
        </div>
        <div class="category-grid">
            <?php foreach ($browse_categories as $cat): ?>
            <a href="?type=<?php echo $cat['type']; ?>" class="cat-card">
                <img src="<?php echo $cat['img']; ?>" onerror="this.src='<?php echo $default_img; ?>';" alt="<?php echo $cat['name']; ?>">
                <div class="cat-overlay">
                    <span class="cat-name"><?php echo $cat['name']; ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="container">
        <div class="section-header">
            <div class="section-pill"></div>
            <h2><?php echo $section_title; ?></h2>
        </div>

        <div class="product-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $folder = $category_folders[strtolower($row['type'])] ?? '';
                    $img_src = "image/" . $folder . $row['image'];
                    $is_fav = in_array($row['id'], $my_wishlist);
                ?>
                <div class="product-card">
                    <div class="card-img-box">
                        <button type="button" onclick="toggleWishlist(<?= $row['id']; ?>, this)" class="wishlist-btn">
                            <i class="<?= $is_fav ? 'fas' : 'far' ?> fa-heart" style="<?= $is_fav ? 'color:#ff4757' : '' ?>"></i>
                        </button>
                        <a href="product_detail.php?id=<?php echo $row['id']; ?>">
                            <img src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" onerror="this.src='<?php echo $default_img; ?>';">
                        </a>
                    </div>
                    
                    <div class="product-info">
                        <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="product-name" title="<?php echo htmlspecialchars($row['name']); ?>">
                            <?php echo $row['name']; ?>
                        </a>
                        <div class="product-price-row">
                            <span class="price-tag">฿<?php echo number_format($row['price']); ?></span>
                            <div style="font-size: 0.8rem; color: #fbbf24;">
                                <i class="fas fa-star"></i> 4.8
                            </div>
                        </div>
                        <a href="product_detail.php?id=<?php echo $row['id']; ?>" class="btn-view">View Details</a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: #999;">
                    <i class="fa-solid fa-box-open" style="font-size: 3rem; margin-bottom: 20px;"></i>
                    <p>No products found matching your criteria.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination-wrapper">
            <?php 
                $queryParams = $_GET; 
                for($i = 1; $i <= $total_pages; $i++): 
                    $queryParams['page'] = $i;
                    $link = '?' . http_build_query($queryParams);
                    $activeClass = ($page == $i) ? 'active' : '';
            ?>
                <a href="<?php echo $link; ?>" class="page-btn <?php echo $activeClass; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Slider Config
var swiper = new Swiper(".mySwiper", {
    loop: true,
    speed: 1000,
    autoplay: { delay: 5000, disableOnInteraction: false },
    pagination: { el: ".swiper-pagination", clickable: true },
    effect: 'fade',
    fadeEffect: { crossFade: true }
});

// Wishlist System
function toggleWishlist(pId, btnElement) {
    const icon = btnElement.querySelector('i');
    btnElement.style.transform = "scale(0.8)";
    setTimeout(() => btnElement.style.transform = "scale(1)", 150);

    fetch(`wishlist_action.php?p_id=${pId}`)
    .then(res => res.text())
    .then(data => {
        const response = data.trim();
        if (response === 'added') {
            icon.classList.replace('far', 'fas');
            icon.style.color = '#ff4757';
        } else if (response === 'removed') {
            icon.classList.replace('fas', 'far');
            icon.style.color = '#ccc';
        } else if (response === 'auth_error') {
            Swal.fire({
                icon: 'warning',
                title: 'Please Login',
                text: 'You need to login to use wishlist',
                confirmButtonColor: '#1d1d1f'
            });
        }
    });
}
</script>

<?php require_once 'footer.php'; ?>