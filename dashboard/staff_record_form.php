<?php
session_start();
include "../config.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff'){
    header("Location: ../login.php");
    exit;
}

$error = "";
$success = "";

if(isset($_POST['submit'])){
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = $_POST['category'];
    $owner = $_SESSION['username'];
    $department = $_POST['department']; // contoh department: HR, Finance, IT
    $status = "Pending";

    // Handle file upload
    if(isset($_FILES['file_upload']) && $_FILES['file_upload']['error'] == 0){
        $target_dir = "../uploads/";
        $file_name = time() . "_" . basename($_FILES["file_upload"]["name"]);
        $target_file = $target_dir . $file_name;
        if(move_uploaded_file($_FILES["file_upload"]["tmp_name"], $target_file)){
            $file_path = "uploads/" . $file_name;
        } else {
            $error = "Failed to upload file!";
        }
    } else {
        $file_path = "";
    }

    if($error == ""){
        $stmt = $conn->prepare("INSERT INTO records (title, description, category, department, owner, status, file_path, created_at) VALUES (?,?,?,?,?,?,?,NOW())");
        $stmt->bind_param("sssssss", $title, $description, $category, $department, $owner, $status, $file_path);
        if($stmt->execute()){
            $success = "Record uploaded successfully!";
        } else {
            $error = "Database error!";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Record - Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h3>Upload Record</h3>
    <?php if($error!="") echo "<div class='alert alert-danger'>$error</div>"; ?>
    <?php if($success!="") echo "<div class='alert alert-success'>$success</div>"; ?>

    <form method="post" enctype="multipart/form-data">
        <div class="mb-3">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Description</label>
            <textarea name="description" class="form-control" required></textarea>
        </div>

        <div class="mb-3">
            <label>Category</label>
            <select name="category" class="form-control" required>
                <option value="">-- Select Category --</option>
                <option value="Leave">Leave</option>
                <option value="Memo">Memo</option>
                <option value="Invoice">Invoice</option>
                <option value="Receipt">Receipt</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Department</label>
            <select name="department" class="form-control" required>
                <option value="">-- Select Department --</option>
                <option value="HR">HR</option>
                <option value="Finance">Finance</option>
                <option value="IT">IT</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Upload File</label>
            <input type="file" name="file_upload" class="form-control">
        </div>

        <button type="submit" name="submit" class="btn btn-primary">Upload</button>
        <a href="staff_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </form>
</div>
</body>
</html>
