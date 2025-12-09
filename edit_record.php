<?php
session_start(); // start session
if(!isset($_SESSION['username'])){ // check user logged in
    header("Location: ../login.php"); // kalau belum login, redirect ke login page
    exit;
}
include "../config.php";  // connect database
include "../header.php";  // include navigation menu
?>


$id = $_GET['id'];
$record = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM records WHERE id='$id'"));
$categories = mysqli_query($conn, "SELECT * FROM categories");

if(isset($_POST['submit'])) {
    $title = $_POST['title'];
    $category_id = $_POST['category_id'];
    $file_name = $record['file'];

    if(isset($_FILES['file']) && $_FILES['file']['name'] != '') {
        $file_name = $_FILES['file']['name'];
        move_uploaded_file($_FILES['file']['tmp_name'], "../uploads/".$file_name);
    }

    mysqli_query($conn, "UPDATE records SET title='$title', category_id='$category_id', file='$file_name' WHERE id='$id'");
    header("Location: index.php");
}
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>Edit Record</h2>
<form method="POST" enctype="multipart/form-data">
    <label>Title:</label><br>
    <input type="text" name="title" value="<?= $record['title'] ?>" required><br><br>

    <label>Category:</label><br>
    <select name="category_id" required>
        <?php while($cat = mysqli_fetch_assoc($categories)) { ?>
            <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $record['category_id'] ? 'selected' : '' ?>>
                <?= $cat['category_name'] ?>
            </option>
        <?php } ?>
    </select><br><br>

    <label>File:</label><br>
    <input type="file" name="file"><br>
    <?php if($record['file']) { ?>
        Current File: <a href="../uploads/<?= $record['file'] ?>" target="_blank"><?= $record['file'] ?></a><br><br>
    <?php } ?>

    <input type="submit" name="submit" value="Update Record">
</form>
