<?php
include 'db.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if (!isset($_POST['equipment_id'], $_POST['location_name'])) {
    $response['message'] = 'Invalid input.';
    echo json_encode($response);
    exit;
}

$equipment_id = (int)$_POST['equipment_id'];
$location = trim($_POST['location_name']);

/* Validate equipment */
$check = $conn->prepare("
    SELECT 1
    FROM equipment e
    LEFT JOIN substation s ON s.substation_id = e.equipment_id
    WHERE e.equipment_id = ?
      AND e.equipment_type = 'SUBSTATION'
      AND e.status = 'IN_SERVICE'
      AND s.substation_id IS NULL
");
$check->bind_param("i", $equipment_id);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Substation already exists or is out of service.'
    ]);
    exit;
}
$check->close();

/* Insert */
$stmt = $conn->prepare("
    INSERT INTO substation (substation_id, location)
    VALUES (?, ?)
");
$stmt->bind_param("is", $equipment_id, $location);

if ($stmt->execute()) {

    /* Reload dropdown options */
    $res = $conn->query("
        SELECT e.equipment_id, e.equipment_name
        FROM equipment e
        LEFT JOIN substation s ON s.substation_id = e.equipment_id
        WHERE e.equipment_type = 'SUBSTATION'
          AND e.status = 'IN_SERVICE'
          AND s.substation_id IS NULL
        ORDER BY e.equipment_name
    ");

    $options = '<option value="">Select Substation</option>';
    while ($row = $res->fetch_assoc()) {
        $options .= "<option value='{$row['equipment_id']}'>" .
                    htmlspecialchars($row['equipment_name']) .
                    "</option>";
    }

    echo json_encode([
        'success' => true,
        'message' => 'Substation added successfully.',
        'options' => $options
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}