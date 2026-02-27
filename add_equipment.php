<?php
include 'db.php';
header('Content-Type: application/json');

$type = $_POST['equipment_type'] ?? '';
$name = $_POST['equipment_name'] ?? '';
$volt = $_POST['voltage_level'] ?? '';

if ($type === '' || $name === '' || $volt === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields'
    ]);
    exit;
}

$status = 'IN_SERVICE';

$stmt = $conn->prepare("
    INSERT INTO equipment (equipment_type, equipment_name, voltage_level, status)
    VALUES (?,?,?,?)
");
$stmt->bind_param("ssis", $type, $name, $volt, $status);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Equipment added!'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}