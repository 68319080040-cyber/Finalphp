<?php 
require_once 'header.php'; 
require_once 'db.php'; 

// 1. ตรวจสอบ ID สินค้า (Security)
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { 
    echo "<script>window.location.href='index.php';</script>";
    exit(); 
}

$p_id = intval($_GET['id']); 

// 2. ดึงข้อมูลสินค้า
$sql = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $p_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

// ถ้าไม่เจอสินค้า
if (!$product) { 
    echo "<script>window.location.href='index.php';</script>";
    exit(); 
}

// 3. เตรียมข้อมูล
$display_detail = !empty($product['detail']) ? $product['detail'] : "No additional specifications available.";
$product_status = isset($product['status']) ? $product['status'] : 'ready'; 
$qty_stock = (int)$product['amount'];

// 4. จัดการ Path รูปภาพ
$category_folders = [
    'mouse'      => 'mouse/', 
    'keyboard'   => 'keyboard/', 
    'headphone'  => 'headphone/', 
    'headset'    => 'headphone/', 
    'monitor'    => 'monitor/', 
    'controller' => 'controller/'
];

$type_key = strtolower(trim($product['type']));
$folder = array_key_exists($type_key, $category_folders) ? $category_folders[$type_key] : '';
$img_path = "image/" . $folder . $product['image'];

// 5. เช็ค Wishlist
$is_fav = false;
if (isset($_SESSION['username'])) {
    $u_name = $_SESSION['username'];
    $check_w = $conn->query("SELECT * FROM wishlist WHERE product_id = $p_id AND user_id = (SELECT id FROM users WHERE username = '$u_name')");
    if ($check_w->num_rows > 0) $is_fav = true;
}
?>

