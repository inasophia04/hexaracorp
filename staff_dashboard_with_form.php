<?php
session_start();
include "../config.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff'){
    header("Location: ../login.php");
    exit;
}

// ------------------------
// Hardcoded departments & categories
// ------------------------
$departments_list = [
    "General",
    "Human Resource (HR)",
    "Finance & Account",
    "Marketing & Sales",
    "Research & Development",
    "Customer Support",
    "IT",
    "Admin",
    "Operations",
    "Policy & Legal"
];

$dept_categories = [
    "Human Resource (HR)" => [
        "Leave / Cuti",
        "Complaint / Aduan",
        "Meeting Minutes",
        "Staff Claim",
        "Performance Review",
        "Training Request"
    ],
    "Finance & Account" => [
        "Invoice",
        "Bill",
        "Receipt",
        "Purchase Order (PO)",
        "Payment Voucher",
        "Budget Request"
    ],
    "Marketing & Sales" => [
        "Campaign Proposal",
        "Promotion Request",
        "Advertisement Budget",
        "Market Research File"
    ],
    "Research & Development" => [
        "R&D Proposal",
        "Lab Report",
        "Project Plan",
        "Test Result"
    ],
    "Customer Support" => [
        "Customer Complaint",
        "Service Report",
        "SOP Request"
    ],
    "IT" => [
        "System Issue Report",
        "Request New Equipment",
        "Network Complaint",
        "Software Installation Form"
    ],
    "Admin" => [
        "Office Memo",
        "Facility Request",
        "Booking Form"
    ],
    "Operations" => [
        "Operation Report",
        "Shipment Notice",
        "Maintenance Request"
    ],
    "Policy & Legal" => [
        "Policy Document",
        "Legal Memo",
        "Compliance Report",
        "Contract / Agreement",
        "Regulation Update"
    ],
    "General" => [
        "General Document",
        "Announcement"
    ]
];

// ------------------------
// GET USER'S DEPARTMENT FROM SESSION
// ------------------------
$user_department = $_SESSION['department'] ?? 'General';

// ------------------------
// Pagination & record query (STAFF ONLY SEE RECORDS FROM THEIR DEPARTMENT)
// ------------------------
$per_page = 6;
$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
$offset = ($page-1)*$per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$filter_dept = isset($_GET['department']) ? $_GET['department'] : "";
$filter_cat = isset($_GET['category']) ? $_GET['category'] : "";

$where_clauses = ["r.department = ?"]; // STAFF ONLY SEE THEIR DEPARTMENT RECORDS
$params = [$user_department];
$types = "s";

