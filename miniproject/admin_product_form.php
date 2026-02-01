<?php 
session_start();
require_once 'db.php'; 

// --- Config & Security ---
// เช็คว่า Admin Login หรือยัง
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ค่าเริ่มต้น (Default Values)
$action = "insert"; 
$title_page = "Add New Product";
$id = ""; 
$name = ""; 
$type = ""; 
$price = ""; 
$detail = ""; 
$amount = ""; 
$image = "";

// Config โฟลเดอร์รูปภาพ (ต้องตรงกับ Database)
$category_folders = [
    'mouse' => 'mouse/', 
    'keyboard' => 'keyboard/', 
    'headphone' => 'headphone/',
    'headset' => 'headphone/', // เผื่อ Database มี type headset
    'monitor' => 'monitor/', 
    'controller' => 'controller/'
];

// --- Edit Mode Logic ---
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    if ($id > 0) {
        $action = "update";
        $title_page = "Edit Product";
        
        // ดึงข้อมูลเก่ามาแสดง
        $sql = "SELECT * FROM products WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        
        if ($row) {
            $name = $row['name'];
            $type = strtolower($row['type']); // แปลงเป็นตัวพิมพ์เล็กเพื่อให้ตรงกับ Value ใน Select
            $price = $row['price'];
            $detail = $row['detail'];
            $amount = $row['amount'];
            $image = $row['image'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title_page; ?> | Sirit Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@300;400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --p-dark: #1d1d1f;
            --p-gray: #f5f5f7;
            --p-accent: #0071e3;
            --font-main: 'Plus Jakarta Sans', 'Anuphan', sans-serif;
            --card-radius: 24px;
            --input-radius: 12px;
        }

        body { 
            background: #fbfbfd; 
            font-family: var(--font-main); 
            color: var(--p-dark);
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .main-container {
            width: 100%;
            max-width: 900px;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin: 0 0 10px 0;
            letter-spacing: -1px;
        }

        .page-header p {
            color: #86868b;
            margin: 0;
            font-weight: 500;
        }

        .form-card {
            background: #fff;
            border-radius: var(--card-radius);
            padding: 50px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .full-width { grid-column: 1 / -1; }

        .form-group { margin-bottom: 5px; }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 0.95rem;
            color: var(--p-dark);
        }

        input, select, textarea {
            width: 100%;
            padding: 14px 20px;
            background: var(--p-gray);
            border: 1px solid transparent;
            border-radius: var(--input-radius);
            font-family: var(--font-main);
            font-size: 1rem;
            color: var(--p-dark);
            transition: 0.2s;
            box-sizing: border-box;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            background: #fff;
            border-color: var(--p-accent);
            box-shadow: 0 0 0 4px rgba(0, 113, 227, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
            line-height: 1.6;
        }

        /* Image Upload Styling */
        .upload-area {
            background: var(--p-gray);
            border: 2px dashed #d2d2d7;
            border-radius: var(--input-radius);
            padding: 20px;
            text-align: center;
            transition: 0.2s;
        }
        
        .upload-area:hover { border-color: var(--p-accent); }

        .preview-container {
            margin-top: 15px;
            display: none; /* Hidden by default */
        }
        .preview-container.active { display: block; }

        .preview-img {
            max-height: 250px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            object-fit: contain;
        }

        .img-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #86868b;
            margin-bottom: 10px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Buttons */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: var(--p-dark);
            color: #fff;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 20px;
        }

        .btn-submit:hover {
            background: #000;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }

        .btn-cancel {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #86868b;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
        }
        .btn-cancel:hover { color: var(--p-dark); }

        /* Custom Select Arrow */
        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%23555' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: calc(100% - 15px) center;
        }

        @media (max-width: 768px) {
            .form-card { padding: 30px 20px; }
            .form-grid { grid-template-columns: 1fr; }
            .page-header h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>

<div class="main-container">
    <div class="page-header">
        <h1><?php echo $title_page; ?></h1>
        <p>Manage your inventory details below</p>
    </div>

    <div class="form-card">
        <form action="admin_product_save.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            
            <div class="form-grid">
                <div class="form-group full-width">
                    <label>Product Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" placeholder="Enter product name (e.g. Logitech G Pro X)" required>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select name="type" required>
                        <option value="">Select Category</option>
                        <option value="mouse" <?php if($type=='mouse') echo 'selected'; ?>>Mouse</option>
                        <option value="keyboard" <?php if($type=='keyboard') echo 'selected'; ?>>Keyboard</option>
                        <option value="headphone" <?php if($type=='headphone') echo 'selected'; ?>>Headphone</option>
                        <option value="monitor" <?php if($type=='monitor') echo 'selected'; ?>>Monitor</option>
                        <option value="controller" <?php if($type=='controller') echo 'selected'; ?>>Controller</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Price (THB)</label>
                    <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($price); ?>" placeholder="0.00" required>
                </div>

                <div class="form-group full-width">
                    <label>Stock Quantity</label>
                    <input type="number" name="amount" value="<?php echo htmlspecialchars($amount); ?>" placeholder="Available stock" required>
                </div>

                <div class="form-group full-width">
                    <label>Product Image</label>
                    <div class="upload-area">
                        <input type="file" name="upload_image" id="imgInp" accept="image/*">
                        
                        <div class="preview-container <?php echo ($image) ? 'active' : ''; ?>" id="previewBox">
                            <br>
                            <span class="img-label" id="previewLabel">
                                <?php echo ($image) ? 'Current Image' : 'Preview'; ?>
                            </span>
                            
                            <?php 
                                // Logic แสดงรูปเก่า
                                $show_img_src = "";
                                if ($image && isset($category_folders[$type])) {
                                    $show_img_src = "image/" . $category_folders[$type] . $image;
                                }
                            ?>
                            <br>
                            <img id="blah" src="<?php echo $show_img_src; ?>" class="preview-img" style="<?php echo ($show_img_src) ? '' : 'display:none;'; ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label>Description & Specs</label>
                    <textarea name="detail" placeholder="Describe the product features..."><?php echo htmlspecialchars($detail); ?></textarea>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <?php echo ($action == 'insert') ? '<i class="fas fa-plus"></i> Create Product' : '<i class="fas fa-save"></i> Save Changes'; ?>
            </button>
            
            <a href="admin_product.php" class="btn-cancel">Cancel</a>
        </form>
    </div>
</div>

<script>
    // Image Preview Logic
    const imgInp = document.getElementById('imgInp');
    const blah = document.getElementById('blah');
    const previewBox = document.getElementById('previewBox');
    const previewLabel = document.getElementById('previewLabel');

    imgInp.onchange = evt => {
        const [file] = imgInp.files
        if (file) {
            blah.src = URL.createObjectURL(file);
            blah.style.display = 'inline-block';
            previewBox.classList.add('active');
            
            // เปลี่ยน Label เพื่อบอกผู้ใช้ว่าเป็นรูปใหม่
            previewLabel.innerText = 'New Image Selected';
            previewLabel.style.color = '#0071e3';
        }
    }
</script>

</body>
</html>