<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- Design System (Same as Index) --- */
    :root { 
        --p-bg: #ffffff;
        --p-bg-secondary: #f7f7f7;
        --p-dark: #191919;
        --p-text-secondary: #6e6e73;
        --p-accent: #0071e3;
        --font-main: 'Manrope', sans-serif;
        --card-radius: 24px;
        --ease-out: cubic-bezier(0.165, 0.84, 0.44, 1);
    }

    body {
        font-family: var(--font-main);
        color: var(--p-dark);
        background: var(--p-bg);
        margin: 0;
    }

    /* --- Page Layout --- */
    .detail-container { 
        max-width: 1200px; 
        margin: 0 auto; 
        padding: 40px 20px; 
        min-height: 80vh;
    }

    /* Breadcrumb */
    .breadcrumb { margin-bottom: 30px; font-size: 0.95rem; color: var(--p-text-secondary); font-weight: 500; }
    .breadcrumb a { text-decoration: none; color: var(--p-text-secondary); transition: 0.2s; }
    .breadcrumb a:hover { color: var(--p-accent); }
    .breadcrumb span { margin: 0 10px; color: #e5e5ea; }

    /* Grid Layout */
    .product-grid { 
        display: grid; 
        grid-template-columns: 1.1fr 1fr; 
        gap: 60px; 
        align-items: start; 
    }

    /* Left: Image Showcase */
    .image-showcase {
        background: var(--p-bg-secondary); 
        border-radius: var(--card-radius); 
        padding: 40px;
        display: flex; 
        align-items: center; 
        justify-content: center;
        position: relative;
        aspect-ratio: 1/1;
        overflow: hidden;
    }
    .image-showcase img {
        width: 100%; 
        max-height: 500px; 
        object-fit: contain;
        transition: transform 0.5s var(--ease-out);
        mix-blend-mode: multiply;
    }
    .image-showcase:hover img { transform: scale(1.08); }

    /* Wishlist Button (Floating) */
    .btn-fav-float {
        position: absolute; top: 20px; right: 20px;
        width: 44px; height: 44px;
        background: #fff; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        border: none; cursor: pointer;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        font-size: 1.2rem; color: #ccc;
        transition: 0.2s; z-index: 5;
    }
    .btn-fav-float:hover { transform: scale(1.1); }

    /* Right: Info */
    .info-panel { padding-top: 10px; }
    
    .type-tag { 
        font-size: 0.85rem; font-weight: 700; text-transform: uppercase; 
        letter-spacing: 1px; color: var(--p-accent); margin-bottom: 15px; display: inline-block;
        background: rgba(0,113,227,0.1); padding: 6px 12px; border-radius: 6px;
    }
    
    .product-title { 
        font-size: clamp(2rem, 4vw, 3rem); font-weight: 800; line-height: 1.1; 
        margin: 0 0 20px 0; letter-spacing: -1px; color: var(--p-dark);
    }

    .price-row {
        display: flex; align-items: center; gap: 20px;
        margin-bottom: 30px; padding-bottom: 30px; border-bottom: 1px solid #eee;
    }
    .price { font-size: 2.2rem; font-weight: 800; color: var(--p-dark); }

    /* Stock Badges */
    .badge { padding: 8px 16px; border-radius: 50px; font-size: 0.85rem; font-weight: 700; }
    .b-instock { background: #e6f4ea; color: #1e7e34; } /* เขียวพาสเทล */
    .b-low { background: #fff7e6; color: #d97706; }     /* ส้มพาสเทล */
    .b-out { background: #fce8e6; color: #d93025; }     /* แดงพาสเทล */
    .b-pre { background: #e8f0fe; color: #1967d2; }     /* ฟ้าพาสเทล */

    /* Description */
    .desc-header { font-size: 1.1rem; font-weight: 700; margin-bottom: 12px; color: var(--p-dark); }
    .desc-content { 
        font-size: 1rem; line-height: 1.7; color: var(--p-text-secondary); 
        white-space: pre-line; margin-bottom: 40px;
    }

    /* Action Form */
    .action-area { display: flex; gap: 15px; flex-wrap: wrap; align-items: stretch; }
    
    .qty-wrapper {
        display: flex; flex-direction: column; width: 80px;
    }
    .qty-label { font-size: 0.8rem; font-weight: 700; margin-bottom: 5px; color: var(--p-text-secondary); }
    .qty-selector {
        width: 100%; height: 56px; border-radius: 12px; 
        border: 2px solid #eee; text-align: center; 
        font-size: 1.2rem; font-weight: 700; outline: none; background: #fff;
        font-family: var(--font-main); transition: 0.3s;
    }
    .qty-selector:focus { border-color: var(--p-dark); }

    .btn-main {
        flex: 1; height: 56px; margin-top: auto;
        border-radius: 12px; border: none;
        font-size: 1.1rem; font-weight: 700; cursor: pointer;
        transition: 0.3s;
        display: flex; align-items: center; justify-content: center; gap: 10px;
        min-width: 200px;
        font-family: var(--font-main);
    }
    
    /* Button Styles */
    .btn-add { 
        background: var(--p-dark); color: white;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    .btn-add:hover { 
        background: #000; transform: translateY(-3px); 
        box-shadow: 0 12px 25px rgba(0,0,0,0.2);
    }

    .btn-pre { 
        background: var(--p-accent); color: white; 
        box-shadow: 0 8px 20px rgba(0,113,227,0.25);
    }
    .btn-pre:hover { 
        background: #005bb5; transform: translateY(-3px); 
        box-shadow: 0 12px 25px rgba(0,113,227,0.35);
    }

    .btn-disabled { background: #eee; color: #999; cursor: not-allowed; box-shadow: none; }

    /* Responsive */
    @media (max-width: 900px) {
        .product-grid { grid-template-columns: 1fr; gap: 30px; }
        .image-showcase { padding: 20px; }
        .product-title { font-size: 2rem; }
    }
</style>

<div class="detail-container">
    <div class="breadcrumb">
        <a href="index.php">Home</a> <span>/</span> 
        <a href="index.php?type=<?= strtolower($product['type']) ?>"><?= ucfirst($product['type']) ?></a> <span>/</span> 
        <?= $product['name'] ?>
    </div>

    <div class="product-grid">
        <div class="image-showcase">
            <button type="button" onclick="toggleWishlist(<?= $product['id'] ?>, this)" class="btn-fav-float">
                <i class="<?= $is_fav ? 'fas' : 'far' ?> fa-heart" style="<?= $is_fav ? 'color:#ff4757' : '' ?>"></i>
            </button>
            <img src="<?= $img_path ?>" alt="<?= htmlspecialchars($product['name']) ?>" onerror="this.src='image/no-image.png';">
        </div>

        <div class="info-panel">
            <span class="type-tag"><?= $product['type'] ?></span>
            <h1 class="product-title"><?= $product['name'] ?></h1>
            
            <div class="price-row">
                <div class="price">฿<?= number_format($product['price']) ?></div>
                
                <?php if ($product_status == 'preorder'): ?>
                    <div class="badge b-pre">Pre-order</div>
                <?php elseif ($qty_stock == 0): ?>
                    <div class="badge b-out">Out of Stock</div>
                <?php elseif ($qty_stock <= 5): ?>
                    <div class="badge b-low">Only <?= $qty_stock ?> left</div>
                <?php else: ?>
                    <div class="badge b-instock">In Stock</div>
                <?php endif; ?>
            </div>

            <div class="desc-header">Description</div>
            <div class="desc-content"><?= htmlspecialchars($display_detail) ?></div>

            <form id="addToCartForm" class="action-area">
                <input type="hidden" id="p_id" value="<?= $product['id'] ?>">
                
                <?php if ($product_status == 'preorder'): ?>
                    <div class="qty-wrapper">
                        <label class="qty-label">Quantity</label>
                        <input type="number" id="qty" class="qty-selector" value="1" min="1" max="5">
                    </div>
                    <button type="button" onclick="handleAddToCart()" class="btn-main btn-pre">
                        <i class="fa-solid fa-clock"></i> Pre-order
                    </button>

                <?php elseif ($qty_stock > 0): ?>
                    <div class="qty-wrapper">
                        <label class="qty-label">Quantity</label>
                        <input type="number" id="qty" class="qty-selector" value="1" min="1" max="<?= $qty_stock ?>">
                    </div>
                    <button type="button" onclick="handleAddToCart()" class="btn-main btn-add">
                        <i class="fa-solid fa-bag-shopping"></i> Add to Bag
                    </button>

                <?php else: ?>
                    <button type="button" class="btn-main btn-disabled" disabled>
                        Sold Out
                    </button>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const isLoggedIn = <?= (isset($_SESSION['user_id']) || isset($_SESSION['username'])) ? 'true' : 'false' ?>;

    function handleAddToCart() {
        if (!isLoggedIn) {
            Swal.fire({
                icon: 'warning',
                title: 'Please Login',
                text: 'You need to login to add items to cart.',
                confirmButtonColor: '#191919',
                confirmButtonText: 'Go to Login'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = 'login.php';
            });
            return;
        }

        const p_id = document.getElementById('p_id').value;
        const qty = document.getElementById('qty').value;

        if(qty < 1) {
            Swal.fire({ icon: 'error', title: 'Invalid Quantity', text: 'Please select at least 1 item.' });
            return;
        }

        // Redirect to Cart Action
        window.location.href = `cart_action.php?act=add&p_id=${p_id}&qty=${qty}`;
    }

    // Wishlist System (Copied from Index)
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
                    confirmButtonColor: '#191919'
                });
            }
        });
    }
</script>

<?php require_once 'footer.php'; ?>