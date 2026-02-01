<?php 
// เริ่ม Session ถ้ายังไม่มี
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php'; 

// --- ระบบ Logout ---
if (isset($_GET['logout'])) {
    session_destroy();
    unset($_SESSION['username']);
    unset($_SESSION['user_id']);
    unset($_SESSION['role']);
    header('location: index.php');
    exit();
}

// --- คำนวณสินค้าในตะกร้า ---
$cart_count = (isset($_SESSION['cart'])) ? array_sum($_SESSION['cart']) : 0;

// ป้องกัน XSS ที่ช่องค้นหา
$search_query = isset($_GET['q']) ? htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8') : "";

// ฟังก์ชันเช็ค Active Menu
function isActive($page) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return ($current_page == $page) ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sirit SHOP - Premium Gaming Gear</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&family=Cinzel:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        /* --- Global Variables (Theme White) --- */
        :root {
            --p-bg: #ffffff;
            --p-bg-secondary: #f5f5f7;
            --p-dark: #191919;
            --p-text-secondary: #6e6e73;
            --p-accent: #0071e3;
            --font-main: 'Manrope', sans-serif;
            --header-h: 60px;
            --shadow-sm: 0 4px 6px rgba(0,0,0,0.02);
            --shadow-md: 0 12px 24px rgba(0,0,0,0.06);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: var(--font-main); 
            background-color: var(--p-bg); 
            color: var(--p-dark); 
            overflow-x: hidden; 
            padding-top: var(--header-h);
        }
        
        /* --- Header --- */
        header { 
            background: rgba(255, 255, 255, 0.85); 
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            padding: 0 40px; 
            height: var(--header-h);
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 1px solid rgba(0,0,0,0.05); 
            position: fixed; 
            top: 0; width: 100%; z-index: 1000;
            transition: all 0.3s ease;
        }

        /* Logo */
        .logo { 
            font-family: 'Cinzel', serif; font-size: 1.3rem; font-weight: 800; 
            display: flex; align-items: center; gap: 10px; 
            color: var(--p-dark); text-decoration: none; letter-spacing: 1px;
        }
        .logo i { color: var(--p-dark); }

        /* Nav Desktop */
        .center-nav { display: flex; gap: 40px; position: absolute; left: 50%; transform: translateX(-50%); }
        .nav-link { 
            color: var(--p-text-secondary); text-decoration: none; 
            font-size: 0.9rem; font-weight: 600; 
            transition: 0.2s; position: relative;
        }
        .nav-link:hover, .nav-link.active { color: var(--p-dark); }
        .nav-link.active::after {
            content: ''; position: absolute; bottom: -4px; left: 0; width: 100%; height: 2px; background: var(--p-dark);
        }

        /* Right Nav */
        .right-nav { display: flex; align-items: center; gap: 20px; }

        /* Search Bar */
        .search-form { 
            display: flex; align-items: center;
            background: var(--p-bg-secondary); border-radius: 99px; 
            padding: 6px 15px; transition: 0.3s;
        }
        .search-form:focus-within { background: #fff; box-shadow: 0 0 0 2px var(--p-accent); }
        .search-form input { 
            background: none; border: none; outline: none; 
            font-size: 0.9rem; margin-left: 8px; width: 140px;
            font-family: var(--font-main);
        }
        .search-form button { background: none; border: none; color: #999; cursor: pointer; }

        /* Icons */
        .icon-link { color: var(--p-dark); font-size: 1.1rem; position: relative; transition: 0.2s; }
        .icon-link:hover { color: var(--p-accent); transform: scale(1.1); }

        .cart-badge { 
            background: var(--p-accent); color: white; font-size: 10px; 
            min-width: 16px; height: 16px; border-radius: 50%; 
            position: absolute; top: -6px; right: -8px; 
            display: flex; align-items: center; justify-content: center; font-weight: 700;
            border: 2px solid #fff;
        }

        .user-menu { display: flex; align-items: center; gap: 15px; padding-left: 15px; border-left: 1px solid #eee; }
        .user-name { font-size: 0.85rem; font-weight: 700; max-width: 100px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;}

        /* --- Modal (Clean Style) --- */
        .modal { 
            display: none; position: fixed; z-index: 2000; left: 0; top: 0; 
            width: 100%; height: 100%; background: rgba(0,0,0,0.3); 
            backdrop-filter: blur(5px); justify-content: center; align-items: center; 
        }
        .modal-content { 
            background: #fff; padding: 40px; border-radius: 24px; 
            width: 90%; max-width: 420px; position: relative;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            animation: modalPop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        @keyframes modalPop { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
        
        .close-btn { position: absolute; top: 20px; right: 20px; font-size: 1.2rem; color: #ccc; cursor: pointer; transition: 0.2s; }
        .close-btn:hover { color: var(--p-dark); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { font-size: 0.8rem; font-weight: 700; color: var(--p-text-secondary); margin-bottom: 8px; display: block; }
        .form-group input { 
            width: 100%; padding: 14px; background: var(--p-bg-secondary); border: 1px solid transparent; 
            border-radius: 12px; font-size: 1rem; transition: 0.2s; font-family: var(--font-main);
        }
        .form-group input:focus { background: #fff; border-color: var(--p-accent); outline: none; }
        
        .btn-submit { 
            width: 100%; padding: 15px; background: var(--p-dark); color: white; border: none; 
            border-radius: 12px; cursor: pointer; font-weight: 700; font-size: 1rem; margin-top: 10px;
            transition: 0.2s;
        }
        .btn-submit:hover { background: #000; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        
        .switch-form { font-size: 0.9rem; color: #999; margin-top: 20px; text-align: center; }
        .switch-form a { color: var(--p-accent); font-weight: 700; text-decoration: none; cursor: pointer; }

        .auth-msg { text-align: center; margin-bottom: 20px; font-size: 0.9rem; padding: 12px; border-radius: 8px; font-weight: 600; }
        .msg-error { background: #ffe5e5; color: #d32f2f; }
        .msg-success { background: #e5ffe7; color: #2e7d32; }

        /* Mobile Menu */
        .hamburger { display: none; font-size: 1.2rem; cursor: pointer; }
        .mobile-menu-container {
            position: fixed; top: var(--header-h); left: 0; width: 100%; 
            background: #fff; border-bottom: 1px solid #eee; z-index: 999;
            flex-direction: column; padding: 20px; gap: 15px;
            transform: translateY(-150%); transition: 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: var(--shadow-md); display: flex;
        }
        .mobile-menu-container.active { transform: translateY(0); }
        .mobile-link { font-size: 1.1rem; font-weight: 600; text-decoration: none; color: var(--p-dark); padding: 10px 0; border-bottom: 1px solid #f5f5f7; }

        @media (max-width: 992px) {
            header { padding: 0 20px; }
            .center-nav, .search-form, .user-name { display: none; }
            .hamburger { display: block; }
            .user-menu { border-left: none; padding-left: 0; }
        }
    </style>
</head>
<body>

    <header id="main-header">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div class="hamburger" onclick="toggleMobileMenu()">
                <i class="fa-solid fa-bars"></i>
            </div>
            <a href="index.php" class="logo">
                <i class="fa-solid fa-bolt"></i> SIRIT
            </a>
        </div>
        
        <nav class="center-nav">
            <a href="index.php" class="nav-link <?php echo isActive('index.php'); ?>">Discovery</a>
            <a href="product.php" class="nav-link <?php echo isActive('product.php'); ?>">Collection</a>
            <?php if (isset($_SESSION['username'])): ?>
                <a href="history.php" class="nav-link <?php echo isActive('history.php'); ?>">Orders</a>
            <?php endif; ?>
            <a href="about.php" class="nav-link <?php echo isActive('about.php'); ?>">Support</a>
        </nav>

        <div class="right-nav">
            <form action="index.php" method="GET" class="search-form">
                <button type="submit"><i class="fas fa-search"></i></button>
                <input type="text" name="q" placeholder="Search..." value="<?php echo $search_query; ?>">
            </form>
            
            <?php if (isset($_SESSION['username'])): ?>
                <div class="user-menu">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <a href="admin_dashboard.php" class="icon-link" title="Admin"><i class="fa-solid fa-sliders"></i></a>
                    <?php endif; ?>

                    <a href="wishlist.php" class="icon-link" title="Wishlist"><i class="fa-regular fa-heart"></i></a>
                    <a href="index.php?logout=1" class="icon-link" title="Logout" onclick="return confirm('Log out?')"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
                </div>
            <?php else: ?>
                <a onclick="openModal('login')" class="icon-link" title="Login" style="cursor: pointer;"><i class="fa-regular fa-user"></i></a>
            <?php endif; ?>

            <a href="cart.php" class="icon-link">
                <i class="fa-solid fa-bag-shopping"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <div class="mobile-menu-container" id="mobileMenu">
        <form action="index.php" method="GET" class="search-form" style="width:100%; background:#f5f5f7;">
            <button type="submit"><i class="fas fa-search"></i></button>
            <input type="text" name="q" placeholder="Search product..." style="width:100%;" value="<?php echo $search_query; ?>">
        </form>

        <a href="index.php" class="mobile-link">Discovery</a>
        <a href="product.php" class="mobile-link">Collection</a>
        <?php if (isset($_SESSION['username'])): ?>
            <a href="history.php" class="mobile-link">My Orders</a>
            <a href="wishlist.php" class="mobile-link">My Wishlist</a>
            <a href="index.php?logout=1" class="mobile-link" style="color:#d32f2f;">Sign Out</a>
        <?php else: ?>
            <a onclick="openModal('login'); toggleMobileMenu()" class="mobile-link" style="color:var(--p-accent);">Sign In / Register</a>
        <?php endif; ?>
    </div>

    <div id="auth-modal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></span>
            
            <form id="login-form" action="login_db.php" method="POST">
                <h2 style="text-align:center; margin-bottom:5px; font-weight:800;">Welcome Back</h2>
                <p style="text-align:center; color:#999; margin-bottom:25px; font-size:0.9rem;">Please enter your details</p>
                
                <?php if(isset($_SESSION['error']) && isset($_GET['login_error'])): ?>
                    <div class="auth-msg msg-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                <?php if(isset($_GET['login_error']) && $_GET['login_error'] == 'success' && isset($_SESSION['success'])): ?>
                    <div class="auth-msg msg-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Username / Email</label>
                    <input type="text" name="username_or_email" required placeholder="Enter username">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter password">
                </div>
                
                <input type="hidden" name="current_url" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" name="login_btn" class="btn-submit">Sign In</button>
                
                <div class="switch-form">
                    New here? <a onclick="switchMode('register')">Create Account</a>
                </div>
            </form>

            <form id="register-form" action="register_db.php" method="POST" style="display: none;">
                <h2 style="text-align:center; margin-bottom:5px; font-weight:800;">Join Sirit</h2>
                <p style="text-align:center; color:#999; margin-bottom:25px; font-size:0.9rem;">Create your free account</p>
                
                <?php if(isset($_SESSION['error']) && isset($_GET['register_error'])): ?>
                    <div class="auth-msg msg-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
                
                <button type="submit" name="register_btn" class="btn-submit">Register</button>
                
                <div class="switch-form">
                    Already a member? <a onclick="switchMode('login')">Sign In</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Header Scroll Effect
        window.addEventListener('scroll', () => {
            const header = document.getElementById('main-header');
            if (window.scrollY > 10) {
                header.style.background = 'rgba(255, 255, 255, 0.95)';
                header.style.boxShadow = 'var(--shadow-sm)';
            } else {
                header.style.background = 'rgba(255, 255, 255, 0.85)';
                header.style.boxShadow = 'none';
            }
        });

        // Menu & Modal Logic
        function toggleMobileMenu() { document.getElementById('mobileMenu').classList.toggle('active'); }
        
        function openModal(mode) { 
            document.getElementById('auth-modal').style.display = 'flex'; 
            document.body.style.overflow = 'hidden'; 
            switchMode(mode); 
        }

        function closeModal() { 
            document.getElementById('auth-modal').style.display = 'none'; 
            document.body.style.overflow = 'auto';
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        document.getElementById('auth-modal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        
        function switchMode(mode) {
            const loginF = document.getElementById('login-form');
            const regF = document.getElementById('register-form');
            if(mode === 'login') { 
                loginF.style.display = 'block'; regF.style.display = 'none'; 
            } else { 
                loginF.style.display = 'none'; regF.style.display = 'block'; 
            }
        }

        // Auto Trigger Modal from URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('login_error')) openModal('login');
        if (urlParams.has('register_error')) openModal('register');
    </script>