<?php 
require_once 'header.php'; 
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Cinzel:wght@700&display=swap" rel="stylesheet">

<style>
/* --- Settings คุมโทน Minimal Black --- */
body {
    background-color: #ffffff; /* เปลี่ยนเป็นพื้นหลังขาวเพื่อให้เข้ากับหน้าอื่น */
    min-height: 100vh;
}

.about-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 120px 20px;
    text-align: center;
    color: #000;
}

.heading {
    font-family: 'Cinzel', serif;
    font-size: 3.5rem;
    font-weight: 700;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 4px;
    color: #000;
    /* เอฟเฟกต์ค่อยๆ โผล่ตอนโหลด */
    animation: fadeInDown 1s ease-out;
}

@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.sub-heading {
    font-family: 'Inter', sans-serif;
    font-size: 0.9rem;
    color: #888;
    max-width: 700px;
    margin: 0 auto 80px auto;
    line-height: 2;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.team-grid {
    display: flex;
    justify-content: center;
    gap: 50px;
    flex-wrap: wrap;
}

.dev-card {
    background: #fff;
    border: 1px solid #eee; /* เส้นขอบบางๆ แบบแพงๆ */
    border-radius: 0px; /* ทรงเหลี่ยมแบบ Minimal */
    padding: 60px 40px;
    width: 350px;
    transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1);
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.02);
}

.dev-card:hover {
    transform: translateY(-15px);
    border-color: #000;
    box-shadow: 0 30px 60px rgba(0,0,0,0.1);
}

.profile-circle {
    width: 100px;
    height: 100px;
    margin: 0 auto 30px auto;
    background: #000; /* วงกลมดำสนิท */
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    color: #fff;
    transition: 0.5s;
}

.dev-card:hover .profile-circle {
    transform: scale(1.1);
    background: #333;
}

.dev-name {
    font-family: 'Inter', sans-serif;
    font-size: 1.4rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: #000;
}

.dev-role {
    color: #888;
    font-size: 0.75rem;
    font-weight: 600;
    margin-bottom: 25px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
}

.dev-desc {
    color: #555;
    font-size: 0.9rem;
    line-height: 1.8;
    margin-bottom: 30px;
}

/* โซเชียลมีเดีย */
.social-links {
    display: flex;
    justify-content: center;
    gap: 20px;
}

.social-links a {
    color: #ccc;
    font-size: 1.1rem;
    transition: 0.3s;
}

.social-links a:hover {
    color: #000;
}

/* เส้นวิ่งใต้การ์ดเมื่อ Hover */
.dev-card::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: #000;
    transform: scaleX(0);
    transition: transform 0.4s ease;
}

.dev-card:hover::after {
    transform: scaleX(1);
}

@media (max-width: 768px) {
    .heading { font-size: 2.5rem; }
    .dev-card { width: 100%; }
}
</style>

<div class="about-container">
    <div class="header-section">
        <h1 class="heading">The Creators</h1>
        <p class="sub-heading">
            Computer Project / <span style="color: #000; font-weight: 700;">Sirit Shop</span> <br>
            A Fusion of High-Performance Gear and Minimalist Design
        </p>
    </div>

    <div class="team-grid">
        <div class="dev-card">
            <div class="profile-circle">
                <i class="fas fa-terminal"></i>
            </div>
            <div class="dev-name">Siwat Kaewmee</div>
            <div class="dev-role">Full Stack Developer</div>
            <p class="dev-desc">
                Leading the UI/UX architecture and <br>
                frontend logic implementation.
            </p>
            <div class="social-links">
                <a href="#"><i class="fab fa-github"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>

        <div class="dev-card">
            <div class="profile-circle">
                <i class="fas fa-database"></i>
            </div>
            <div class="dev-name">Wharit Poljaroensomboon</div>
            <div class="dev-role">Database Engineer</div>
            <p class="dev-desc">
                Managing backend infrastructure and <br>
                transactional security.
            </p>
            <div class="social-links">
                <a href="#"><i class="fab fa-github"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>