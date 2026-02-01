<link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@300;400;600&display=swap" rel="stylesheet">

<style>
    :root {
        --primary-black: #111;
        --modal-bg: rgba(0, 0, 0, 0.6);
        --error-color: #ff3b30;
    }

    footer {
        text-align: center;
        padding: 40px 0;
        border-top: 1px solid #f0f0f0;
        font-family: 'Inter', 'Anuphan', sans-serif;
        color: #888;
        font-size: 0.9rem;
        background: #fff;
    }

    /* --- Modern Modal Style --- */
    .modal {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: var(--modal-bg);
        backdrop-filter: blur(8px); /* เพิ่มความเบลอให้ดูพรีเมียมขึ้น */
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease; /* Smooth fade in/out via JS */
    }

    /* Class สำหรับ Show Modal (ใช้ JS Toggle) */
    .modal.show {
        display: flex;
        opacity: 1;
    }

    .modal-content {
        background-color: #fff;
        padding: 40px;
        border-radius: 24px;
        width: 90%; /* ปรับให้ Responsive บนมือถือ */
        max-width: 420px;
        position: relative;
        box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        font-family: 'Anuphan', sans-serif;
        transform: scale(0.95);
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .modal.show .modal-content {
        transform: scale(1);
    }

    .close-btn {
        position: absolute;
        top: 20px;
        right: 25px;
        font-size: 24px;
        cursor: pointer;
        color: #ccc;
        transition: 0.3s;
        z-index: 10;
    }
    .close-btn:hover { color: #000; transform: rotate(90deg); }

    .modal h2 {
        font-weight: 700;
        margin-bottom: 25px;
        text-align: center;
        font-size: 1.8rem;
    }

    .form-group { margin-bottom: 20px; text-align: left; }
    .form-group label { display: block; margin-bottom: 8px; font-size: 0.9rem; font-weight: 600; color: #333; }
    
    .form-group input {
        width: 100%;
        padding: 14px;
        border: 1px solid #e0e0e0;
        border-radius: 12px;
        box-sizing: border-box;
        font-family: 'Anuphan', sans-serif;
        transition: 0.3s;
        background: #fdfdfd;
        font-size: 1rem;
    }
    .form-group input:focus {
        border-color: var(--primary-black);
        background: #fff;
        outline: none;
        box-shadow: 0 0 0 4px rgba(0,0,0,0.05);
    }

    .btn-submit {
        width: 100%;
        padding: 16px;
        background: var(--primary-black);
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: 0.3s;
        margin-top: 10px;
    }
    .btn-submit:hover { background: #333; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }

    .error-msg {
        background: #fff5f5;
        color: var(--error-color);
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 0.9rem;
        border: 1px solid #ffebeb;
        display: flex; align-items: center; gap: 10px;
    }

    .switch-form {
        margin-top: 25px;
        font-size: 0.95rem;
        color: #666;
        text-align: center;
    }
    .switch-form a {
        color: var(--primary-black);
        text-decoration: underline;
        font-weight: 600;
        cursor: pointer;
        margin-left: 5px;
    }
    
    /* Responsive */
    @media (max-width: 480px) {
        .modal-content { padding: 30px 20px; }
        .modal h2 { font-size: 1.5rem; }
    }
</style>

<footer>
    <p>&copy; <?php echo date("Y"); ?> IT Shop Online. All Rights Reserved.</p>
</footer>

<div id="auth-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        
        <form id="login-form" action="login_db.php" method="POST">
            <h2>Welcome Back</h2>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="error-msg">
                    <i class="fas fa-exclamation-circle"></i> 
                    <span><?= htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <?php if(isset($_SESSION['csrf_token'])): ?>
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Username or Email</label>
                <input type="text" name="username_or_email" placeholder="ชื่อผู้ใช้หรืออีเมล" required autocomplete="username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
            </div>
            <button type="submit" name="login_btn" class="btn-submit">Sign In</button>
            <div class="switch-form">
                New here? <a onclick="switchMode('register')">Create an Account</a>
            </div>
        </form>

        <form id="register-form" action="register_db.php" method="POST" style="display: none;" onsubmit="return validateRegister()">
            <h2>Create Account</h2>
            
            <div id="js-error" class="error-msg" style="display:none;"></div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="ภาษาอังกฤษ A-Z, 0-9" required autocomplete="username" pattern="[a-zA-Z0-9_]+" title="ภาษาอังกฤษและตัวเลขเท่านั้น">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="example@mail.com" required autocomplete="email">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" id="reg_password" placeholder="อย่างน้อย 6 ตัวอักษร" required autocomplete="new-password" minlength="6">
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" id="reg_confirm" placeholder="ใส่รหัสผ่านอีกครั้ง" required autocomplete="new-password">
            </div>
            <button type="submit" name="register_btn" class="btn-submit">Sign Up</button>
            <div class="switch-form">
                Already have an account? <a onclick="switchMode('login')">Sign In</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>

<script>
    const modal = document.getElementById('auth-modal');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const jsError = document.getElementById('js-error');

    function openModal(mode = 'login') {
        // ใช้ class 'show' เพื่อ trig transition
        modal.classList.add('show'); 
        switchMode(mode);
    }

    function closeModal() {
        modal.classList.remove('show');
    }

    // ปิด Modal เมื่อคลิกพื้นหลัง
    window.onclick = function(event) {
        if (event.target == modal) closeModal();
    }

    function switchMode(mode) {
        // Reset forms/errors เมื่อสลับหน้า
        jsError.style.display = 'none';
        
        if(mode === 'login') {
            loginForm.style.display = 'block';
            registerForm.style.display = 'none';
        } else {
            loginForm.style.display = 'none';
            registerForm.style.display = 'block';
        }
    }

    // Client-side Validation: เช็ค Password ตรงกันไหมก่อนส่ง
    function validateRegister() {
        const pass = document.getElementById('reg_password').value;
        const confirm = document.getElementById('reg_confirm').value;

        if (pass !== confirm) {
            jsError.style.display = 'flex';
            jsError.innerHTML = '<i class="fas fa-times-circle"></i> รหัสผ่านไม่ตรงกัน';
            return false; // ห้าม submit
        }
        return true; // อนุญาตให้ submit
    }

    // Auto trigger from PHP Logic
    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        
        // กรณีมี Error จาก Login
        if (urlParams.has('login_error') || document.querySelector('#login-form .error-msg')) {
            openModal('login');
        }
        
        // กรณีมี Error จาก Register (ส่ง register_error=1 มาใน URL)
        if (urlParams.has('register_error')) {
            openModal('register');
        }
    });
</script>