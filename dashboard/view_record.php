<?php
session_start();
include "../config.php";

if(!isset($_SESSION['role']) || ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin')){
    header("Location: ../login.php");
    exit;
}

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    header("Location: staff_dashboard_with_form.php");
    exit;
}

$record_id = intval($_GET['id']);
$user_department = $_SESSION['department'] ?? 'General';

// Query untuk dapatkan record
if($_SESSION['role'] === 'staff'){
    // Staff hanya boleh lihat rekod dari department mereka
    $sql = "SELECT r.*, u.username, u.role, c.category_name 
            FROM records r 
            LEFT JOIN users u ON r.created_by = u.id 
            LEFT JOIN categories c ON r.category_id = c.id 
            WHERE r.id = ? AND r.department = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $record_id, $user_department);
} else {
    // Admin boleh lihat semua
    $sql = "SELECT r.*, u.username, u.role, c.category_name 
            FROM records r 
            LEFT JOIN users u ON r.created_by = u.id 
            LEFT JOIN categories c ON r.category_id = c.id 
            WHERE r.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $record_id);
}

$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 0){
    // Record tak wujud atau staff cuba access record department lain
    $_SESSION['error_msg'] = "Record not found or access denied!";
    header("Location: staff_dashboard_with_form.php");
    exit;
}

$record = $result->fetch_assoc();
$stmt->close();

// Handle file download
if(isset($_GET['download'])){
    $file_path = "../uploads/" . $record['file_name'];
    if(file_exists($file_path)){
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($record['file_name']).'"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    } else {
        $_SESSION['error_msg'] = "File not found!";
        header("Location: view_record.php?id=" . $record_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Record - RMS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    padding: 20px;
}
.card {
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    border: none;
}
.card-header {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    color: white;
    border-radius: 15px 15px 0 0 !important;
    padding: 20px;
}
.info-badge {
    background: #e9ecef;
    padding: 8px 15px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
}
.file-preview {
    background: #f8f9fa;
    border: 2px dashed #dee2e6;
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    margin-bottom: 20px;
}
.file-icon {
    font-size: 48px;
    color: #6a11cb;
    margin-bottom: 15px;
}
</style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Back Button -->
            <div class="mb-4">
                <a href="staff_dashboard_with_form.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
            
            <!-- Main Card -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-file-alt me-2"></i>Record Details</h4>
                        <p class="mb-0 mt-1 opacity-75">View document information</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="view_record.php?id=<?= $record_id ?>&download=true" class="btn btn-light">
                            <i class="fas fa-download me-2"></i>Download
                        </a>
                        <?php if($_SESSION['role'] === 'admin'): ?>
                        <a href="edit_record.php?id=<?= $record_id ?>" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>Edit
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Error/Success Messages -->
                    <?php if(!empty($_SESSION['error_msg'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?= $_SESSION['error_msg'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php $_SESSION['error_msg'] = ''; endif; ?>
                    
                    <?php if(!empty($_SESSION['success_msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= $_SESSION['success_msg'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php $_SESSION['success_msg'] = ''; endif; ?>
                    
                    <!-- Record Information -->
                    <div class="row">
                        <div class="col-md-8">
                            <h5 class="mb-3"><?= htmlspecialchars($record['title']) ?></h5>
                            <p class="text-muted mb-4"><?= nl2br(htmlspecialchars($record['description'])) ?></p>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-badge">
                                        <i class="fas fa-building text-primary"></i>
                                        <span><strong>Department:</strong> <?= htmlspecialchars($record['department'] ?? 'General') ?></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-badge">
                                        <i class="fas fa-folder text-success"></i>
                                        <span><strong>Category:</strong> <?= htmlspecialchars($record['category_name'] ?? 'Uncategorized') ?></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-badge">
                                        <i class="fas fa-calendar text-info"></i>
                                        <span><strong>Date:</strong> <?= date('d M Y', strtotime($record['date'])) ?></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-badge">
                                        <i class="fas fa-clock text-warning"></i>
                                        <span><strong>Created:</strong> <?= date('d M Y H:i', strtotime($record['created_at'])) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- File Preview -->
                            <div class="file-preview">
                                <div class="file-icon">
                                    <?php
                                    $file_ext = strtolower(pathinfo($record['file_name'], PATHINFO_EXTENSION));
                                    $icon = 'fa-file';
                                    if(in_array($file_ext, ['pdf'])) $icon = 'fa-file-pdf';
                                    elseif(in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])) $icon = 'fa-file-image';
                                    elseif(in_array($file_ext, ['doc', 'docx'])) $icon = 'fa-file-word';
                                    elseif(in_array($file_ext, ['xls', 'xlsx'])) $icon = 'fa-file-excel';
                                    ?>
                                    <i class="fas <?= $icon ?>"></i>
                                </div>
                                <h6><?= htmlspecialchars($record['file_name']) ?></h6>
                                <a href="view_record.php?id=<?= $record_id ?>&download=true" class="btn btn-primary mt-3">
                                    <i class="fas fa-download me-2"></i>Download File
                                </a>
                            </div>
                            
                            <!-- Submission Info -->
                            <div class="info-badge w-100">
                                <i class="fas fa-user"></i>
                                <div>
                                    <strong>Submitted By:</strong><br>
                                    <?php if($_SESSION['role'] === 'staff'): ?>
                                        <span class="badge bg-secondary">Anonymous</span>
                                    <?php else: ?>
                                        <?= htmlspecialchars($record['owner_name'] ?? $record['username'] ?? 'Unknown') ?>
                                        <small class="text-muted d-block">(<?= htmlspecialchars($record['role'] ?? 'Unknown') ?>)</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="mt-5 pt-3 border-top">
                        <div class="d-flex justify-content-between">
                            <div>
                                <?php if($_SESSION['role'] === 'admin'): ?>
                                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                    <i class="fas fa-trash me-2"></i>Delete Record
                                </button>
                                <?php endif; ?>
                            </div>
                            <div>
                                <a href="staff_dashboard_with_form.php" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Close
                                </a>
                                <a href="view_record.php?id=<?= $record_id ?>&download=true" class="btn btn-primary">
                                    <i class="fas fa-download me-2"></i>Download
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal (Admin only) -->
<?php if($_SESSION['role'] === 'admin'): ?>
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this record?</p>
                <p class="text-danger"><strong>This action cannot be undone!</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="delete_record.php">
                    <input type="hidden" name="id" value="<?= $record_id ?>">
                    <button type="submit" class="btn btn-danger">Delete Record</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>