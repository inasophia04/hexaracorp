<?php
session_start();
include "../config.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff'){
    header("Location: ../login.php");
    exit;
}

// Hardcoded departments & categories - PASTI ADA DATA!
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

// ✅ PASTIKAN SEMUA DEPARTMENT ADA CATEGORIES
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

// ✅ GET USER'S DEPARTMENT FROM SESSION
$user_department = $_SESSION['department'] ?? 'General';

// Debug: Check department data
error_log("User Department: " . $user_department);
error_log("Available categories for " . $user_department . ": " . 
         (isset($dept_categories[$user_department]) ? print_r($dept_categories[$user_department], true) : "NOT FOUND"));

// Initialize errors array
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $category_name = trim($_POST['category'] ?? '');
    $date = $_POST['date'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $created_by = $_SESSION['user_id'];
    
    // ✅ VALIDATION: Staff hanya boleh submit ke department mereka sendiri
    if ($department !== $user_department) {
        $errors[] = "You can only submit records to your assigned department: " . $user_department;
    }
    
    // Validation lainnya
    if (empty($title)) $errors[] = "Title is required";
    if (empty($department)) $errors[] = "Department is required";
    if (empty($category_name)) $errors[] = "Category is required";
    if (empty($date)) $errors[] = "Date is required";
    
    // File upload validation
    if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File is required";
    }
    
    if (empty($errors)) {
        // Process file upload
        $upload_dir = "../uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file = $_FILES['attachment'];
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
        $target_file = $upload_dir . $unique_filename;
        
        // File validation
        $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
        $max_file_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array(strtolower($file_extension), $allowed_extensions)) {
            $errors[] = "File type not allowed. Please upload PDF, JPG, PNG, DOC, DOCX, XLS, or XLSX files.";
        }
        
        if ($file['size'] > $max_file_size) {
            $errors[] = "File size exceeds 5MB limit.";
        }
        
        if (empty($errors)) {
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // Check/create category
                $category_stmt = $conn->prepare("SELECT id FROM categories WHERE category_name = ?");
                $category_stmt->bind_param("s", $category_name);
                $category_stmt->execute();
                $category_result = $category_stmt->get_result();
                
                if ($category_result->num_rows > 0) {
                    $category_row = $category_result->fetch_assoc();
                    $category_id = $category_row['id'];
                } else {
                    $insert_category = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
                    $insert_category->bind_param("s", $category_name);
                    $insert_category->execute();
                    $category_id = $conn->insert_id;
                    $insert_category->close();
                }
                $category_stmt->close();
                
                // ✅ MODIFIED: Auto-set owner_name as 'Anonymous' untuk staff
                $owner_name = 'Anonymous'; // Staff submissions are anonymous
                
                // Insert record
                $insert_record = $conn->prepare("
                    INSERT INTO records (title, department, category_id, date, description, file_name, created_by, owner_name, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $insert_record->bind_param("ssisssis", 
                    $title, 
                    $department, 
                    $category_id, 
                    $date, 
                    $description, 
                    $unique_filename, 
                    $created_by,
                    $owner_name
                );
                
                if ($insert_record->execute()) {
                    $_SESSION['success_msg'] = "Record added successfully to " . $department . " department!";
                    header("Location: staff_dashboard_with_form.php");
                    exit;
                } else {
                    $errors[] = "Failed to save record: " . $conn->error;
                    // Clean up file
                    if (file_exists($target_file)) {
                        unlink($target_file);
                    }
                }
                $insert_record->close();
            } else {
                $errors[] = "Failed to upload file";
            }
        }
    }
    
    // If there are errors, store them in session
    if (!empty($errors)) {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// ✅ Pre-select user's department from GET parameter or session
$selected_dept = $_GET['dept'] ?? $user_department;

// Ensure the selected department matches user's department
if ($selected_dept !== $user_department) {
    $selected_dept = $user_department;
}

// Get selected category from POST (if form was submitted with error)
$selected_category = $_POST['category'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Add Record - RMS</title>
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
.department-badge {
    background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}
.form-control:disabled, .form-select:disabled {
    background-color: #f8f9fa;
    cursor: not-allowed;
}
/* Style untuk category dropdown yang lebih jelas */
.category-select-container {
    position: relative;
}
.category-select {
    border: 2px solid #dee2e6;
    transition: all 0.3s;
    padding: 10px;
    font-size: 16px;
    height: 50px;
}
.category-select:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
}
.category-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 8px;
}
.category-info {
    font-size: 14px;
    color: #6c757d;
    margin-top: 5px;
}
.category-icon {
    color: #3498db;
    margin-right: 8px;
}
/* Style untuk form yang aktif */
.form-control:valid, .form-select:valid {
    border-color: #28a745;
}
.form-control:invalid, .form-select:invalid {
    border-color: #dc3545;
}
</style>
</head>
<body>
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-plus me-2"></i>Add New Record</h4>
                        <p class="mb-0 mt-1 opacity-75">Submit document to your department</p>
                    </div>
                    <div class="department-badge">
                        <i class="fas fa-building"></i>
                        <span><?= htmlspecialchars($user_department) ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(!empty($_SESSION['error_msg'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?= $_SESSION['error_msg'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php $_SESSION['error_msg'] = ''; endif; ?>
                    
                    <!-- Department Info Alert -->
                    <div class="alert alert-info mb-4">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle fa-2x me-3"></i>
                            <div>
                                <h5 class="mb-1">Department Restriction</h5>
                                <p class="mb-0">
                                    You are from <strong><?= htmlspecialchars($user_department) ?></strong> department.
                                    You can only submit records to this department.
                                    All submissions are <span class="badge bg-secondary">Anonymous</span>.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" action="record_form.php" enctype="multipart/form-data" id="recordForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label category-label">
                                    <i class="fas fa-heading category-icon"></i>Title <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="title" class="form-control" required 
                                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" 
                                       placeholder="Enter document title" id="titleInput">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label category-label">
                                    <i class="fas fa-building category-icon"></i>Department <span class="text-danger">*</span>
                                </label>
                                <select name="department" class="form-select" required disabled>
                                    <option value="<?= htmlspecialchars($user_department) ?>" selected>
                                        <?= htmlspecialchars($user_department) ?>
                                    </option>
                                </select>
                                <input type="hidden" name="department" value="<?= htmlspecialchars($user_department) ?>">
                                <div class="category-info">
                                    <i class="fas fa-lock text-warning"></i> Locked to your assigned department
                                </div>
                            </div>
                            
                            <!-- ✅ FIXED: Category dropdown yang BERFUNGSI SEPENUHNYA -->
                            <div class="col-md-6 mb-3 category-select-container">
                                <label class="form-label category-label">
                                    <i class="fas fa-folder category-icon"></i>Category <span class="text-danger">*</span>
                                </label>
                                
                                <?php 
                                // Get categories for user's department
                                $has_categories = isset($dept_categories[$user_department]) && !empty($dept_categories[$user_department]);
                                $category_count = $has_categories ? count($dept_categories[$user_department]) : 0;
                                $available_categories = $has_categories ? $dept_categories[$user_department] : ['General Document', 'Announcement'];
                                ?>
                                
                                <select name="category" class="form-select category-select" required id="categorySelect">
                                    <option value="">-- Select Category --</option>
                                    <?php 
                                    foreach($available_categories as $cat) {
                                        $selected = ($selected_category == $cat) ? 'selected' : '';
                                        echo '<option value="'.htmlspecialchars($cat).'" '.$selected.'>';
                                        echo htmlspecialchars($cat);
                                        echo '</option>';
                                    }
                                    ?>
                                </select>
                                
                                <div class="category-info mt-2">
                                    <i class="fas fa-info-circle text-primary"></i>
                                    Select from <?= $category_count ?> available categories for <?= htmlspecialchars($user_department) ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label category-label">
                                    <i class="fas fa-calendar category-icon"></i>Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="date" class="form-control" required 
                                       value="<?= htmlspecialchars($_POST['date'] ?? date('Y-m-d')) ?>" 
                                       id="dateInput">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label category-label">
                                    <i class="fas fa-paperclip category-icon"></i>Upload File <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="file" name="attachment" class="form-control" 
                                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required
                                           id="fileInput">
                                    <span class="input-group-text"><i class="fas fa-paperclip"></i></span>
                                </div>
                                <div class="category-info">
                                    <i class="fas fa-file text-info"></i> Allowed: PDF, JPG, PNG, DOC, DOCX, XLS, XLSX | Max: 5MB
                                </div>
                            </div>
                            
                            <div class="col-12 mb-4">
                                <label class="form-label category-label">
                                    <i class="fas fa-align-left category-icon"></i>Description
                                </label>
                                <textarea name="description" class="form-control" rows="4" 
                                          placeholder="Enter document description..." id="descriptionInput"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            </div>
                            
                            <div class="col-12">
                                <div class="alert alert-warning">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                        <div>
                                            <h6 class="mb-1"><strong>Important Notice</strong></h6>
                                            <p class="mb-0">
                                                Your submission will be recorded as <span class="badge bg-secondary">Anonymous</span>.
                                                Only administrators can see who submitted each record.
                                                All records are stored securely in the <strong><?= htmlspecialchars($user_department) ?></strong> department.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="staff_dashboard_with_form.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="fas fa-check me-1"></i>Submit to <?= htmlspecialchars($user_department) ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Department Categories Info -->
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-list me-2"></i>Available Categories for <?= htmlspecialchars($user_department) ?></h6>
                </div>
                <div class="card-body">
                    <?php if ($has_categories): ?>
                    <div class="row">
                        <?php foreach($dept_categories[$user_department] as $index => $cat): ?>
                        <div class="col-md-4 mb-2">
                            <div class="d-flex align-items-center p-2 border rounded">
                                <i class="fas fa-folder text-primary me-2"></i>
                                <span><?= htmlspecialchars($cat) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        No specific categories found for <?= htmlspecialchars($user_department) ?>.
                        Using default categories.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Back to Dashboard -->
            <div class="text-center mt-4">
                <a href="staff_dashboard_with_form.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Set today's date as default
document.addEventListener('DOMContentLoaded', function() {
    console.log('Record Form Loaded');
    console.log('User Department: <?= $user_department ?>');
    
    // Set today's date
    const dateInput = document.getElementById('dateInput');
    if (dateInput && !dateInput.value) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.value = today;
        console.log('Date set to:', today);
    }
    
    // Check category dropdown
    const categorySelect = document.getElementById('categorySelect');
    if (categorySelect) {
        console.log('Category Select found, options:', categorySelect.options.length);
        console.log('Selected value:', categorySelect.value);
        
        // Auto-select first category if none selected
        if (categorySelect.value === '' && categorySelect.options.length > 1) {
            categorySelect.selectedIndex = 1;
            console.log('Auto-selected category:', categorySelect.value);
        }
        
        // Log all available categories
        console.log('Available categories:');
        for (let i = 0; i < categorySelect.options.length; i++) {
            console.log(i + ': ' + categorySelect.options[i].text + ' = ' + categorySelect.options[i].value);
        }
    } else {
        console.error('Category Select NOT FOUND!');
    }
    
    // File validation
    const fileInput = document.getElementById('fileInput');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                console.log('File selected:', file.name, 'Size:', file.size, 'Type:', file.type);
                
                const maxSize = 5 * 1024 * 1024; // 5MB
                const allowedTypes = [
                    'application/pdf',
                    'image/jpeg',
                    'image/jpg',
                    'image/png',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                ];
                
                if (file.size > maxSize) {
                    alert('❌ File size exceeds 5MB limit. Please choose a smaller file.');
                    this.value = '';
                    return false;
                } 
                
                if (!allowedTypes.includes(file.type)) {
                    alert('❌ File type not allowed. Please upload PDF, JPG, PNG, DOC, DOCX, XLS, or XLSX files.');
                    this.value = '';
                    return false;
                }
                
                console.log('✅ File validation passed');
            }
        });
    }
    
    // Real-time validation
    const titleInput = document.getElementById('titleInput');
    if (titleInput) {
        titleInput.addEventListener('input', function() {
            if (this.value.trim() === '') {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            }
        });
    }
    
    // Category validation
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            if (this.value === '') {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            }
        });
    }
    
    // Form validation
    const form = document.getElementById('recordForm');
    const submitBtn = document.getElementById('submitBtn');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            console.log('Form submission started...');
            
            let isValid = true;
            
            // Validate title
            if (!titleInput || titleInput.value.trim() === '') {
                alert('⚠️ Please enter a title for the record');
                titleInput.focus();
                isValid = false;
            }
            
            // Validate category
            if (!categorySelect || categorySelect.value === '') {
                alert('⚠️ Please select a category from the dropdown list');
                categorySelect.focus();
                isValid = false;
            }
            
            // Validate date
            if (!dateInput || !dateInput.value) {
                alert('⚠️ Please select a date');
                dateInput.focus();
                isValid = false;
            }
            
            // Validate file
            if (!fileInput || !fileInput.files.length) {
                alert('⚠️ Please select a file to upload');
                fileInput.focus();
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Submitting...';
            }
            
            console.log('✅ Form validation passed, submitting...');
            return true;
        });
    }
    
    // Initialize form validation states
    setTimeout(function() {
        if (titleInput && titleInput.value.trim() !== '') {
            titleInput.classList.add('is-valid');
        }
        
        if (categorySelect && categorySelect.value !== '') {
            categorySelect.classList.add('is-valid');
        }
        
        if (dateInput && dateInput.value) {
            dateInput.classList.add('is-valid');
        }
    }, 100);
});

// Function to test category selection
function testCategorySelection() {
    const categorySelect = document.getElementById('categorySelect');
    if (categorySelect && categorySelect.options.length > 1) {
        alert('Testing: Selecting first category - ' + categorySelect.options[1].text);
        categorySelect.selectedIndex = 1;
        return true;
    }
    return false;
}
</script>
</body>
</html>