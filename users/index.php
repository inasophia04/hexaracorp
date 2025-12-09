<?php
session_start(); // start session
if(!isset($_SESSION['username'])){ // check user logged in
    header("Location: ../login.php"); // kalau belum login, redirect ke login page
    exit;
}
include "../config.php";  // connect database
include "../header.php";  // include navigation menu
?>


$result = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>Users</h2>
<a href="add_user.php">Add New User</a>

<table>
    <tr>
        <th>ID</th>
        <th>Username</th>
        <th>Action</th>
    </tr>

    <?php while($row = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= $row['username'] ?></td>
        <td>
            <a href="edit_user.php?id=<?= $row['id'] ?>">Edit</a> |
            <a href="delete_user.php?id=<?= $row['id'] ?>" onclick="return confirm('Delete?')">Delete</a>
        </td>
    </tr>
    <?php } ?>
</table>
