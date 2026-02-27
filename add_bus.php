<?php
include 'db.php';

$busbar_id     = intval($_POST['busbar_id']);
$substation_id = intval($_POST['substation_id']);

// 1️⃣ Get Busbar Name + Voltage
$stmt = $conn->prepare("
    SELECT equipment_name, voltage_level
    FROM equipment
    WHERE equipment_id = ?
    AND equipment_type = 'BUSBAR'
");
$stmt->bind_param("i", $busbar_id);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows == 0){
    echo json_encode(['success'=>false,'message'=>'Invalid Busbar']);
    exit;
}

$row = $res->fetch_assoc();
$equipment_name = $row['equipment_name'];
$voltage_level  = $row['voltage_level'];

// 2️⃣ Find highest existing section letter
$stmt = $conn->prepare("
    SELECT section_no 
    FROM bus 
    WHERE busbar_id = ?
    ORDER BY section_no DESC 
    LIMIT 1
");
$stmt->bind_param("i", $busbar_id);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows == 0){
    $next_section = 'A';
} else {
    $last_section = $res->fetch_assoc()['section_no'];
    $next_section = chr(ord($last_section) + 1);
}

// 3️⃣ Safety limit (optional but recommended)
if($next_section > 'Z'){
    echo json_encode(['success'=>false,'message'=>'Maximum sections reached']);
    exit;
}

// 4️⃣ Generate bus name
$bus_name = $voltage_level . "kV_" . $equipment_name . "_" . $next_section;

// 5️⃣ Insert new bus section
$stmt = $conn->prepare("
    INSERT INTO bus 
    (busbar_id, substation_id, voltage_level, section_no, bus_name)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "iiiss",
    $busbar_id,
    $substation_id,
    $voltage_level,
    $next_section,
    $bus_name
);
if($stmt->execute()){
    echo json_encode([
        'success'=>true,
        'message'=>"Bus section $next_section created"
    ]);
}else{
    echo json_encode(['success'=>false,'message'=>'Insert failed']);
}
?>