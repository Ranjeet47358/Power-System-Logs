<?php
include 'db.php';
header('Content-Type: application/json');

if (!isset($_POST['line_id'], $_POST['length_km'])) {
    echo json_encode(['success'=>false,'message'=>'Invalid input']);
    exit;
}

$line_id = (int)$_POST['line_id'];
$length_km      = trim($_POST['length_km']);

$stmt = $conn->prepare("
    UPDATE line
    SET length_km = ?
    WHERE line_id = ?
");
$stmt->bind_param("si", $length_km, $line_id);

if ($stmt->execute()) {
    echo json_encode(['success'=>true,'message'=>'Line updated']);
} else {
    echo json_encode(['success'=>false,'message'=>'Database error']);
}
$stmt->close();