if($search !== "") {
    $where_clauses[] = "r.title LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

// If staff selects other department filter, still show only their department
if($filter_dept !== "" && $filter_dept !== "All" && $filter_dept !== $user_department) {
    $filter_dept = $user_department;
}

if($filter_cat !== "") {
    $where_clauses[] = "c.category_name = ?";
    $params[] = $filter_cat;
    $types .= "s";
}

$where_sql = "WHERE " . implode(" AND ", $where_clauses);

// Count records in staff's department
$count_sql = "SELECT COUNT(*) AS cnt FROM records r 
              LEFT JOIN categories c ON r.category_id=c.id 
              LEFT JOIN users u ON r.created_by = u.id 
              $where_sql";
$stmtCount = $conn->prepare($count_sql);
if($stmtCount){
    if(count($params)>0) $stmtCount->bind_param($types,...$params);
    $stmtCount->execute();
    $resCount = $stmtCount->get_result();
    $total_rows = ($row=$resCount->fetch_assoc()) ? intval($row['cnt']) : 0;
    $stmtCount->close();
}else{ 
    $total_rows=0; 
}

$total_pages = max(1, ceil($total_rows / $per_page));

// Fetch records from staff's department
$select_sql = "SELECT r.*, COALESCE(c.category_name,'') AS category_name, u.username 
               FROM records r 
               LEFT JOIN categories c ON r.category_id=c.id 
               LEFT JOIN users u ON r.created_by = u.id 
               $where_sql 
               ORDER BY r.created_at DESC 
               LIMIT ? OFFSET ?";

$stmt = $conn->prepare($select_sql);
if($stmt){
    $bind_types = $types . "ii";
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->bind_param($bind_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
}else{ 
    $result = false; 
    echo "Error preparing statement: " . $conn->error;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Staff Dashboard - RMS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    margin: 0;
    padding: 0;
}

.main-content {
    flex: 1;
    padding-bottom: 30px;
}

/* HEADER / NAVIGATION BAR */
.header {
    background: linear-gradient(90deg, #2c3e50, #34495e);
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 3px solid #3498db;
    width: 100%;
}
.header-container {
    max-width: 100%;
    margin: 0 auto;
    padding: 0 20px;
}
.navbar-custom {
    background: transparent;
    padding: 12px 0;
}
.navbar-brand {
    color: white !important;
    font-weight: 700;
    font-size: 1.5rem;
    display: flex;
    align-items: center;
    gap: 15px;
}
.navbar-brand img {
    border-radius: 10px;
    border: 2px solid rgba(255,255,255,0.3);
    box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    background: rgba(255,255,255,0.1);
}

/* Sidebar - hidden by default */
.sidebar { 
    width: 280px; 
    position: fixed; 
    top: 0; 
    left: -280px; /* Hidden off-screen */
    height: 100vh; 
    background: linear-gradient(180deg, #2c3e50 0%, #1a2530 100%);
    padding: 20px; 
    box-shadow: 3px 0 15px rgba(0,0,0,0.2);
    transition: all 0.3s ease;
    z-index: 1050;
    overflow-y: auto;
}
.sidebar.show {
    left: 0; /* Slide in when shown */
}

.overlay { 
    position: fixed; 
    inset: 0; 
    background: rgba(0,0,0,0.5); 
    display: none; 
    z-index: 1040; 
}
.overlay.show { 
    display: block; 
}

.main { 
    margin-left: 0;
    padding: 20px; 
    transition: margin-left 0.3s ease;
    flex: 1;
}
.main.sidebar-open {
    margin-left: 280px;
}

/* Dashboard button in navbar */
.dashboard-toggle-btn {
    background: linear-gradient(90deg, #3498db, #2980b9);
    border: none;
    color: white;
    padding: 8px 16px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    transition: all 0.3s;
}
.dashboard-toggle-btn:hover {
    background: linear-gradient(90deg, #2980b9, #1c5a7d);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
}

/* Logo styling */
.logo-container {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 10px;
    margin-bottom: 10px;
}

.logo-img {
    width: 45px;
    height: 45px;
    object-fit: contain;
    border: 2px solid rgba(255,255,255,0.2);
    border-radius: 8px;
    padding: 3px;
    background: rgba(255,255,255,0.1);
    transition: all 0.3s;
}

.logo-img:hover {
    border-color: #3498db;
    transform: scale(1.05);
}

/* User info badge */
.user-info-badge {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
}

/* Cards and boxes */
.card { 
    box-shadow: 0 6px 20px rgba(0,0,0,0.08); 
    border-radius: 12px; 
    border: none;
    transition: transform 0.3s; 
    background: white;
    height: 100%;
}
.card:hover { 
    transform: translateY(-5px); 
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

/* Department Grid - FIXED untuk 4 kolom per baris */
.dept-grid { 
    display: grid; 
    grid-template-columns: repeat(4, 1fr); 
    gap: 15px;
    margin-bottom: 20px;
}
.dept-box { 
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-radius: 12px; 
    padding: 20px; 
    text-align: center; 
    cursor: pointer; 
    border: 2px solid transparent;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    height: 120px;
    display: flex; 
    flex-direction: column;
    align-items: center; 
    justify-content: center;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}
.dept-box:hover { 
    transform: translateY(-5px);
    border-color: #3498db;
    box-shadow: 0 8px 25px rgba(52, 152, 219, 0.2);
}
.dept-box.selected { 
    border-color: #2ecc71; 
    background: linear-gradient(135deg, #e8f8ef 0%, #ffffff 100%);
    box-shadow: 0 8px 20px rgba(46, 204, 113, 0.25);
}

/* HIGHLIGHT USER'S DEPARTMENT */
.dept-box.user-dept {
    border-color: #6a11cb;
    background: linear-gradient(135deg, #e6e6ff 0%, #ffffff 100%);
    box-shadow: 0 8px 25px rgba(106, 17, 203, 0.2);
}

.dept-box.user-dept .dept-icon {
    color: #6a11cb;
}

.dept-box.user-dept::before {
    background: linear-gradient(90deg, #6a11cb, #2575fc);
    opacity: 1;
}

.dept-box.user-dept .dept-subtitle {
    color: #6a11cb;
    font-weight: 600;
}

/* Container untuk dua kotak terakhir supaya di tengah */
.last-row-container {
    grid-column: 2 / span 2;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.dept-box::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #3498db, #2980b9);
    opacity: 0;
    transition: opacity 0.3s;
}
.dept-box:hover::before {
    opacity: 1;
}

.dept-icon {
    font-size: 24px;
    margin-bottom: 10px;
    color: #3498db;
    transition: transform 0.3s;
}
.dept-box:hover .dept-icon {
    transform: scale(1.2);
}

.dept-name {
    font-weight: 600;
    font-size: 14px;
    color: #2c3e50;
    margin-bottom: 5px;
}

.dept-subtitle {
    font-size: 12px;
    color: #7f8c8d;
    margin-top: 5px;
}

.category-box { 
    border: 1px solid #e0e0e0; 
    padding: 12px; 
    border-radius: 8px; 
    margin-bottom: 10px; 
    cursor: pointer; 
    background: #f8f9fa;
    transition: all 0.2s;
}
.category-box:hover { 
    background: #e3f2fd; 
    border-color: #3498db;
    transform: translateX(5px);
}

.form-panel { 
    background: white; 
    padding: 20px; 
    border-radius: 12px; 
    border: 1px solid #e0e0e0;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.navbar-custom {
    background: linear-gradient(90deg, #2c3e50, #34495e);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    padding: 12px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
}

/* FOOTER STYLING */
.footer {
    background: linear-gradient(90deg, #2c3e50, #34495e);
    color: white;
    padding: 30px 0;
    width: 100%;
    border-top: 3px solid #3498db;
    box-shadow: 0 -5px 20px rgba(0,0,0,0.15);
    margin-top: auto;
}
.footer-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 15px;
}
.footer-logo {
    width: 90px;
    margin-bottom: 10px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    border: 2px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.1);
}
.footer-links {
    display: flex;
    gap: 25px;
    margin-bottom: 15px;
    flex-wrap: wrap;
    justify-content: center;
}
.footer-links a {
    color: #b0b7c3;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
}
.footer-links a:hover {
    color: white;
    background: rgba(255,255,255,0.15);
    text-decoration: none;
    transform: translateY(-2px);
}
.copyright {
    font-size: 14px;
    color: #b0b7c3;
    margin-top: 5px;
}
.copyright strong {
    color: white;
    font-weight: 600;
}
.footer-version {
    font-size: 13px;
    color: #95a5a6;
    margin-top: 5px;
}
.footer-stats {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    justify-content: center;
    margin-top: 10px;
    font-size: 13px;
}
.footer-stats span {
    background: rgba(255,255,255,0.15);
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Truncate text */
.truncate-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Error message styling */
.error-message {
    color: #dc3545;
    font-size: 0.875em;
    margin-top: 0.25rem;
    display: none;
}

/* Loading spinner */
.loading-spinner {
    display: none;
    width: 20px;
    height: 20px;
    border: 3px solid rgba(255,255,255,0.3);
    border-radius: 50%;
    border-top-color: #fff;
    animation: spin 1s ease-in-out infinite;
    margin-left: 10px;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Responsive adjustments */
@media (max-width: 1200px) {
    .dept-grid { 
        grid-template-columns: repeat(3, 1fr); 
    }
    .last-row-container {
        grid-column: span 2;
        margin: 0 auto;
        max-width: 400px;
    }
    .header-container {
        padding: 0 15px;
    }
}

@media (max-width: 992px) {
    .dept-grid { 
        grid-template-columns: repeat(2, 1fr); 
    }
    .dept-box {
        height: 110px;
    }
    .last-row-container {
        grid-column: 1 / span 2;
        width: 100%;
        max-width: none;
    }
    .sidebar.show + .overlay.show { display: block; }
}

@media (max-width: 768px) {
    .dept-grid { 
        grid-template-columns: repeat(2, 1fr); 
    }
    .footer-links {
        gap: 15px;
    }
    .footer {
        padding: 15px 0;
    }
    .logo-img {
        width: 40px;
        height: 40px;
    }
    .dept-box {
        height: 100px;
        padding: 15px;
    }
    .dept-icon {
        font-size: 20px;
        margin-bottom: 8px;
    }
    .dept-name {
        font-size: 13px;
    }
    .dept-subtitle {
        font-size: 11px;
    }
    .last-row-container {
        grid-column: 1 / span 2;
    }
}

@media (max-width: 576px) {
    .dept-grid { 
        grid-template-columns: 1fr; 
    }
    .footer-links {
        flex-direction: column;
        gap: 10px;
    }
    .footer-links a {
        padding: 8px;
        justify-content: center;
    }
    .logo-img {
        width: 35px;
        height: 35px;
    }
    .dept-box {
        height: 90px;
        padding: 12px;
    }
    .last-row-container {
        grid-column: 1;
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body>

<!-- Overlay for mobile -->
<div id="overlay" class="overlay"></div>

<!-- Sidebar (hidden by default) -->
<div id="sidebar" class="sidebar">
    <div class="logo-container">
        <img src="../images/logohexara.png" alt="Logo" class="logo-img">
    </div>
    
    <div class="text-center mb-4">
        <h5 class="mb-0 text-white">RMS Staff</h5>
        <small class="text-light">Dashboard Panel</small>
    </div>
    
    <!-- User Department Info in Sidebar -->
    <div class="user-info-badge mb-3">
        <i class="fas fa-building"></i>
        <span>Department: <strong><?= htmlspecialchars($user_department) ?></strong></span>
    </div>
    
    <div class="mb-4">
        <a href="staff_dashboard.php" class="btn btn-outline-light w-100 mb-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-list me-2"></i> View All Records
        </a>
        <a href="record_form.php?dept=<?= urlencode($user_department) ?>" class="btn btn-outline-light w-100 mb-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-plus me-2"></i> Add Record
        </a>
        <a href="../index.php" class="btn btn-outline-light w-100 mb-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-home me-2"></i> Home
        </a>
        <a href="../logout.php" class="btn btn-outline-danger w-100 d-flex align-items-center justify-content-center">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>
    
    <hr class="border-light">
    
    <h6 class="text-white mb-3"><i class="fas fa-tachometer-alt me-2"></i> Quick Departments</h6>
    <div class="list-group">
        <?php foreach($departments_list as $d): 
            $is_user_dept = ($d === $user_department);
        ?>
        <button class="list-group-item list-group-item-action bg-transparent text-white border-light mb-1 dept-filter-btn <?= $is_user_dept ? 'active' : '' ?>" 
                data-dept="<?= htmlspecialchars($d) ?>">
            <?php 
            $icon = match($d) {
                'Human Resource (HR)' => 'fas fa-users',
                'Finance & Account' => 'fas fa-chart-line',
                'Marketing & Sales' => 'fas fa-bullhorn',
                'Research & Development' => 'fas fa-flask',
                'Customer Support' => 'fas fa-headset',
                'IT' => 'fas fa-laptop-code',
                'Admin' => 'fas fa-cogs',
                'Operations' => 'fas fa-cogs',
                'Policy & Legal' => 'fas fa-gavel',
                default => 'fas fa-folder'
            };
            ?>
            <i class="<?= $icon ?> me-2"></i> <?= htmlspecialchars($d) ?>
            <?php if($is_user_dept): ?>
            <span class="badge bg-primary float-end">You</span>
            <?php endif; ?>
        </button>
        <?php endforeach; ?>
    </div>
    
    <div class="mt-4 text-center">
        <small class="text-light opacity-75">Records Management System v1.0</small>
    </div>
</div>

<!-- HEADER SECTION (NAVIGATION BAR) -->
<header class="header">
    <div class="header-container">
        <nav class="navbar navbar-light navbar-custom">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">
                    <img src="../images/logohexara.png" alt="RMS Logo" width="80" height="80">
                    <div>
                        <div class="fw-bold">Staff Dashboard</div>
                        <small class="opacity-75" style="font-size: 18px;">Record Management System</small>
                    </div>
                </a>
                <div class="d-flex align-items-center gap-3">
                    <!-- Dashboard Toggle Button -->
                    <button id="dashboardToggle" class="btn dashboard-toggle-btn" title="Toggle Dashboard Panel">
                        <i class="fas fa-bars me-2"></i>RMS Dashboard
                    </button>
                    
                    <!-- User Info -->
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-user-circle fs-4 text-white"></i>
                        <div class="text-white">
                            <div class="fw-bold" style="font-size: 14px;"><?= htmlspecialchars($_SESSION['username'] ?? 'Staff') ?></div>
                            <small class="opacity-75" style="font-size: 12px;">Staff - <?= htmlspecialchars($user_department) ?></small>
                        </div>
                    </div>
                    
                    <!-- Logout Button -->
                    <a href="../logout.php" class="btn btn-sm btn-outline-light d-flex align-items-center gap-2">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </nav>
    </div>
</header>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="container mt-3">

        <!-- ✅ Alert messages -->
        <?php if(!empty($_SESSION['success_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-3 fs-5"></i>
                <div class="flex-grow-1"><?= $_SESSION['success_msg'] ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
        <?php $_SESSION['success_msg']=''; endif; ?>

        <?php if(!empty($_SESSION['error_msg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                <div class="flex-grow-1"><?= $_SESSION['error_msg'] ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
        <?php $_SESSION['error_msg']=''; endif; ?>

        <!-- DEPARTMENT INFO BANNER -->
        <div class="alert alert-info mb-4">
            <div class="d-flex align-items-center">
                <i class="fas fa-info-circle fa-2x me-3"></i>
                <div>
                    <h5 class="mb-1">Department-Based Access</h5>
                    <p class="mb-0">
                        You are viewing records from <strong><?= htmlspecialchars($user_department) ?></strong> department only.
                        You can only submit records to this department. Other users' names are anonymized for privacy.
                        <strong>Note:</strong> Only administrators can edit or delete records.
                    </p>
                </div>
            </div>
        </div>

        <!-- FILTER -->
        <div class="mb-4">
        <form id="filterForm" method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <div class="input-group" style="min-width:200px;">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search title..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="input-group" style="max-width:320px;">
                <span class="input-group-text"><i class="fas fa-building"></i></span>
                <select id="departmentSelect" name="department" class="form-select" disabled>
                    <option value="<?= htmlspecialchars($user_department) ?>" selected>
                        <?= htmlspecialchars($user_department) ?> (Your Department)
                    </option>
                </select>
                <small class="form-text text-muted ms-2">Department is locked to your assigned department</small>
            </div>
            <div class="input-group" style="max-width:280px;">
                <span class="input-group-text"><i class="fas fa-folder"></i></span>
                <select id="categorySelect" name="category" class="form-select">
                    <option value="">-- All Categories --</option>
                    <?php
                    // Show categories for user's department only
                    if(isset($dept_categories[$user_department])){
                        foreach($dept_categories[$user_department] as $cat){
                            $sel = ($filter_cat==$cat)?'selected':'';
                            echo '<option value="'.htmlspecialchars($cat).'" '.$sel.'>'.htmlspecialchars($cat).'</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
            <a href="staff_dashboard_with_form.php" class="btn btn-outline-secondary"><i class="fas fa-redo me-1"></i>Reset</a>
        </form>
        </div>

        <!-- DEPARTMENT GRID - FIXED LAYOUT (4 per row, last 2 in center) -->
        <!-- HIGHLIGHT USER'S DEPARTMENT AND RESTRICT ACCESS TO OTHERS -->
        <div class="mb-4">
        <h5 class="mb-3"><i class="fas fa-building me-2"></i>Departments</h5>
        <div class="dept-grid" id="deptGrid">
        <?php 
        // First row: 4 departments
        $first_row = array_slice($departments_list, 0, 4);
        // Second row: next 4 departments
        $second_row = array_slice($departments_list, 4, 4);
        // Third row: remaining 2 departments (akan di tengah)
        $third_row = array_slice($departments_list, 8, 2);
        
        foreach($first_row as $d): 
            $icon = match($d) {
                'Human Resource (HR)' => 'users',
                'Finance & Account' => 'chart-line',
                'Marketing & Sales' => 'bullhorn',
                'Research & Development' => 'flask',
                'Customer Support' => 'headset',
                'IT' => 'laptop-code',
                'Admin' => 'cogs',
                'Operations' => 'cogs',
                'Policy & Legal' => 'gavel',
                default => 'folder'
            };
            $is_user_dept = ($d === $user_department);
        ?>
        <div class="dept-box <?= $is_user_dept ? 'user-dept' : '' ?>" 
             data-dept="<?= htmlspecialchars($d) ?>" 
             onclick="handleDepartmentClick('<?= htmlspecialchars($d) ?>')">
            <div class="dept-icon">
                <i class="fas fa-<?= $icon ?>"></i>
            </div>
            <div class="dept-name"><?= htmlspecialchars($d) ?></div>
            <?php if($d == "General" && $is_user_dept): ?>
            <div class="dept-subtitle">All / Miscellaneous</div>
            <?php elseif($is_user_dept): ?>
            <div class="dept-subtitle"><i class="fas fa-check-circle"></i> Your Department</div>
            <?php else: ?>
            <div class="dept-subtitle">Click to view details</div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        
        <?php foreach($second_row as $d): 
            $icon = match($d) {
                'Human Resource (HR)' => 'users',
                'Finance & Account' => 'chart-line',
                'Marketing & Sales' => 'bullhorn',
                'Research & Development' => 'flask',
                'Customer Support' => 'headset',
                'IT' => 'laptop-code',
                'Admin' => 'cogs',
                'Operations' => 'cogs',
                'Policy & Legal' => 'gavel',
                default => 'folder'
            };
            $is_user_dept = ($d === $user_department);
        ?>
        <div class="dept-box <?= $is_user_dept ? 'user-dept' : '' ?>" 
             data-dept="<?= htmlspecialchars($d) ?>" 
             onclick="handleDepartmentClick('<?= htmlspecialchars($d) ?>')">
            <div class="dept-icon">
                <i class="fas fa-<?= $icon ?>"></i>
            </div>
            <div class="dept-name"><?= htmlspecialchars($d) ?></div>
            <?php if($is_user_dept): ?>
            <div class="dept-subtitle"><i class="fas fa-check-circle"></i> Your Department</div>
            <?php else: ?>
            <div class="dept-subtitle">Click to view details</div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        
        <!-- Container untuk dua kotak terakhir di tengah -->
        <div class="last-row-container">
        <?php foreach($third_row as $d): 
            $icon = match($d) {
                'Human Resource (HR)' => 'users',
                'Finance & Account' => 'chart-line',
                'Marketing & Sales' => 'bullhorn',
                'Research & Development' => 'flask',
                'Customer Support' => 'headset',
                'IT' => 'laptop-code',
                'Admin' => 'cogs',
                'Operations' => 'cogs',
                'Policy & Legal' => 'gavel',
                default => 'folder'
            };
            $is_user_dept = ($d === $user_department);
        ?>
        <div class="dept-box <?= $is_user_dept ? 'user-dept' : '' ?>" 
             data-dept="<?= htmlspecialchars($d) ?>" 
             onclick="handleDepartmentClick('<?= htmlspecialchars($d) ?>')">
            <div class="dept-icon">
                <i class="fas fa-<?= $icon ?>"></i>
            </div>
            <div class="dept-name"><?= htmlspecialchars($d) ?></div>
            <?php if($is_user_dept): ?>
            <div class="dept-subtitle"><i class="fas fa-check-circle"></i> Your Department</div>
            <?php else: ?>
            <div class="dept-subtitle">Click to view details</div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        </div>
        </div>
        </div>

        <!-- CATEGORY + FORM (ONLY SHOW FOR USER'S DEPARTMENT) -->
        <div class="row g-3">
        <div class="col-md-4" id="categoryCol" style="display:none;">
            <div class="form-panel">
                <h6 class="mb-3"><i class="fas fa-folder me-2"></i>Categories for <span id="selectedDeptName"></span></h6>
                <div id="categoryList"></div>
            </div>
        </div>
        <div class="col-md-8" id="formCol" style="display:none;">
            <div class="form-panel">
                <h6 id="formTitle" class="mb-3"><i class="fas fa-plus me-2"></i>Add Record</h6>
                <form id="addRecordForm" method="POST" action="record_form.php" enctype="multipart/form-data">
                    <input type="hidden" name="department" id="formDepartment" value="<?= htmlspecialchars($user_department) ?>">
                    <input type="hidden" name="category" id="formCategory" value="">
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-heading me-1"></i> Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" id="titleInput" required>
                        <div class="error-message" id="titleError">Title is required</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-calendar me-1"></i> Date <span class="text-danger">*</span></label>
                        <input type="date" name="date" class="form-control" id="dateInput" required>
                        <div class="error-message" id="dateError">Date is required</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-paperclip me-1"></i> Upload File (pdf, jpg, png, docx, xlsx) <span class="text-danger">*</span></label>
                        <input type="file" name="attachment" class="form-control" id="fileInput" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required>
                        <div class="error-message" id="fileError">File is required (max 5MB)</div>
                        <small class="text-muted">Max file size: 5MB. Allowed: PDF, JPG, PNG, DOC, DOCX, XLS, XLSX</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-align-left me-1"></i> Description</label>
                        <textarea name="description" class="form-control" id="descriptionInput" rows="4"></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-check me-1"></i>
                            <span id="submitText">Submit to <?= htmlspecialchars($user_department) ?></span>
                            <span class="loading-spinner" id="loadingSpinner"></span>
                        </button>
                        <button type="button" id="cancelBtn" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>

        <!-- RECORD CARDS (FROM USER'S DEPARTMENT ONLY) - VIEW ONLY -->
        <div class="row g-3 mt-4" id="recordList">
        <?php if($result && $result->num_rows>0): ?>
            <?php while($row = $result->fetch_assoc()):
                $display_dept = ($row['department'] === null || trim($row['department']) === '') ? 'General' : $row['department'];
                // Check if file exists
                $file_path = "../uploads/" . $row['file_name'];
                $file_exists = file_exists($file_path);
                // Check if record belongs to current user
                $is_own_record = ($row['created_by'] == $_SESSION['user_id']);
            ?>
            <div class="col-md-4">
                <div class="card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title mb-0"><?= htmlspecialchars($row['title']) ?></h5>
                        <span class="badge bg-primary"><?= htmlspecialchars($row['category_name']?:'Unknown') ?></span>
                    </div>
                    <p class="truncate-2 text-muted mb-3"><?= htmlspecialchars($row['description']) ?></p>
                    <div class="mt-auto">
                        <p class="mb-1">
                            <i class="fas fa-user me-1"></i><strong>Submitted By:</strong> 
                            <?php if($is_own_record): ?>
                                <span class="badge bg-success">You</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Anonymous</span>
                            <?php endif; ?>
                        </p>
                        <p class="mb-1"><i class="fas fa-building me-1"></i><strong>Department:</strong> <?= htmlspecialchars($display_dept) ?></p>
                        <p class="mb-1"><i class="fas fa-calendar me-1"></i><strong>Date:</strong> <?= htmlspecialchars($row['date']) ?></p>
                        <div class="d-flex justify-content-between mt-3">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i><?= date('d M Y', strtotime($row['created_at'])) ?>
                            </small>
                            <!-- VIEW BUTTON ONLY - NO EDIT/DELETE -->
                            <a href="view_record.php?id=<?= intval($row['id']) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye me-1"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card text-center p-5">
                    <div class="display-1 mb-3"><i class="fas fa-folder-open"></i></div>
                    <h4>No records found in <?= htmlspecialchars($user_department) ?> department</h4>
                    <p class="text-muted">Try adding a new record to this department</p>
                    <a href="record_form.php?dept=<?= urlencode($user_department) ?>" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-1"></i>Add First Record
                    </a>
                </div>
            </div>
        <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
        <nav class="mt-5">
            <ul class="pagination justify-content-center">
            <?php
            $baseQuery=['search'=>$search,'department'=>$user_department,'category'=>$filter_cat];
            $prevPage = max(1,$page-1);
            $nextPage = min($total_pages,$page+1);
            ?>
            <li class="page-item <?= $page<=1?'disabled':'' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($baseQuery,['page'=>$prevPage])) ?>">
                    <i class="fas fa-chevron-left me-1"></i>Prev
                </a>
            </li>
            <?php for($p=1;$p<=$total_pages;$p++): ?>
            <li class="page-item <?= $p==$page?'active':'' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($baseQuery,['page'=>$p])) ?>"><?= $p ?></a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?= $page>=$total_pages?'disabled':'' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($baseQuery,['page'=>$nextPage])) ?>">
                    Next<i class="fas fa-chevron-right ms-1"></i>
                </a>
            </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- FOOTER SECTION -->
<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <img src="../images/logohexara.png" alt="RMS Logo" class="footer-logo">
            
            <div class="footer-links">
                <a href="../index.php"><i class="fas fa-home me-1"></i>Home</a>
                <a href="staff_dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>All Records</a>
                <a href="staff_dashboard_with_form.php"><i class="fas fa-plus me-1"></i>Add Record</a>
                <a href="../login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a>
                <a href="../register.php"><i class="fas fa-user-plus me-1"></i>Register</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
            
            <div class="footer-stats">
                <span><i class="fas fa-folder"></i> Records: <?= $total_rows ?></span>
                <span><i class="fas fa-building"></i> Department: <?= htmlspecialchars($user_department) ?></span>
                <span><i class="fas fa-file"></i> Pages: <?= $total_pages ?></span>
            </div>
            
            <div class="copyright">
                &copy; <strong><?= date('Y') ?> Records Management System</strong>. All Rights Reserved.
            </div>
            
            <div class="footer-version">
                <i class="fas fa-code me-1"></i>Staff Panel v1.0 | Designed for efficient record management
            </div>
            
            <div class="footer-version" style="font-size: 12px; color: #b0b7c3;">
                <i class="fas fa-user me-1"></i>Logged in as: <?= htmlspecialchars($_SESSION['username'] ?? 'Staff') ?> | 
                <i class="fas fa-user-tag me-1"></i>Role: <?= htmlspecialchars($_SESSION['role'] ?? 'Unknown') ?> | 
                <i class="fas fa-building me-1"></i>Department: <?= htmlspecialchars($user_department) ?>
                <i class="fas fa-clock me-1 ms-2"></i> <span id="currentDateTime"></span>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');
const dashboardToggle = document.getElementById('dashboardToggle');
const mainContent = document.getElementById('mainContent');
const userDepartment = "<?= $user_department ?>";

// Toggle sidebar function
function toggleSidebar() {
    const isOpen = sidebar.classList.contains('show');
    if (isOpen) {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        mainContent.classList.remove('sidebar-open');
    } else {
        sidebar.classList.add('show');
        overlay.classList.add('show');
        mainContent.classList.add('sidebar-open');
    }
}

// Close sidebar function
function closeSidebar() {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
    mainContent.classList.remove('sidebar-open');
}

// Handle department click
function handleDepartmentClick(dept) {
    if (dept === userDepartment) {
        // Redirect to record form for user's department
        window.location.href = 'record_form.php?dept=' + encodeURIComponent(dept);
    } else {
        // Show info about the department
        alert('Department: ' + dept + '\n\nYou are assigned to: ' + userDepartment + 
              '\nYou can only submit records to your assigned department.');
    }
}

// Event Listeners
dashboardToggle.addEventListener('click', toggleSidebar);
overlay.addEventListener('click', closeSidebar);

// Close sidebar when clicking on sidebar links
document.querySelectorAll('.sidebar a, .dept-filter-btn').forEach(link => {
    link.addEventListener('click', () => {
        if (window.innerWidth <= 768) {
            closeSidebar();
        }
    });
});

// Quick filter buttons in sidebar
document.querySelectorAll('.dept-filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const dept = this.dataset.dept;
        if (dept === userDepartment) {
            // Submit filter form with selected department
            document.getElementById('departmentSelect').value = dept;
            document.getElementById('filterForm').submit();
        } else {
            alert('You can only filter records from your assigned department: ' + userDepartment);
        }
    });
});

// Update current date and time in footer
function updateDateTime() {
    const now = new Date();
    const options = { 
        weekday: 'short', 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit', 
        minute: '2-digit',
        second: '2-digit'
    };
    const formatted = now.toLocaleDateString('en-US', options);
    const dateTimeElement = document.getElementById('currentDateTime');
    if (dateTimeElement) {
        dateTimeElement.textContent = formatted;
    }
}

// Set today's date as default
document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.querySelector('input[name="date"]');
    if (dateInput && !dateInput.value) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.value = today;
    }
    
    // Update copyright year in footer
    const copyrightElement = document.querySelector('.copyright');
    if (copyrightElement) {
        const currentYear = new Date().getFullYear();
        const copyrightText = copyrightElement.innerHTML;
        if (copyrightText.includes('2025')) {
            copyrightElement.innerHTML = copyrightText.replace('2025', currentYear);
        }
    }
    
    // Start datetime update
    updateDateTime();
    setInterval(updateDateTime, 1000);
    
    // Add scroll effect to header
    window.addEventListener('scroll', function() {
        const header = document.querySelector('.header');
        if (window.scrollY > 50) {
            header.style.boxShadow = '0 4px 20px rgba(0,0,0,0.2)';
        } else {
            header.style.boxShadow = '0 4px 20px rgba(0,0,0,0.15)';
        }
    });
    
    // Add hover effects to cards
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});

// Close sidebar on escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeSidebar();
    }
});

// Responsive behavior
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
        // On larger screens, keep overlay hidden
        overlay.classList.remove('show');
    }
});

// Auto-dismiss alerts after 5 seconds
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(alert => {
        alert.style.display = 'none';
    });
}, 5000);
</script>
</body>
</html>