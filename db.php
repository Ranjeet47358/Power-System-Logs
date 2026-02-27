<?php
$conn = new mysqli(
    "localhost",
    "root",
    "Trishika@123#",
    "grid_log",
    3306
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

