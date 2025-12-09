<?php
session_start();
include "../config.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != "staff") {
    header("Location: ../login.php");
    exit;
}

$records = mysqli_query($conn, "SELECT * FROM records ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Record List</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#eef7ff; font-family:Poppins; }
.table-box { background:white; padding:20px; border-radius:12px; box-shadow:0 5px 20px rgba(0,0,0,0.1); }
</style>
</head>
<body>

<div class="container mt-4">
    <h2>📁 Record List</h2>
    <div class="table-box mt-3">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Record Title</th>
                    <th>Description</th>
                    <th>Date Created</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($row = mysqli_fetch_assoc($records)) : ?>
                <tr>
                    <td><?= $row['id']; ?></td>
                    <td><?= $row['title']; ?></td>
                    <td><?= $row['description']; ?></td>
                    <td><?= $row['created_at']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <a href="record_form.php" class="btn btn-primary mt-3">➕ Add New Record</a>
</div>

</body>
</html>
