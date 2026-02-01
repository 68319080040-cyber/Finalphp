<?php 
session_start(); 
require_once 'db.php'; 

// 1. ดึง ID สินค้าจากตะกร้า
$product_ids = isset($_SESSION['cart']) ? array_keys($_SESSION['cart']) : [];
$rows = [];
$has_preorder = false; // ตัวแปรเช็คว่ามี Pre-order ไหม

// 2. ดึงข้อมูลสินค้า (Query ครั้งเดียว จบครบทุกอย่าง)
if (!empty($product_ids)) {
    // ป้องกัน SQL Injection โดยการบังคับให้เป็นตัวเลขทั้งหมด
    $ids = implode(',', array_map('intval', $product_ids));
    
    $sql = "SELECT * FROM products WHERE id IN ($ids)";
    $result = mysqli_query($conn, $sql);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
        
        // เช็ค Pre-order ใน Loop นี้เลย ไม่ต้อง Query ใหม่
        if (isset($row['status']) && $row['status'] == 'preorder') {
            $has_preorder = true;
        }
    }
}

// Map โฟลเดอร์รูปภาพ
$category_folders = ['mouse' => 'mouse/', 'keyboard' => 'keyboard/', 'headphone' => 'headphone/', 'monitor' => 'monitor/', 'controller' => 'controller/'];
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Bag - SIRIT SHOP</title>
    <link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@300;400;600&family=Plus+Jakarta+Sans:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --p-dark: #1d1d1f;
            --p-gray: #f5f5f7;
            --p-accent: #0071e3;
            --font-main: 'Plus Jakarta Sans', 'Anuphan', sans-serif;
        }

        body {
            background-color: #ffffff;
            color: var(--p-dark);
            font-family: var(--font-main);
            margin: 0;
            padding-top: 40px;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        h1 {
            font-size: 2.5rem;
            font-weight: 800;
            letter-spacing: -1.5px;
            margin-bottom: 40px;
        }

        /* --- Cart Table Style --- */
        .cart-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 15px;
            margin-top: 20px;
        }

        .cart-table th {
            padding: 15px 20px;
            text-align: left;
            font-size: 0.85rem;
            text-transform: uppercase;
            color: #86868b;
            letter-spacing: 1px;
            border-bottom: 1px solid #f2f2f2;
        }

        .cart-item-row {
            background: #fff;
            transition: 0.3s;
        }

        .cart-table td {
            padding: 25px 20px;
            border-bottom: 1px solid #f2f2f2;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .cart-table img {
            width: 100px;
            height: 100px;
            object-fit: contain;
            background: var(--p-gray);
            border-radius: 15px;
            padding: 10px;
        }

        .product-name {
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--p-dark);
            text-decoration: none;
        }

        /* --- Input & Buttons --- */
        .qty-input {
            width: 60px;
            padding: 10px;
            background: var(--p-gray);
            border: none;
            border-radius: 10px;
            text-align: center;
            font-weight: 600;
            font-family: var(--font-main);
        }

        .btn-remove {
            color: #ff3b30;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            transition: 0.3s;
        }
        .btn-remove:hover { transform: scale(1.2); }

        /* --- Summary Box --- */
        .cart-footer {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 40px;
            margin-top: 50px;
            align-items: start;
        }

        .preorder-notice {
            background: #f0f7ff;
            border-radius: 20px;
            padding: 25px;
            display: flex;
            gap: 15px;
            color: #004a99;
            border: 1px solid #cce4ff;
        }

        .summary-box {
            background: var(--p-gray);
            padding: 40px;
            border-radius: 30px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .total-row {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #d2d2d7;
            font-size: 1.5rem;
            font-weight: 800;
        }

        .btn-checkout {
            display: block;
            background: var(--p-accent);
            color: white;
            padding: 20px;
            border-radius: 50px;
            text-align: center;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1rem;
            margin-top: 30px;
            transition: 0.3s;
            border: none;
            width: 100%; /* เต็มความกว้าง */
            box-sizing: border-box;
        }

        .btn-checkout:hover {
            background: #0077ed;
            box-shadow: 0 10px 20px rgba(0,113,227,0.2);
            transform: translateY(-2px);
        }

        .btn-login-first {
            background: #86868b;
            cursor: pointer;
        }
        .btn-login-first:hover {
             background: #6e6e73;
             transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .cart-footer { grid-template-columns: 1fr; }
            .cart-table th:nth-child(3), .cart-table td:nth-child(3) { display: none; }
        }
    </style>
</head>

<body>
    <?php require 'header.php'; ?>

    <div class="container">
        <h1>Review your bag.</h1>

        <?php if (!empty($rows)): ?>
            <form action="cart_action.php?act=update" method="post" id="cartForm">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th style="text-align: right;">Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total_price = 0;
                        foreach ($rows as $product) {
                            $p_id = $product['id'];
                            $qty = $_SESSION['cart'][$p_id];
                            $sum = $product['price'] * $qty;
                            $total_price += $sum;
                            
                            $type = strtolower(trim($product['type']));
                            $folder = $category_folders[$type] ?? '';
                            $img_src = "image/" . $folder . $product['image'];
                        ?>
                            <tr class="cart-item-row">
                                <td>
                                    <div class="product-info">
                                        <img src="<?= $img_src ?>" onerror="this.src='image/no-image.png'">
                                        <div>
                                            <a href="product_detail.php?id=<?= $p_id ?>" class="product-name"><?= $product['name'] ?></a>
                                            <p style="font-size: 0.8rem; color: #86868b; margin-top: 5px;">Category: <?= strtoupper($type) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <input type="number" name="amount[<?= $p_id ?>]" value="<?= $qty ?>" min="1" class="qty-input" onchange="this.form.submit()">
                                </td>
                                <td style="color: #424245;">฿<?= number_format($product['price']) ?></td>
                                <td style="text-align: right; font-weight: 700; font-size: 1.1rem;">฿<?= number_format($sum) ?></td>
                                <td style="text-align: center;">
                                    <a href="cart_action.php?act=delete&p_id=<?= $p_id ?>" class="btn-remove" onclick="return confirm('ลบสินค้านี้ออกจากตะกร้า?');">
                                        <i class="fas fa-times-circle"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <div class="cart-footer">
                    <div class="footer-left">
                        <?php if ($has_preorder): ?>
                            <div class="preorder-notice">
                                <i class="fas fa-info-circle" style="font-size: 1.5rem;"></i>
                                <div>
                                    <strong style="display: block; margin-bottom: 5px;">Shipping Note</strong>
                                    <p style="font-size: 0.9rem; margin: 0; line-height: 1.4;">
                                        Your bag contains a **Pre-order item**. All products in this order will ship together once the pre-order item is available.
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <a href="product.php" style="display: inline-block; margin-top: 30px; color: var(--p-accent); text-decoration: none; font-weight: 600;">
                            <i class="fas fa-chevron-left"></i> Continue Shopping
                        </a>
                    </div>

                    <div class="summary-box">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>฿<?= number_format($total_price) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span style="color: #00802b;">FREE</span>
                        </div>
                        <div class="summary-row total-row">
                            <span>Total</span>
                            <span>฿<?= number_format($total_price) ?></span>
                        </div>

                        <?php if (isset($_SESSION['user_id']) || isset($_SESSION['username'])): ?>
                            <a href="checkout.php" class="btn-checkout">Check Out</a>
                        <?php else: ?>
                            <a href="login.php" class="btn-checkout btn-login-first">Please Log In to Check Out</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div style="text-align: center; padding: 100px 0;">
                <i class="fas fa-shopping-bag" style="font-size: 4rem; color: #d2d2d7; margin-bottom: 20px;"></i>
                <h2 style="color: #86868b;">Your bag is empty.</h2>
                <a href="product.php" class="btn-checkout" style="display: inline-block; width: auto; padding: 15px 40px; margin-top: 20px;">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>