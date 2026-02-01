<?php 
session_start();
require_once 'db.php';
require_once 'header.php';

$total = 0;
if(!empty($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $id => $qty) {
        $id = mysqli_real_escape_string($conn, $id);
        $res = $conn->query("SELECT price FROM products WHERE id = $id");
        if($res && $p = $res->fetch_assoc()) {
            $total += ($p['price'] * $qty);
        }
    }
}

// ถ้าไม่มีสินค้าในตะกร้า ให้ดีดกลับไปหน้าตะกร้า
if($total == 0) { header('location: cart.php'); exit(); }
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Checkout - SIRIT SHOP</title>
    <link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@300;400;600&family=Plus+Jakarta+Sans:wght@400;700;800&display=swap" rel="stylesheet">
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
            -webkit-font-smoothing: antialiased;
        }

        .checkout-container {
            margin: 120px auto 60px;
            max-width: 600px;
            padding: 40px;
            background: #ffffff;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            border: 1px solid #f2f2f2;
        }

        .checkout-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .checkout-header h2 {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 10px;
        }

        .checkout-header p {
            color: #86868b;
            font-size: 0.95rem;
        }

        /* --- Form Styles --- */
        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: #424245;
        }

        input[type="text"], 
        textarea {
            width: 100%;
            padding: 15px 20px;
            border-radius: 15px;
            border: 1px solid #d2d2d7;
            background: #fff;
            color: var(--p-dark);
            font-size: 1rem;
            font-family: var(--font-main);
            box-sizing: border-box;
            transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        input[type="text"]:focus, 
        textarea:focus {
            outline: none;
            border-color: var(--p-accent);
            box-shadow: 0 0 0 4px rgba(0, 113, 227, 0.1);
        }

        /* --- Summary Row --- */
        .order-total-card {
            background: var(--p-gray);
            padding: 25px;
            border-radius: 20px;
            margin: 30px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .total-label {
            font-weight: 600;
            color: #86868b;
        }

        .total-amount {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--p-dark);
        }

        .btn-confirm {
            width: 100%;
            padding: 20px;
            background: var(--p-accent);
            color: #fff;
            border: none;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 10px 20px rgba(0, 113, 227, 0.2);
        }

        .btn-confirm:hover {
            background: #0077ed;
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(0, 113, 227, 0.3);
        }

        .btn-back {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #86868b;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: 0.3s;
        }

        .btn-back:hover { color: var(--p-dark); }

        @media (max-width: 768px) {
            .checkout-container { margin: 100px 20px; padding: 30px 20px; }
        }
    </style>
</head>
<body>

<div class="checkout-container">
    <div class="checkout-header">
        <h2>Shipping Details</h2>
        <p>Confirm your address and complete your order.</p>
    </div>

    <form action="save_order.php" method="POST">
        <div class="form-group">
            <label>Receiver Name</label>
            <input type="text" name="cus_name" value="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>" placeholder="Enter full name" required>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="cus_phone" placeholder="08x-xxxxxxx" pattern="[0-9-]*" required>
        </div>

        <div class="form-group">
            <label>Shipping Address</label>
            <textarea name="cus_address" rows="4" placeholder="House no., Street, District, Province, Postcode" required></textarea>
        </div>

        <div class="order-total-card">
            <span class="total-label">Order Total</span>
            <span class="total-amount">฿<?= number_format($total, 2) ?></span>
        </div>

        <input type="hidden" name="total_price" value="<?=$total?>">
        
        <button type="submit" class="btn-confirm">Place Your Order</button>
        
        <a href="cart.php" class="btn-back">
            <i class="fas fa-chevron-left"></i> Back to Bag
        </a>
    </form>
</div>

</body>
</html>