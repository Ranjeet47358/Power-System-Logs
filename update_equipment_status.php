<?php
include 'db.php';
header('Content-Type: application/json');

$id = (int)$_POST['equipment_id'];
$status = $_POST['status'];

$stmt = $conn->prepare("UPDATE equipment SET status=? WHERE equipment_id=?");
$stmt->bind_param("si", $status, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}