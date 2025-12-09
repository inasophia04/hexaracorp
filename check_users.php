<?php
include "config.php";

echo "<h2>Users in Database</h2>";
echo "<p>Database: rms_db | Table: users</p>";

$sql = "SELECT id, username, email, role, department, created_at FROM users ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo "<p style='color: red;'>Error: " . mysqli_error($conn) . "</p>";
    exit;
}

echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin-top: 20px;'>";
echo "<tr style='background: #f2f2f2;'>
        <th>ID</th>
        <th>Username</th>
        <th>Email</th>
        <th>Role</th>
        <th>Department</th>
        <th>Created At</th>
      </tr>";

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['department'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6' style='text-align: center; color: red;'>No users found in database</td></tr>";
}

echo "</table>";

// Check password hashes
echo "<h3>Password Check (First 3 users):</h3>";
$sql2 = "SELECT id, username, password FROM users LIMIT 3";
$result2 = mysqli_query($conn, $sql2);

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Username</th><th>Password Hash</th></tr>";

while ($row = mysqli_fetch_assoc($result2)) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['username'] . "</td>";
    echo "<td>" . substr($row['password'], 0, 30) . "...</td>";
    echo "</tr>";
}

echo "</table>";

mysqli_close($conn);
?>