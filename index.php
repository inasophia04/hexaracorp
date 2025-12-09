<?php
session_start();
include "config.php"; // pastikan config.php betul connect ke database

// Kalau dah login, redirect ikut role
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === "admin") {
        header("Location: dashboard/admin_dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === "staff") {
        header("Location: dashboard/staff_dashboard.php");
        exit;
    }
}

// Kira stats untuk kotak bawah carousel
$records_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM records"))['c'] ?? 0;
$categories_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM categories"))['c'] ?? 0;
$users_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))['c'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hexara System - Records Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body, html {
    font-family: "Poppins", sans-serif;
    background: linear-gradient(135deg, #e0ebfdff 0%, #e4e8f0 100%);
    margin: 0;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* ===== HEADER ===== */
header {
    background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
    color: #fff;
    padding: 30px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    position: sticky;
    top: 0;
    z-index: 1000;
}

header .logo-container {
    display: flex;
    align-items: center;
    gap: 18px;
}

header .logo-container img {
    width: 100px;
    height: 100px;
    object-fit: contain;
    border-radius: 10px;
    transition: transform 0.3s ease;
}

header .logo-container img:hover {
    transform: scale(1.05);
}

header .logo-text {
    display: flex;
    flex-direction: column;
}

header .logo-text .company-name {
    font-size: 30px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 0;
    line-height: 1.2;
    letter-spacing: 0.5px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

header .logo-text .system-name {
    font-size: 13px;
    font-weight: 400;
    color: #a5d8ff;
    margin-top: 3px;
    letter-spacing: 0.8px;
    text-transform: uppercase;
}

header nav {
    display: flex;
    gap: 30px;
    align-items: center;
}

header nav a {
    color: #e0f2fe;
    text-decoration: none;
    font-weight: 600;
    font-size: 20px;
    transition: all 0.3s ease;
    padding: 8px 15px;
    border-radius: 25px;
    position: relative;
}

header nav a:hover {
    color: #ffffff;
    background: rgba(255, 255, 255, 0.15);
    transform: translateY(-2px);
}

header nav a::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 2px;
    background: #a5d8ff;
    transition: width 0.3s ease;
}

header nav a:hover::after {
    width: 70%;
}

/* ===== CAROUSEL ===== */
.carousel-container {
    margin: 30px auto 0;
    max-width: 1200px;
    padding: 0 20px;
}

.carousel-item img {
    height: 600px;
    width: 100%;
    object-fit: cover;
    border-radius: 20px 20px 0 0;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

/* CAPTION DI BAWAH GAMBAR */
.caption-below {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    color: white;
    padding: 25px;
    border-radius: 0 0 20px 20px;
    margin-top: -5px;
    text-align: center;
    box-shadow: 0 10px 25px rgba(106, 17, 203, 0.2);
    position: relative;
    overflow: hidden;
}

.caption-below::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transition: left 0.7s;
}

.caption-below:hover::before {
    left: 100%;
}

.caption-below h5 {
    font-size: 26px;
    font-weight: 700;
    margin-bottom: 8px;
    position: relative;
    z-index: 1;
}

.caption-below p {
    font-size: 16px;
    margin-bottom: 0;
    opacity: 0.9;
    position: relative;
    z-index: 1;
}

/* ===== STATS SECTION ===== */
.stats-section {
    margin: 60px auto;
    display: flex;
    justify-content: center;
    gap: 30px;
    flex-wrap: wrap;
    padding: 0 20px;
}

.stat-card {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    color: white;
    border-radius: 20px;
    padding: 30px 45px;
    box-shadow: 0 15px 30px rgba(106, 17, 203, 0.25);
    text-align: center;
    min-width: 200px;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    border: none;
}

.stat-card:hover {
    transform: translateY(-10px) scale(1.05);
    box-shadow: 0 20px 40px rgba(106, 17, 203, 0.35);
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.7s;
}

.stat-card:hover::before {
    left: 100%;
}

.stat-card h3 {
    font-size: 42px;
    font-weight: 800;
    margin-bottom: 5px;
    position: relative;
    z-index: 1;
}

.stat-card p {
    margin-top: 5px;
    color: rgba(255, 255, 255, 0.9);
    font-size: 18px;
    font-weight: 500;
    position: relative;
    z-index: 1;
}

/* ===== VISION MISSION OBJECTIVE SECTION ===== */
.vmo-section {
    margin: 40px auto;
    max-width: 1200px;
    padding: 0 20px;
}

.vmo-row {
    display: flex;
    gap: 30px;
    margin-bottom: 30px;
}

.vmo-card {
    border-radius: 20px;
    padding: 35px;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.08);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    flex: 1;
    min-height: 320px;
    display: flex;
    flex-direction: column;
    position: relative;
    overflow: hidden;
    border: none;
}

.vmo-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    transition: height 0.4s;
}

.vmo-card:hover::before {
    height: 100%;
    opacity: 0.1;
}

.vmo-card:hover {
    transform: translateY(-12px) scale(1.03);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
}

.vmo-card h4 {
    font-size: 26px;
    font-weight: 700;
    margin-bottom: 25px;
    padding-bottom: 15px;
    text-align: center;
    position: relative;
    z-index: 2;
}

.vmo-card h4::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 70px;
    height: 4px;
    border-radius: 2px;
}

