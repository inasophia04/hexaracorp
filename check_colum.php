<?php
include "../config.php";

$result = $conn->query("SHOW COLUMNS FROM records");
echo "<h3>Records Table Columns:</h3>";
echo "<table border='1'>";
while($row = $result->fetch_assoc()){
    echo "<tr>";
    foreach($row as $key => $value){
        echo "<td><strong>$key:</strong> $value</td>";
    }
    echo "</tr>";
}
echo "</table>";
?>