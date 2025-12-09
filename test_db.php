<?php
include "config.php";

echo "<h2>Database Test</h2>";

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
echo "Database connected successfully!<br><br>";

// Check users table
$result = mysqli_query($conn, "SELECT * FROM users");
if (!$result) {
    echo "Error: " . mysqli_error($conn) . "<br>";
    echo "Creating users table...<br>";
    
    // Create table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        phone VARCHAR(20) NOT NULL,
        department VARCHAR(100) NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('staff', 'admin') DEFAULT 'staff',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($conn, $sql)) {
        echo "Table created successfully!<br>";
    } else {
        echo "Error creating table: " . mysqli_error($conn);
    }
} else {
    echo "Users table exists!<br>";
    echo "Total users: " . mysqli_num_rows($result) . "<br><br>";
    
    // Show all users
    echo "<h3>All Users in Database:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Email</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test insert
echo "<br><h3>Test Insert:</h3>";
$test_hash = password_hash('test123', PASSWORD_DEFAULT);
$test_sql = "INSERT IGNORE INTO users (full_name, username, email, phone, department, password, role) 
             VALUES ('Test User', 'testuser', 'test@example.com', '0123456789', 'IT', '$test_hash', 'staff')";
if (mysqli_query($conn, $test_sql)) {
    echo "Test user inserted/checked!<br>";
    echo "Username: testuser<br>";
    echo "Password: test123<br>";
} else {
    echo "Error: " . mysqli_error($conn);
}

mysqli_close($conn);
?>