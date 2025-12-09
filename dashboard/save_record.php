<?php
session_start();
include "../config.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit;
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $title = trim($_POST['title'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $category_name = trim($_POST['category'] ?? '');
    $date = $_POST['date'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $created_by = $_SESSION['user_id'];
    
    // Validate required fields
    $errors = [];
    
    if (empty($title)) {
        $errors[] = "Title is required";
    }
    
    if (empty($department)) {
        $errors[] = "Department is required";
    }
    
    if (empty($category_name)) {
        $errors[] = "Category is required";
    }
    
    if (empty($date)) {
        $errors[] = "Date is required";
    }
    
    // Check if file was uploaded
    if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload is required";
    } else {
        $file = $_FILES['attachment'];
        $allowed_types = [
            'application/pdf',
            'image/jpeg',
            'image/jpg',
            'image/png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if ($file['size'] > $max_size) {
            $errors[] = "File size exceeds 5MB limit";
        }
        
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = "Invalid file type. Allowed: PDF, JPG, PNG, DOC, DOCX, XLS, XLSX";
        }
    }
    
    // If there are errors, redirect back with error message
    if (!empty($errors)) {
        $_SESSION['error_msg'] = implode("<br>", $errors);
        header("Location: staff_dashboard_with_form.php");
        exit;
    }
    
    // Process file upload
    $upload_dir = "../uploads/";
    
    // Create uploads directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_file = $upload_dir . $unique_filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        $_SESSION['error_msg'] = "Failed to upload file";
        header("Location: staff_dashboard_with_form.php");
        exit;
    }
    
    // Check if category exists in database
    $category_stmt = $conn->prepare("SELECT id FROM categories WHERE category_name = ?");
    $category_stmt->bind_param("s", $category_name);
    $category_stmt->execute();
    $category_result = $category_stmt->get_result();
    
    if ($category_result->num_rows > 0) {
        // Category exists, get its ID
        $category_row = $category_result->fetch_assoc();
        $category_id = $category_row['id'];
    } else {
        // Category doesn't exist, create new one
        $insert_category = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
        $insert_category->bind_param("s", $category_name);
        if ($insert_category->execute()) {
            $category_id = $conn->insert_id;
        } else {
            $_SESSION['error_msg'] = "Failed to create category: " . $conn->error;
            header("Location: staff_dashboard_with_form.php");
            exit;
        }
        $insert_category->close();
    }
    $category_stmt->close();
    
    // Insert record into database
    $insert_record = $conn->prepare("
        INSERT INTO records (title, department, category_id, date, description, file_name, created_by, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $insert_record->bind_param("ssisssi", 
        $title, 
        $department, 
        $category_id, 
        $date, 
        $description, 
        $unique_filename, 
        $created_by
    );
    
    if ($insert_record->execute()) {
        $_SESSION['success_msg'] = "Record added successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to add record: " . $conn->error;
        // Clean up uploaded file if record insertion failed
        if (file_exists($target_file)) {
            unlink($target_file);
        }
    }
    
    $insert_record->close();
    
    // Redirect back to dashboard
    header("Location: staff_dashboard_with_form.php");
    exit;
} else {
    // If not POST request, redirect to dashboard
    header("Location: staff_dashboard_with_form.php");
    exit;
}
?>