.vmo-card p {
    color: #333;
    font-size: 17px;
    line-height: 1.7;
    text-align: center;
    margin-top: auto;
    margin-bottom: auto;
    position: relative;
    z-index: 2;
}

.vmo-card .card-icon {
    font-size: 50px;
    text-align: center;
    margin-bottom: 25px;
    position: relative;
    z-index: 2;
    transition: transform 0.3s ease;
}

.vmo-card:hover .card-icon {
    transform: scale(1.1);
}

/* WARNA BACKGROUND SOFT UNTUK SETIAP KOTAK */
.vision-card {
    background: linear-gradient(135deg, #e0f2ff 0%, #c7d2fe 100%);
    color: #333;
}

.vision-card::before {
    background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
}

.vision-card h4 {
    color: #1e40af;
}

.vision-card h4::after {
    background: #1e40af;
}

.mission-card {
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    color: #333;
}

.mission-card::before {
    background: linear-gradient(135deg, #10b981 0%, #065f46 100%);
}

.mission-card h4 {
    color: #065f46;
}

.mission-card h4::after {
    background: #065f46;
}

.objective-card {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    color: #333;
}

.objective-card::before {
    background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);
}

.objective-card h4 {
    color: #92400e;
}

.objective-card h4::after {
    background: #92400e;
}

.objective-card p {
    text-align: left;
    padding-left: 20px;
}

.objective-card ul {
    list-style-type: none;
    padding-left: 20px;
    text-align: left;
}

.objective-card li {
    margin-bottom: 8px;
    position: relative;
    padding-left: 25px;
}

.objective-card li::before {
    content: '✓';
    position: absolute;
    left: 0;
    color: #92400e;
    font-weight: bold;
}

/* Responsive design */
@media (max-width: 992px) {
    .vmo-row {
        flex-direction: column;
    }
    
    .vmo-card {
        min-height: 280px;
    }
    
    .stats-section {
        gap: 20px;
    }
    
    .stat-card {
        min-width: 180px;
        padding: 25px 35px;
    }
}

@media (max-width: 768px) {
    header {
        padding: 15px 20px;
        flex-direction: column;
        gap: 15px;
    }
    
    header nav {
        gap: 20px;
    }
    
    header .logo-text .company-name {
        font-size: 22px;
    }
    
    .carousel-item img {
        height: 350px;
    }
    
    .caption-below h5 {
        font-size: 22px;
    }
    
    .stat-card h3 {
        font-size: 36px;
    }
    
    .vmo-card {
        padding: 25px;
        min-height: 260px;
    }
    
    .vmo-card h4 {
        font-size: 22px;
    }
}

/* ===== FOOTER ===== */
footer {
    background: linear-gradient(135deg, #2c3e50 0%, #4b6cb7 100%);
    color: #fff;
    padding: 50px 20px 20px;
    margin-top: auto;
}

footer .footer-logo {
    width: 80px;
    height: auto;
    margin-bottom: 15px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

footer h5 {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 20px;
    color: #ffffff;
    position: relative;
    padding-bottom: 10px;
}

footer h5::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 40px;
    height: 3px;
    background: #a5d8ff;
    border-radius: 2px;
}

footer p {
    font-size: 14px;
    color: #dcdcdc;
    line-height: 1.7;
}

footer ul {
    list-style: none;
    padding-left: 0;
}

footer ul li {
    margin-bottom: 12px;
}

footer ul li a {
    color: #dcdcdc;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

footer ul li a:hover {
    color: #a5d8ff;
    transform: translateX(5px);
}

footer .copyright {
    text-align: center;
    font-size: 13px;
    color: #a0aec0;
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}
</style>
</head>
<body>

<!-- ===== HEADER ===== -->
<header>
    <div class="logo-container">
        <img src="images/logohexara.png" alt="Hexara Logo">
        <div class="logo-text">
            <div class="company-name">HEXARA CORPORATION</div>
            <div class="system-name">Records Management System</div>
        </div>
    </div>
    <nav>
        <a href="index.php"><i class="fas fa-home"></i> Home</a>
        <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
        <a href="register.php"><i class="fas fa-user-plus"></i> Register</a>
    </nav>
</header>

<!-- ===== CAROUSEL ===== -->
<div class="container carousel-container">
    <div id="rmsCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="images/indexrms.jpg" class="d-block w-100" alt="Slide 1">
            </div>
            <div class="carousel-item">
                <img src="images/slide1.jpg" class="d-block w-100" alt="Slide 2">
            </div>
            <div class="carousel-item">
                <img src="images/contact.jpg" class="d-block w-100" alt="Slide 2">
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#rmsCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#rmsCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
    
    <!-- CAPTION DI BAWAH (BUKAN BERTINDIH) -->
    <div class="caption-below" id="dynamicCaption">
        <h5>Organize Your Records</h5>
        <p>Manage categories, records, and users easily.</p>
    </div>
</div>

<!-- ===== VISION, MISSION, OBJECTIVE SECTION ===== -->
<div class="vmo-section">
    <!-- Vision & Mission (sebelah menyebelah) -->
    <div class="vmo-row">
        <div class="vmo-card vision-card">
            <div class="card-icon"><i class="fas fa-eye"></i></div>
            <h4>Vision</h4>
            <p>To be the leading Records Management System that transforms how organizations handle, store, and access their vital information securely and efficiently.</p>
        </div>
        
        <div class="vmo-card mission-card">
            <div class="card-icon"><i class="fas fa-bullseye"></i></div>
            <h4>Mission</h4>
            <p>To provide a secure, efficient, and user-friendly platform for managing records while ensuring data integrity, accessibility, and compliance for all users.</p>
        </div>
    </div>
    
    <!-- Objective (bawah) -->
    <div class="vmo-row">
        <div class="vmo-card objective-card" style="flex: 1;">
            <div class="card-icon"><i class="fas fa-chart-line"></i></div>
            <h4>Objective</h4>
            <ul>
                <li>Streamline record management processes</li>
                <li>Enhance data security and compliance</li>
                <li>Improve accessibility and user experience</li>
                <li>Support organizational efficiency and productivity</li>
                <li>Reduce manual work through automation</li>
            </ul>
        </div>
    </div>
</div>

<!-- ===== STATS SECTION ===== -->
<div class="stats-section container">
    <div class="stat-card">
        <h3><?= $records_count ?></h3>
        <p><i class="fas fa-file-alt"></i> Records</p>
    </div>
    <div class="stat-card">
        <h3><?= $categories_count ?></h3>
        <p><i class="fas fa-folder"></i> Categories</p>
    </div>
    <div class="stat-card">
        <h3><?= $users_count ?></h3>
        <p><i class="fas fa-users"></i> Users</p>
    </div>
</div>

<!-- ===== FOOTER ===== -->
<footer>
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-3 mb-4 text-center text-md-start">
                <img src="images/logohexara.png" alt="Hexara Logo" class="footer-logo">
                <p style="font-size: 12px; color: #a0aec0; margin-top: 10px;">Secure & Efficient Record Management</p>
            </div>
            <div class="col-md-5 mb-4 mb-md-0">
                <h5>About Hexara System</h5>
                <p>Hexara Records Management System helps organizations manage and organize records efficiently. Public users can browse information while registered users can manage data securely with role-based access control.</p>
            </div>
            <div class="col-md-4 text-center text-md-start">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="index.php"><i class="fas fa-chevron-right"></i> Home</a></li>
                    <li><a href="login.php"><i class="fas fa-chevron-right"></i> Login</a></li>
                    <li><a href="register.php"><i class="fas fa-chevron-right"></i> Register</a></li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            © <?php echo date('Y'); ?> Hexara Corporation - Records Management System. All Rights Reserved.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// JavaScript untuk tukar caption mengikut slide
const rmsCarousel = document.getElementById('rmsCarousel');
const dynamicCaption = document.getElementById('dynamicCaption');
const captions = [
    { title: "Organize Your Records", text: "Manage categories, records, and users easily with our intuitive system." },
    { title: "Secure & Efficient", text: "Advanced security features to protect your valuable data with role-based access." },
    { title: "Accessible Anytime", text: "Cloud-based solution accessible from anywhere, on any device." }
];

rmsCarousel.addEventListener('slid.bs.carousel', function (event) {
    const activeIndex = event.to;
    dynamicCaption.innerHTML = `
        <h5>${captions[activeIndex].title}</h5>
        <p>${captions[activeIndex].text}</p>
    `;
});

// Auto-rotate carousel
const myCarousel = document.querySelector('#rmsCarousel');
const carousel = new bootstrap.Carousel(myCarousel, {
    interval: 4000,
    wrap: true
});
</script>

</body>
</html>