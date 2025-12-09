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
$record = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT r.*, c.category_name FROM records r 
     LEFT JOIN categories c ON r.category_id=c.id 
     WHERE r.id='$id'"));
?>

<link rel="stylesheet" href="../assets/style.css">

<h2>View Record</h2>
<p><strong>ID:</strong> <?= $record['id'] ?></p>
<p><strong>Title:</strong> <?= $record['title'] ?></p>
<p><strong>Category:</strong> <?= $record['category_name'] ?></p>
<p><strong>File:</strong> 
    <?php if($record['file']) { ?>
        <a href="../uploads/<?= $record['file'] ?>" target="_blank"><?= $record['file'] ?></a>
    <?php } else { echo "No File"; } ?>
</p>
<a href="index.php">Back</a>
