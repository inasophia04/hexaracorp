<?php
session_start(); // start session
if(!isset($_SESSION['username'])){ // check user logged in
    header("Location: ../login.php"); // kalau belum login, redirect ke login page
    exit;
}
include "../config.php";  // connect database
include "../header.php";  // include navigation menu
?>


$categories = mysqli_query($conn, "SELECT * FROM categories");

if(isset($_POST['submit'])) {
    $title = $_POST['title'];
    $category_id = $_POST['category_id'];
    $file_name = '';

    if(isset($_FILES['file']) && $_FILES['file']['name'] != '') {
        $file_name = $_FILES['file']['name'];
        move_uploaded_file($_FILES['file']['tmp_name'], "../uploads/".$file_name);
    }

    mysqli_query($conn, "INSERT INTO records (title, category_id, file) VALUES ('$title', '$category_id', '$file_name')");
    header("Location: index.php");
}
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>Add Record</h2>
<form method="POST" enctype="multipart/form-data">
    <label>Title:</label><br>
    <input type="text" name="title" required><br><br>

    <label>Category:</label><br>
    <select name="category_id" required>
        <?php while($cat = mysqli_fetch_assoc($categories)) { ?>
            <option value="<?= $cat['id'] ?>"><?= $cat['category_name'] ?></option>
        <?php } ?>
    </select><br><br>

    <label>File:</label><br>
    <input type="file" name="file"><br><br>

    <input type="submit" name="submit" value="Add Record">
</form>
