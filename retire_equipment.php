<?php
header('Content-Type: application/json');
include 'db.php';

$equipment_id = intval($_POST['equipment_id'] ?? 0);

if(!$equipment_id){
    echo json_encode(['success'=>false,'message'=>'Invalid equipment ID']);
    exit;
}

// Check dependencies
$tables = [
    'transformer' => 'transformer_id',
    'incomer'     => 'incomer_id',
    'feeder'      => 'feeder_id',
    'line'        => ['from_equipment_id','to_equipment_id'],
    'busbar'      => 'busbar_id'
];

foreach($tables as $table => $cols){
    if(is_array($cols)){
        $placeholders = implode(" OR ", array_map(fn($c)=>"$c=$equipment_id",$cols));
        $res = $conn->query("SELECT 1 FROM $table WHERE $placeholders LIMIT 1");
    } else {
        $res = $conn->query("SELECT 1 FROM $table WHERE $cols=$equipment_id LIMIT 1");
    }
    if($res && $res->num_rows>0){
        echo json_encode(['success'=>false,'message'=>"Cannot retire: Equipment exists in $table"]);
        exit;
    }
}

// Retire equipment
$stmt = $conn->prepare("UPDATE equipment SET status='RETIRED' WHERE equipment_id=?");
$stmt->bind_param("i",$equipment_id);
if($stmt->execute()){
    echo json_encode(['success'=>true,'message'=>'Equipment retired successfully']);
} else {
    echo json_encode(['success'=>false,'message'=>'Database error']);
}