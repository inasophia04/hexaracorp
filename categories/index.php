<?php
session_start(); // start session
if(!isset($_SESSION['username'])){ // check user logged in
    header("Location: ../login.php"); // kalau belum login, redirect ke login page
    exit;
}
include "../config.php";  // connect database
include "../header.php";  // include navigation menu
?>



$result = mysqli_query($conn, "SELECT * FROM categories ORDER BY id DESC");
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>Categories</h2>
<a href="add_category.php">Add New Category</a>

<table>
    <tr>
        <th>ID</th>
        <th>Category Name</th>
        <th>Action</th>
    </tr>

    <?php while($row = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= $row['category_name'] ?></td>
        <td>
            <a href="edit_category.php?id=<?= $row['id'] ?>">Edit</a> |
            <a href="delete_category.php?id=<?= $row['id'] ?>" onclick="return confirm('Delete?')">Delete</a>
        </td>
    </tr>
    <?php } ?>
</table>
