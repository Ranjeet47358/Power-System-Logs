<?php
include 'db.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if (!isset($_POST['equipment_id'], $_POST['length_km'])) {
    $response['message'] = 'Invalid input.';
    echo json_encode($response);
    exit;
}

$equipment_id = (int)$_POST['equipment_id'];
$length_km = trim($_POST['length_km']);

/* Validate equipment */
$check = $conn->prepare("
    SELECT 1
    FROM equipment e
    LEFT JOIN line l ON l.line_id = e.equipment_id
    WHERE e.equipment_id = ?
      AND e.equipment_type = 'LINE'
      AND e.status = 'IN_SERVICE'
      AND l.line_id IS NULL
");
$check->bind_param("i", $equipment_id);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Line already exists or is out of service.'
    ]);
    exit;
}
$check->close();

/* Insert */
$stmt = $conn->prepare("
    INSERT INTO line (line_id, length_km)
    VALUES (?, ?)
");
$stmt->bind_param("is", $equipment_id, $length_km);

if ($stmt->execute()) {

    /* Reload dropdown options */
    $res = $conn->query("
        SELECT e.equipment_id, e.equipment_name
        FROM equipment e
        LEFT JOIN line l ON l.line_id = e.equipment_id
        WHERE e.equipment_type = 'LINE'
          AND e.status = 'IN_SERVICE'
          AND l.line_id IS NULL
        ORDER BY e.equipment_name
    ");

    $options = '<option value="">Select Line</option>';
    while ($row = $res->fetch_assoc()) {
        $options .= "<option value='{$row['equipment_id']}'>" .
                    htmlspecialchars($row['equipment_name']) .
                    "</option>";
    }

    echo json_encode([
        'success' => true,
        'message' => 'Line added successfully.',
        'options' => $options
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}