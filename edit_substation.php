<?php
include 'db.php';
header('Content-Type: application/json');

if (!isset($_POST['substation_id'], $_POST['location'])) {
    echo json_encode(['success'=>false,'message'=>'Invalid input']);
    exit;
}

$substation_id = (int)$_POST['substation_id'];
$location      = trim($_POST['location']);

$stmt = $conn->prepare("
    UPDATE substation
    SET location = ?
    WHERE substation_id = ?
");
$stmt->bind_param("si", $location, $substation_id);

if ($stmt->execute()) {
    echo json_encode(['success'=>true,'message'=>'Substation updated']);
} else {
    echo json_encode(['success'=>false,'message'=>'Database error']);
}
$stmt->close();