<?php
// check_table.php
include "config.php";

echo "<h2>Checking Table Structure</h2>";

// Check records table
$result = $conn->query("DESCRIBE records");
echo "<h3>Records Table:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while($row = $result->fetch_assoc()){
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check if there's any NOT NULL column without default
echo "<h3>NOT NULL columns without default value:</h3>";
$result2 = $conn->query("DESCRIBE records");
$not_null_columns = [];
while($row = $result2->fetch_assoc()){
    if($row['Null'] == 'NO' && ($row['Default'] == null || $row['Default'] == '')){
        $not_null_columns[] = $row['Field'];
    }
}

if(empty($not_null_columns)){
    echo "<p>All columns have default values or allow NULL</p>";
} else {
    echo "<p>Problem columns: " . implode(", ", $not_null_columns) . "</p>";
}
?>