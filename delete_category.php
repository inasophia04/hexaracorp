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
mysqli_query($conn, "DELETE FROM categories WHERE id='$id'");
header("Location: index.php");
