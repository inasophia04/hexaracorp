<?php
session_start(); // start session
if(!isset($_SESSION['username'])){ // check user logged in
    header("Location: ../login.php"); // kalau belum login, redirect ke login page
    exit;
}
include "../config.php";  // connect database
include "../header.php";  // include navigation menu
?>



if(isset($_POST['submit'])) {
    $name = $_POST['category_name'];
    mysqli_query($conn, "INSERT INTO categories (category_name) VALUES ('$name')");
    header("Location: index.php");
}
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>Add Category</h2>
<form method="POST">
    <label>Category Name:</label><br>
    <input type="text" name="category_name" required><br><br>
    <input type="submit" name="submit" value="Add Category">
</form>
