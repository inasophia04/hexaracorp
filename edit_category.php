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
$cat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM categories WHERE id='$id'"));

if(isset($_POST['submit'])) {
    $name = $_POST['category_name'];
    mysqli_query($conn, "UPDATE categories SET category_name='$name' WHERE id='$id'");
    header("Location: index.php");
}
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>Edit Category</h2>
<form method="POST">
    <label>Category Name:</label><br>
    <input type="text" name="category_name" value="<?= $cat['category_name'] ?>" required><br><br>
    <input type="submit" name="submit" value="Update Category">
</form>
