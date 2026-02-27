<?php
include 'db.php';

$res = $conn->query("
    SELECT e.equipment_id, e.equipment_name
    FROM equipment e
    LEFT JOIN substation s ON s.substation_id = e.equipment_id
    WHERE e.equipment_type = 'SUBSTATION'
      AND e.status = 'IN_SERVICE'
      AND s.substation_id IS NULL
    ORDER BY e.equipment_name
");

echo '<option value="">Select Substation</option>';
while ($row = $res->fetch_assoc()) {
    echo "<option value='{$row['equipment_id']}'>" .
         htmlspecialchars($row['equipment_name']) .
         "</option>";
}