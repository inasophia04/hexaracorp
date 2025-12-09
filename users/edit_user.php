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
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$id'"));

if(isset($_POST['submit'])) {
    $username = $_POST['username'];
    $password = $_POST['password'] ? password_hash($_POST['password'], PASSWORD_DEFAULT) : $user['password'];

    mysqli_query($conn, "UPDATE users SET username='$username', password='$password' WHERE id='$id'");
    header("Location: index.php");
}
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>Edit User</h2>
<form method="POST">
    <label>Username:</label><br>
    <input type="text" name="username" value="<?= $user['username'] ?>" required><br><br>

    <label>Password: (leave blank to keep current)</label><br>
    <input type="password" name="password"><br><br>

    <input type="submit" name="submit" value="Update User">
</form>
