<?php  
session_start();
if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit;
}

include "config.php";

$role = $_SESSION['role']; // ambil role dari session

// Count totals
$records_count     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM records"))['c'];
$categories_count  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM categories"))['c'];
$users_count       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))['c'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RMS Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {font-family: "Poppins", sans-serif; background: linear-gradient(135deg, #e0f7fa, #f3f6fa);}
.navbar-custom {background: #fff; box-shadow:0 4px 12px rgba(0,0,0,0.1); padding:15px 25px; position:fixed; top:0; width:100%; display:flex; justify-content:space-between; align-items:center; z-index:2000;}
.navbar-custom .btn {font-weight:500;}
.sidebar {width:230px; height:100vh; background:#fff; position:fixed; left:0; top:68px; padding-top:30px; box-shadow:3px 0 12px rgba(0,0,0,0.08); border-right:1px solid #ddd;}
.sidebar a {display:block; padding:14px 25px; text-decoration:none; font-weight:500; color:#333; margin-bottom:5px; border-radius:10px; transition:0.25s;}
.sidebar a:hover, .sidebar .active {background:#0d6efd; color:white;}
.content-area {margin-left:250px; margin-top:90px; padding:20px 40px;}
.welcome-box {background:#fff; padding:30px; border-radius:20px; box-shadow:0 4px 20px rgba(0,0,0,0.10); margin-bottom:30px; border-left:5px solid #0d6efd;}
.dash-card {background:#fff; border-radius:20px; padding:25px; box-shadow:0 4px 18px rgba(0,0,0,0.10); text-align:center; transition:transform 0.25s, box-shadow 0.25s;}
.dash-card:hover {transform:translateY(-6px); box-shadow:0 8px 25px rgba(0,0,0,0.15);}
.dash-icon {width:70px; margin-bottom:15px;}
.card-title {font-size:18px; font-weight:600;}
.card-count {font-size:30px; font-weight:700; color:#0d6efd; margin-bottom:10px;}
.footer-top {width:100%; background:#0d6efd; color:white; text-align:center; padding:15px 0;}
.footer-top img {width:80px; margin-bottom:5px;}
.footer-bottom {width:100%; text-align:center; padding:15px 0; background:#f8f9fa; border-top:2px solid #ddd; color:#333; box-shadow:0 -3px 10px rgba(0,0,0,0.05); position:fixed; bottom:0; left:0;}
</style>
</head>
<body>

<!-- TOP NAVBAR -->
<nav class="navbar navbar-custom">
    <span class="fw-bold fs-4">📁 RMS SYSTEM</span>
    <div>
        <a href="index.php" class="btn btn-outline-primary me-2">Home</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</nav>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="dashboard.php" class="active">🏠 Dashboard</a>
    <a href="records/index.php">📄 Records</a>
    <a href="categories/index.php">🗂️ Categories</a>
    <?php if($role == 'admin'): ?>
        <a href="users/index.php">👤 Users</a>
    <?php endif; ?>
</div>

<!-- CONTENT -->
<div class="content-area">
    <div class="welcome-box">
        <h3 class="fw-bold">Welcome Back, <?= $_SESSION['username'] ?> 👋</h3>
        <p>Your system overview is shown below.</p>
        <p>Role: <strong><?= ucfirst($role) ?></strong></p>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="dash-card">
                <img src="images/records.png" class="dash-icon">
                <div class="card-title">Total Records</div>
                <div class="card-count"><?= $records_count ?></div>
                <a href="records/index.php" class="btn btn-primary w-100">Manage Records</a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dash-card">
                <img src="images/category.png" class="dash-icon">
                <div class="card-title">Total Categories</div>
                <div class="card-count"><?= $categories_count ?></div>
                <a href="categories/index.php" class="btn btn-success w-100">Manage Categories</a>
            </div>
        </div>

        <?php if($role == 'admin'): ?>
        <div class="col-md-4">
            <div class="dash-card">
                <img src="images/users.png" class="dash-icon">
                <div class="card-title">Total Users</div>
                <div class="card-count"><?= $users_count ?></div>
                <a href="users/index.php" class="btn btn-warning w-100">Manage Users</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- FOOTER -->
<div class="footer-top">
    <img src="images/logo.png" alt="Logo">
    <div>📌 Records Management System</div>
</div>
<div class="footer-bottom">
    © 2025 Hexara.Corp Records Management System. All rights reserved.
</div>

</body>
</html>
