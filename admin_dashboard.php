<?php
session_start();
include "../config.php";

// Pastikan hanya admin boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Handle approve/reject
if(isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id']);
    
    if($action === 'approve') {
        $stmt = $conn->prepare("UPDATE records SET status='Approved' WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success_msg'] = "Record approved!";
    } elseif($action === 'reject') {
        $stmt = $conn->prepare("UPDATE records SET status='Rejected' WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success_msg'] = "Record rejected!";
    }
    header("Location: admin_dashboard.php");
    exit;
}

// Count pending records for notification
$notif_stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM records WHERE status='Pending'");
$notif_stmt->execute();
$notif_result = $notif_stmt->get_result();
$notification_count = $notif_result->fetch_assoc()['cnt'] ?? 0;
$notif_stmt->close();

// Search & filter
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$filterStatus = isset($_GET['status']) ? trim($_GET['status']) : "";
$filterDepartment = isset($_GET['department']) ? trim($_GET['department']) : "";

// Standardize filter values
if($filterStatus === 'All Status' || $filterStatus === '') {
    $filterStatus = 'All';
}
if($filterDepartment === 'All Departments' || $filterDepartment === '') {
    $filterDepartment = 'All';
}

// Get all departments with counts
$dept_stats_sql = "
    SELECT 
        CASE 
            WHEN department IS NULL OR department = '' THEN 'General'
            ELSE department 
        END as dept_name,
        COUNT(*) as total_docs,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_docs,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_docs,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_docs
    FROM records 
    GROUP BY dept_name
    ORDER BY dept_name
";

$dept_stats_result = $conn->query($dept_stats_sql);
$department_stats = [];
$total_all_docs = 0;
$total_pending_all = 0;
$total_approved_all = 0;
$total_rejected_all = 0;

while($dept_stat = $dept_stats_result->fetch_assoc()) {
    $department_stats[$dept_stat['dept_name']] = $dept_stat;
    $total_all_docs += $dept_stat['total_docs'];
    $total_pending_all += $dept_stat['pending_docs'];
    $total_approved_all += $dept_stat['approved_docs'];
    $total_rejected_all += $dept_stat['rejected_docs'];
}

// Get departments list for dropdown
$dept_query = $conn->query("
    SELECT DISTINCT 
        CASE 
            WHEN department IS NULL OR department = '' THEN 'General'
            ELSE department 
        END as dept_name
    FROM records 
    ORDER BY dept_name
");

$departments_from_db = [];
while($dept_row = $dept_query->fetch_assoc()) {
    $departments_from_db[] = $dept_row['dept_name'];
}

// Default departments list
$default_departments = [
    "General",
    "Human Resource (HR)",
    "Finance & Account", 
    "Marketing & Sales",
    "Research & Development",
    "Customer Service",
    "IT",
    "Admin",
    "Operations",
    "Policy & Legal"
];

// Combine and remove duplicates
$departments_list = array_unique(array_merge($departments_from_db, $default_departments));
sort($departments_list);

// Ensure "General" is first
if(($key = array_search("General", $departments_list)) !== false) {
    unset($departments_list[$key]);
}
array_unshift($departments_list, "General");

// Pagination
$per_page = 12;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Build query
$where = " WHERE 1=1 ";
$params = [];
$types = "";

if($search !== '') {
    $where .= " AND r.title LIKE ? ";
    $params[] = "%$search%";
    $types .= "s";
}

// Filter status
if($filterStatus !== '' && $filterStatus !== 'All') {
    $where .= " AND r.status=? ";
    $params[] = $filterStatus;
    $types .= "s";
}

// Filter department
if($filterDepartment !== '' && $filterDepartment !== 'All') {
    if($filterDepartment === 'General') {
        $where .= " AND (r.department IS NULL OR r.department='' OR r.department='General') ";
    } else {
        $where .= " AND r.department=? ";
        $params[] = $filterDepartment;
        $types .= "s";
    }
}

// Count total
$count_sql = "SELECT COUNT(*) AS cnt FROM records r $where";
$countStmt = $conn->prepare($count_sql);
if($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total_rows = ($row = $countStmt->get_result()->fetch_assoc()) ? intval($row['cnt']) : 0;
$total_pages = max(1, ceil($total_rows / $per_page));
$countStmt->close();

// FIX: Specify table for department column in ORDER BY
$sql = "SELECT r.*, COALESCE(c.category_name, '') as category_name, u.username as staff_name
        FROM records r 
        LEFT JOIN categories c ON r.category_id = c.id 
        LEFT JOIN users u ON r.created_by = u.id
        $where 
        ORDER BY 
            CASE 
                WHEN r.department IS NULL OR r.department = '' THEN 'General'
                ELSE r.department 
            END,
            CASE WHEN r.status='Pending' THEN 1 ELSE 2 END,
            r.created_at DESC 
        LIMIT ? OFFSET ?";

$params_with_limit = $params;
$types_with_limit = $types . "ii";
$params_with_limit[] = $per_page;
$params_with_limit[] = $offset;

$stmt = $conn->prepare($sql);
if($stmt) {
    if($types_with_limit !== '') {
        $stmt->bind_param($types_with_limit, ...$params_with_limit);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = false;
    $error = $conn->error;
}

// Group records by department for display
$grouped_records = [];
if($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $dept = ($row['department'] === null || trim($row['department']) === '') ? 'General' : $row['department'];
        if(!isset($grouped_records[$dept])) {
            $grouped_records[$dept] = [];
        }
        $grouped_records[$dept][] = $row;
    }
}

// Status badge function
function statusBadge($status) {
    switch($status){
        case 'Approved': return '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Approved</span>';
        case 'Rejected': return '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i> Rejected</span>';
        case 'Pending': return '<span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i> Pending</span>';
        default: return '<span class="badge bg-secondary">'.$status.'</span>';
    }
}

// Function to get file icon
function getFileIcon($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    switch($ext) {
        case 'pdf': return 'bi-file-earmark-pdf text-danger';
        case 'doc':
        case 'docx': return 'bi-file-earmark-word text-primary';
        case 'xls':
        case 'xlsx': return 'bi-file-earmark-excel text-success';
        case 'jpg':
        case 'jpeg':
        case 'png':
        case 'gif': return 'bi-file-earmark-image text-info';
        default: return 'bi-file-earmark text-secondary';
    }
}

// Function untuk get department icon
function getDeptIcon($dept_name) {
    switch($dept_name) {
        case 'Human Resource (HR)': return 'bi-people-fill';
        case 'Finance & Account': return 'bi-calculator-fill';
        case 'Marketing & Sales': return 'bi-megaphone-fill';
        case 'Research & Development': return 'bi-flask-fill';
        case 'Customer Service': return 'bi-headset';
        case 'IT': return 'bi-laptop-fill';
        case 'Admin': return 'bi-gear-fill';
        case 'Operations': return 'bi-truck';
        case 'Policy & Legal': return 'bi-journal-bookmark-fill';
        case 'General': return 'bi-folder-fill';
        default: return 'bi-building';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #d7efff, #eef7ff);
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
        
        /* Header/Navigation Bar */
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
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        /* Cards */
        .card { 
            border-radius: 15px; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.08); 
            border: none;
            margin-bottom: 20px;
            background: rgba(255,255,255,0.95);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid rgba(255,255,255,0.5);
        }
        .card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }
        .card-header { 
            border-radius: 15px 15px 0 0 !important; 
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
            color: #2c3e50;
            padding: 15px 20px;
        }
        
        /* Stat Cards */
        .stat-card {
            border-left: 5px solid;
            background: white;
        }
        .stat-card-primary { border-left-color: #3498db; }
        .stat-card-warning { border-left-color: #f39c12; }
        .stat-card-success { border-left-color: #2ecc71; }
        .stat-card-danger { border-left-color: #e74c3c; }
        
        /* Department Cards */
        .dept-card { 
            transition: all 0.3s ease; 
            cursor: pointer;
            border: 2px solid transparent;
            text-decoration: none !important;
            color: inherit !important;
        }
        .dept-card:hover { 
            transform: translateY(-5px); 
            border-color: #3498db;
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.15);
            text-decoration: none;
        }
        .dept-card.selected .card {
            border-color: #2ecc71;
            background: linear-gradient(135deg, #e8f8ef 0%, #ffffff 100%);
        }
        .dept-card .card {
            height: 100%;
            min-height: 120px;
        }
        
        /* Department Grid */
        .dept-grid-container {
            width: 100%;
            overflow: hidden;
        }
        .dept-grid-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 15px;
        }
        .dept-grid-row.last-row {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 0;
        }
        .dept-grid-row.last-row .dept-card {
            width: calc(50% - 7.5px);
            max-width: 300px;
        }
        
        /* Document Cards */
        .document-card { 
            border-left: 5px solid;
            transition: all 0.3s ease;
        }
        .document-card.pending { 
            border-left-color: #f39c12;
            background: linear-gradient(135deg, #fff9e6 0%, #ffffff 100%);
        }
        .document-card.approved { 
            border-left-color: #2ecc71;
            background: linear-gradient(135deg, #e8f8ef 0%, #ffffff 100%);
        }
        .document-card.rejected { 
            border-left-color: #e74c3c;
            background: linear-gradient(135deg, #fdeaea 0%, #ffffff 100%);
        }
        
        /* Form Elements */
        .form-control, .form-select {
            border: 2px solid #e0e6ed;
            border-radius: 10px;
            padding: 10px 15px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: #f8fafc;
        }
        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            background-color: #fff;
        }
        
        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9, #1c5a7d);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        .btn-success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            border: none;
            border-radius: 8px;
        }
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border: none;
            border-radius: 8px;
        }
        .btn-outline-primary {
            border: 2px solid #3498db;
            color: #3498db;
            border-radius: 8px;
        }
        .btn-outline-success {
            border: 2px solid #2ecc71;
            color: #2ecc71;
            border-radius: 8px;
        }
        
        /* Badges */
        .badge {
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        /* Alerts */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
        }
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
        }
        .alert-info {
            background: linear-gradient(135deg, #d1ecf1, #bee5eb);
            color: #0c5460;
            border: 1px solid rgba(52, 152, 219, 0.2);
        }
        
        /* Department Sections */
        .department-section { 
            background: white; 
            border-radius: 15px; 
            padding: 25px; 
            margin-bottom: 30px; 
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
        }
        .department-header { 
            padding-bottom: 20px; 
            margin-bottom: 25px; 
            border-bottom: 2px solid #f1f1f1; 
        }
        
        /* Department Icon */
        .dept-icon {
            font-size: 28px;
            color: #3498db;
            margin-bottom: 10px;
        }
        
        /* Pagination */
        .page-link {
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            margin: 0 5px;
            color: #3498db;
            font-weight: 500;
        }
        .page-item.active .page-link {
            background: linear-gradient(135deg, #3498db, #2980b9);
            border-color: #3498db;
        }
        
        /* Footer */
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
        
        /* Icons */
        .file-icon { 
            font-size: 1.8rem; 
        }
        .truncate-2 { 
            display: -webkit-box; 
            -webkit-line-clamp: 2; 
            -webkit-box-orient: vertical; 
            overflow: hidden; 
        }
        
        /* Utility Classes */
        .text-gradient {
            background: linear-gradient(90deg, #3498db, #2ecc71);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Responsive untuk Department Grid */
        @media (max-width: 1200px) {
            .dept-grid-row {
                grid-template-columns: repeat(3, 1fr);
            }
            .dept-grid-row.last-row {
                justify-content: flex-start;
            }
            .dept-grid-row.last-row .dept-card {
                width: calc(33.333% - 10px);
                max-width: none;
            }
        }
        
        @media (max-width: 992px) {
            .dept-grid-row {
                grid-template-columns: repeat(2, 1fr);
            }
            .dept-grid-row.last-row .dept-card {
                width: calc(50% - 7.5px);
            }
            .header-container {
                padding: 0 15px;
            }
        }
        
        @media (max-width: 768px) {
            .dept-grid-row {
                grid-template-columns: 1fr;
            }
            .dept-grid-row.last-row {
                flex-direction: column;
                align-items: center;
            }
            .dept-grid-row.last-row .dept-card {
                width: 100%;
                max-width: 350px;
            }
            .footer-links {
                gap: 15px;
            }
            .footer-links a {
                padding: 6px 12px;
                font-size: 13px;
            }
            .footer-stats {
                flex-direction: column;
                gap: 8px;
                align-items: center;
            }
            .department-section {
                padding: 15px;
            }
        }
        
        @media (max-width: 576px) {
            .footer-links {
                flex-direction: column;
                gap: 10px;
            }
            .footer-links a {
                padding: 8px;
                justify-content: center;
            }
            .header-container {
                padding: 0 10px;
            }
            .navbar-brand {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <!-- HEADER SECTION (NAVIGATION BAR) -->
    <header class="header">
        <div class="header-container">
            <nav class="navbar navbar-light navbar-custom">
                <div class="container-fluid">
                    <a class="navbar-brand" href="#">
                        <!-- Logo - pastikan path betul -->
                        <img src="../images/logohexara.png" alt="RMS Logo" width="80" height="80">
                        <div>
                            <div class="fw-bold">Admin Dashboard</div>
                            <small class="opacity-75" style="font-size: 18px;">Record Management System</small>
                        </div>
                    </a>
                    <div class="d-flex align-items-center gap-3">
                        <!-- Notification Bell -->
                        <div class="position-relative">
                            <a href="?status=Pending" class="text-white text-decoration-none d-flex align-items-center">
                                <i class="bi bi-bell-fill fs-5"></i>
                                <?php if($notification_count > 0): ?>
                                    <span class="notification-badge"><?= $notification_count ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                        
                        <!-- User Info -->
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-person-circle fs-4 text-white"></i>
                            <div class="text-white">
                                <div class="fw-bold" style="font-size: 15px;"><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></div>
                                <small class="opacity-75" style="font-size: 15px;">Administrator</small>
                            </div>
                        </div>
                        
                        <!-- Logout Button -->
                        <a href="../logout.php" class="btn btn-sm btn-outline-light d-flex align-items-center gap-2">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- Alert Messages -->
        <?php if(isset($_SESSION['success_msg']) && !empty($_SESSION['success_msg'])): ?>
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill me-3 fs-5"></i>
                        <div class="flex-grow-1"><?= $_SESSION['success_msg'] ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['success_msg']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error_msg']) && !empty($_SESSION['error_msg'])): ?>
            <div class="container mt-3">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill me-3 fs-5"></i>
                        <div class="flex-grow-1"><?= $_SESSION['error_msg'] ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['error_msg']); ?>
        <?php endif; ?>

        <div class="container mt-3">
            <!-- Statistics Dashboard -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-primary">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs fw-bold text-primary mb-1">Total Documents</div>
                                    <div class="h3 mb-0 fw-bold"><?= $total_all_docs ?></div>
                                    <div class="text-xs text-muted">All Departments</div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-folder-fill text-primary fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-warning">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs fw-bold text-warning mb-1">Pending Review</div>
                                    <div class="h3 mb-0 fw-bold"><?= $total_pending_all ?></div>
                                    <div class="text-xs text-muted">Awaiting Approval</div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-clock-fill text-warning fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-success">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs fw-bold text-success mb-1">Approved</div>
                                    <div class="h3 mb-0 fw-bold"><?= $total_approved_all ?></div>
                                    <div class="text-xs text-muted">Verified Documents</div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-check-circle-fill text-success fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-danger">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs fw-bold text-danger mb-1">Rejected</div>
                                    <div class="h3 mb-0 fw-bold"><?= $total_rejected_all ?></div>
                                    <div class="text-xs text-muted">Not Approved</div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-x-circle-fill text-danger fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Departments Quick Stats -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-building me-2 text-primary"></i> Departments Overview</h5>
                    <small class="text-muted">Click on a department to filter documents</small>
                </div>
                <div class="card-body">
                    <!-- Bahagian Department Grid yang telah diperbaiki -->
                    <div class="dept-grid-container">
                        <?php
                        // Bahagikan departments kepada kumpulan
                        $dept_keys = array_keys($department_stats);
                        $total_depts = count($dept_keys);
                        
                        // Baris pertama: 4 departments pertama
                        $row1_depts = array_slice($dept_keys, 0, 4);
                        
                        // Baris kedua: 4 departments seterusnya
                        $row2_depts = array_slice($dept_keys, 4, 4);
                        
                        // Baris ketiga: baki departments (kalau ada)
                        $row3_depts = array_slice($dept_keys, 8);
                        ?>
                        
                        <!-- Baris 1: 4 Departments -->
                        <?php if(!empty($row1_depts)): ?>
                        <div class="dept-grid-row">
                            <?php foreach($row1_depts as $dept_name): 
                                $stats = $department_stats[$dept_name];
                            ?>
                            <a href="?department=<?= urlencode($dept_name) ?>" 
                               class="text-decoration-none dept-card <?= ($filterDepartment === $dept_name) ? 'selected' : '' ?>">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center p-3">
                                        <div class="mb-2">
                                            <i class="bi <?= getDeptIcon($dept_name) ?> fs-2 text-primary"></i>
                                        </div>
                                        <h6 class="card-title mb-1 fw-bold"><?= htmlspecialchars($dept_name) ?></h6>
                                        <h4 class="text-primary mb-0 fw-bold"><?= $stats['total_docs'] ?></h4>
                                        <div class="small text-muted mt-2">
                                            <span class="badge bg-warning text-dark me-1"><?= $stats['pending_docs'] ?> P</span>
                                            <span class="badge bg-success me-1"><?= $stats['approved_docs'] ?> A</span>
                                            <span class="badge bg-danger"><?= $stats['rejected_docs'] ?> R</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Baris 2: 4 Departments -->
                        <?php if(!empty($row2_depts)): ?>
                        <div class="dept-grid-row">
                            <?php foreach($row2_depts as $dept_name): 
                                $stats = $department_stats[$dept_name];
                            ?>
                            <a href="?department=<?= urlencode($dept_name) ?>" 
                               class="text-decoration-none dept-card <?= ($filterDepartment === $dept_name) ? 'selected' : '' ?>">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center p-3">
                                        <div class="mb-2">
                                            <i class="bi <?= getDeptIcon($dept_name) ?> fs-2 text-primary"></i>
                                        </div>
                                        <h6 class="card-title mb-1 fw-bold"><?= htmlspecialchars($dept_name) ?></h6>
                                        <h4 class="text-primary mb-0 fw-bold"><?= $stats['total_docs'] ?></h4>
                                        <div class="small text-muted mt-2">
                                            <span class="badge bg-warning text-dark me-1"><?= $stats['pending_docs'] ?> P</span>
                                            <span class="badge bg-success me-1"><?= $stats['approved_docs'] ?> A</span>
                                            <span class="badge bg-danger"><?= $stats['rejected_docs'] ?> R</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Baris 3: Baki Departments (2 tengah) -->
                        <?php if(!empty($row3_depts)): ?>
                        <div class="dept-grid-row last-row">
                            <?php foreach($row3_depts as $dept_name): 
                                $stats = $department_stats[$dept_name];
                            ?>
                            <a href="?department=<?= urlencode($dept_name) ?>" 
                               class="text-decoration-none dept-card <?= ($filterDepartment === $dept_name) ? 'selected' : '' ?>">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center p-3">
                                        <div class="mb-2">
                                            <i class="bi <?= getDeptIcon($dept_name) ?> fs-2 text-primary"></i>
                                        </div>
                                        <h6 class="card-title mb-1 fw-bold"><?= htmlspecialchars($dept_name) ?></h6>
                                        <h4 class="text-primary mb-0 fw-bold"><?= $stats['total_docs'] ?></h4>
                                        <div class="small text-muted mt-2">
                                            <span class="badge bg-warning text-dark me-1"><?= $stats['pending_docs'] ?> P</span>
                                            <span class="badge bg-success me-1"><?= $stats['approved_docs'] ?> A</span>
                                            <span class="badge bg-danger"><?= $stats['rejected_docs'] ?> R</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-funnel me-2 text-primary"></i> Filter Documents</h5>
                    <small class="text-muted">Search and filter records by various criteria</small>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Search Title</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control border-start-0" placeholder="Search document title..." 
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Status</label>
                            <select name="status" class="form-select">
                                <option value="All" <?= $filterStatus==='All'?'selected':'' ?>>All Status</option>
                                <option value="Pending" <?= $filterStatus==='Pending'?'selected':'' ?>>Pending</option>
                                <option value="Approved" <?= $filterStatus==='Approved'?'selected':'' ?>>Approved</option>
                                <option value="Rejected" <?= $filterStatus==='Rejected'?'selected':'' ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Department</label>
                            <select name="department" class="form-select">
                                <option value="All" <?= $filterDepartment==='All'?'selected':'' ?>>All Departments</option>
                                <?php foreach($departments_list as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept) ?>" 
                                            <?= $filterDepartment===$dept?'selected':'' ?>>
                                        <?= htmlspecialchars($dept) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="d-flex gap-2 w-100">
                                <button type="submit" class="btn btn-primary flex-grow-1 d-flex align-items-center justify-content-center gap-2">
                                    <i class="bi bi-filter"></i> Filter
                                </button>
                                <a href="admin_dashboard.php" class="btn btn-outline-secondary d-flex align-items-center justify-content-center">
                                    <i class="bi bi-x-circle"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Results Summary -->
            <div class="alert alert-info mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Found:</strong> <?= $total_rows ?> document(s)
                        <?php if($filterDepartment !== 'All'): ?>
                            in <span class="badge bg-primary"><?= htmlspecialchars($filterDepartment) ?></span> department
                        <?php endif; ?>
                        <?php if($filterStatus !== 'All'): ?>
                            with status <span class="badge bg-<?= $filterStatus === 'Pending' ? 'warning text-dark' : ($filterStatus === 'Approved' ? 'success' : 'danger') ?>">
                                <?= $filterStatus ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="small">
                        Page <?= $page ?> of <?= $total_pages ?>
                    </div>
                </div>
            </div>

            <!-- Documents by Department -->
            <?php if(!empty($grouped_records)): ?>
                <?php foreach($grouped_records as $dept_name => $records): ?>
                <div class="department-section">
                    <div class="department-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3">
                            <div class="mb-2 mb-md-0">
                                <h5 class="mb-1 fw-bold">
                                    <i class="bi bi-building me-2 text-primary"></i>
                                    <?= htmlspecialchars($dept_name) ?> Department
                                    <span class="badge bg-primary ms-2"><?= count($records) ?> documents</span>
                                </h5>
                                <small class="text-muted">Manage department records and approvals</small>
                            </div>
                            <div class="small text-muted">
                                <?php
                                $dept_pending = array_filter($records, fn($r) => $r['status'] === 'Pending');
                                $dept_approved = array_filter($records, fn($r) => $r['status'] === 'Approved');
                                $dept_rejected = array_filter($records, fn($r) => $r['status'] === 'Rejected');
                                ?>
                                <span class="badge bg-warning text-dark me-1"><?= count($dept_pending) ?> pending</span>
                                <span class="badge bg-success me-1"><?= count($dept_approved) ?> approved</span>
                                <span class="badge bg-danger"><?= count($dept_rejected) ?> rejected</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-4">
                        <?php foreach($records as $row): 
                            $file_path = "../uploads/" . $row['file_name'];
                            $file_exists = file_exists($file_path);
                        ?>
                        <div class="col-xl-4 col-lg-6 col-md-6">
                            <div class="card document-card <?= $row['status'] ?> h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h6 class="card-title mb-0 fw-bold text-truncate" style="max-width: 70%;"><?= htmlspecialchars($row['title']) ?></h6>
                                        <?= statusBadge($row['status']) ?>
                                    </div>
                                    
                                    <p class="truncate-2 text-muted small mb-3">
                                        <?= htmlspecialchars($row['description'] ?: 'No description provided') ?>
                                    </p>
                                    
                                    <div class="small text-muted mb-3">
                                        <div class="mb-2 d-flex align-items-center">
                                            <i class="bi bi-tag me-2"></i>
                                            <div><strong>Category:</strong> <?= htmlspecialchars($row['category_name'] ?: 'Uncategorized') ?></div>
                                        </div>
                                        <div class="mb-2 d-flex align-items-center">
                                            <i class="bi bi-calendar me-2"></i>
                                            <div><strong>Date:</strong> <?= htmlspecialchars($row['date']) ?></div>
                                        </div>
                                        <div class="mb-2 d-flex align-items-center">
                                            <i class="bi bi-person me-2"></i>
                                            <div><strong>Submitted by:</strong> <?= htmlspecialchars($row['staff_name'] ?? 'Unknown') ?></div>
                                        </div>
                                        <?php if(!empty($row['owner_name'])): ?>
                                        <div class="mb-2 d-flex align-items-center">
                                            <i class="bi bi-person-badge me-2"></i>
                                            <div><strong>Owner:</strong> <?= htmlspecialchars($row['owner_name']) ?></div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- File Info -->
                                    <?php if(!empty($row['file_name'])): ?>
                                    <div class="mb-3 p-3 bg-light rounded">
                                        <div class="d-flex align-items-center">
                                            <i class="bi <?= getFileIcon($row['file_name']) ?> me-3 file-icon"></i>
                                            <div class="flex-grow-1">
                                                <div class="fw-bold text-truncate"><?= htmlspecialchars($row['file_name']) ?></div>
                                                <?php if($file_exists): ?>
                                                    <small class="text-success d-flex align-items-center mt-1">
                                                        <i class="bi bi-check-circle me-1"></i>File available for download
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-danger d-flex align-items-center mt-1">
                                                        <i class="bi bi-exclamation-triangle me-1"></i>File not found
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Action Buttons -->
                                    <div class="btn-group w-100" role="group">
                                        <?php if($row['status'] === 'Pending'): ?>
                                            <a href="?action=approve&id=<?= $row['id'] ?>" 
                                               class="btn btn-success btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </a>
                                            <a href="?action=reject&id=<?= $row['id'] ?>" 
                                               class="btn btn-danger btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                                <i class="bi bi-x-lg"></i> Reject
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if(!empty($row['file_name']) && $file_exists): ?>
                                            <a href="../uploads/<?= htmlspecialchars($row['file_name']) ?>" 
                                               target="_blank" 
                                               class="btn btn-outline-primary btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                            <a href="../uploads/<?= htmlspecialchars($row['file_name']) ?>" 
                                               download 
                                               class="btn btn-outline-success btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                                <i class="bi bi-download"></i> Download
                                            </a>
                                        <?php elseif(!empty($row['file_name'])): ?>
                                            <button class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1" disabled>
                                                <i class="bi bi-exclamation-triangle"></i> File Missing
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-top-0 pt-0">
                                    <small class="text-muted d-flex align-items-center">
                                        <i class="bi bi-clock me-2"></i>
                                        Submitted: <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php elseif($total_rows > 0): ?>
                <!-- If not grouped but has records -->
                <div class="row g-4">
                    <?php 
                    // Reset result pointer
                    $result->data_seek(0);
                    while($row = $result->fetch_assoc()): 
                        $file_path = "../uploads/" . $row['file_name'];
                        $file_exists = file_exists($file_path);
                        $dept = ($row['department'] === null || trim($row['department']) === '') ? 'General' : $row['department'];
                    ?>
                    <div class="col-xl-4 col-lg-6 col-md-6">
                        <div class="card document-card <?= $row['status'] ?> h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h6 class="card-title mb-0 fw-bold"><?= htmlspecialchars($row['title']) ?></h6>
                                    <?= statusBadge($row['status']) ?>
                                </div>
                                
                                <div class="mb-2">
                                    <span class="badge bg-primary d-flex align-items-center gap-1" style="width: fit-content;">
                                        <i class="bi bi-building"></i>
                                        <?= htmlspecialchars($dept) ?>
                                    </span>
                                </div>
                                
                                <p class="truncate-2 text-muted small mb-3">
                                    <?= htmlspecialchars($row['description'] ?: 'No description provided') ?>
                                </p>
                                
                                <div class="small text-muted mb-3">
                                    <div class="mb-2 d-flex align-items-center">
                                        <i class="bi bi-tag me-2"></i>
                                        <div><strong>Category:</strong> <?= htmlspecialchars($row['category_name'] ?: 'Uncategorized') ?></div>
                                    </div>
                                    <div class="mb-2 d-flex align-items-center">
                                        <i class="bi bi-calendar me-2"></i>
                                        <div><strong>Date:</strong> <?= htmlspecialchars($row['date']) ?></div>
                                    </div>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="btn-group w-100" role="group">
                                    <?php if($row['status'] === 'Pending'): ?>
                                        <a href="?action=approve&id=<?= $row['id'] ?>" 
                                           class="btn btn-success btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                            <i class="bi bi-check-lg"></i> Approve
                                        </a>
                                        <a href="?action=reject&id=<?= $row['id'] ?>" 
                                           class="btn btn-danger btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                            <i class="bi bi-x-lg"></i> Reject
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($row['file_name']) && $file_exists): ?>
                                        <a href="../uploads/<?= htmlspecialchars($row['file_name']) ?>" 
                                           target="_blank" 
                                           class="btn btn-outline-primary btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        <a href="../uploads/<?= htmlspecialchars($row['file_name']) ?>" 
                                           download 
                                           class="btn btn-outline-success btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1">
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    <?php elseif(!empty($row['file_name'])): ?>
                                        <button class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-center gap-1 flex-grow-1" disabled>
                                            <i class="bi bi-exclamation-triangle"></i> File Missing
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-inbox display-1 text-muted mb-3"></i>
                        <h4 class="fw-bold mb-3">No documents found</h4>
                        <p class="text-muted mb-4">
                            <?php if($filterDepartment !== 'All' || $filterStatus !== 'All' || $search !== ''): ?>
                                No documents match your filter criteria. Try changing your filters.
                            <?php else: ?>
                                No documents have been submitted yet.
                            <?php endif; ?>
                        </p>
                        <a href="admin_dashboard.php" class="btn btn-primary d-inline-flex align-items-center gap-2">
                            <i class="bi bi-arrow-clockwise"></i> Clear Filters
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link d-flex align-items-center gap-1" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                            <i class="bi bi-chevron-left"></i> Previous
                        </a>
                    </li>
                    
                    <?php 
                    // Show limited page numbers
                    $startPage = max(1, $page - 2);
                    $endPage = min($total_pages, $page + 2);
                    
                    if($startPage > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?'.http_build_query(array_merge($_GET, ['page' => 1])).'">1</a></li>';
                        if($startPage > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                    
                    for($p = $startPage; $p <= $endPage; $p++): ?>
                        <li class="page-item <?= $p == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>">
                                <?= $p ?>
                            </a>
                        </li>
                    <?php endfor; 
                    
                    if($endPage < $total_pages) {
                        if($endPage < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        echo '<li class="page-item"><a class="page-link" href="?'.http_build_query(array_merge($_GET, ['page' => $total_pages])).'">'.$total_pages.'</a></li>';
                    }
                    ?>
                    
                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                        <a class="page-link d-flex align-items-center gap-1" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                            Next <i class="bi bi-chevron-right"></i>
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
                <!-- Logo Footer - pastikan path betul -->
                <img src="../images/logohexara.png" alt="RMS Logo" class="footer-logo">
                
                <div class="footer-links">
                    <a href="../index.php"><i class="bi bi-house"></i> Home</a>
                    <a href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> Admin Dashboard</a>
                    <a href="?status=Pending"><i class="bi bi-bell"></i> Pending (<?= $notification_count ?>)</a>
                    <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </div>
                
                <div class="footer-stats">
                    <span><i class="bi bi-folder"></i> Total: <?= $total_all_docs ?></span>
                    <span><i class="bi bi-clock"></i> Pending: <?= $total_pending_all ?></span>
                    <span><i class="bi bi-check-circle"></i> Approved: <?= $total_approved_all ?></span>
                    <span><i class="bi bi-x-circle"></i> Rejected: <?= $total_rejected_all ?></span>
                </div>
                
                <div class="copyright">
                    &copy; <strong><?= date('Y') ?> Records Management System</strong>. All Rights Reserved.
                </div>
                
                <div class="footer-version">
                    Admin Panel v2.1 | Designed for efficient record management
                </div>
                
                <div class="footer-version" style="font-size: 12px; color: #b0b7c3;">
                    <i class="bi bi-person-circle me-1"></i> Logged in as: <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?> | 
                    <i class="bi bi-shield-check me-1"></i> Role: <?= htmlspecialchars($_SESSION['role'] ?? 'Admin') ?> | 
                    <i class="bi bi-clock me-1"></i> <span id="currentDateTime"></span>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);
        
        // Highlight selected department card
        document.addEventListener('DOMContentLoaded', function() {
            const currentDept = "<?= $filterDepartment ?>";
            const deptCards = document.querySelectorAll('.dept-card');
            
            deptCards.forEach(card => {
                if(card.getAttribute('href')?.includes(currentDept)) {
                    card.classList.add('selected');
                }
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
                document.getElementById('currentDateTime').textContent = formatted;
            }
            
            updateDateTime();
            setInterval(updateDateTime, 1000);
            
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
            
            // Make header sticky
            window.addEventListener('scroll', function() {
                const header = document.querySelector('.header');
                if (window.scrollY > 50) {
                    header.style.boxShadow = '0 4px 20px rgba(0,0,0,0.2)';
                } else {
                    header.style.boxShadow = '0 4px 20px rgba(0,0,0,0.15)';
                }
            });
        });
    </script>
</body>
</html>
<?php
if(isset($stmt)) $stmt->close();
if(isset($dept_stats_result)) $dept_stats_result->close();
$conn->close();
?>