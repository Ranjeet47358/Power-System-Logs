<?php
include 'db.php';
header('Content-Type: application/json');

$id            = intval($_POST['equipment_id']);
$type          = $_POST['equipment_type'];
$name          = $_POST['equipment_name'];
$voltage       = $_POST['voltage_level'];
$status        = $_POST['status'];

$sql = "UPDATE equipment SET
        equipment_type='$type',
        equipment_name='$name',
        voltage_level='$voltage',
        status='$status'
        WHERE equipment_id=$id";

if ($conn->query($sql)) {
    echo json_encode([
        'success' => true,
        'equipment_id' => $id,
        'equipment_type' => $type,
        'equipment_name' => $name,
        'voltage_level' => $voltage,
        'status' => $status
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => $conn->error
    ]);
}