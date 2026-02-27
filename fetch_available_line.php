<?php
include 'db.php';

$res = $conn->query("
    SELECT e.equipment_id, e.equipment_name
    FROM equipment e
    LEFT JOIN line l ON l.line_id = e.equipment_id
    WHERE e.equipment_type = 'LINE'
      AND e.status = 'IN_SERVICE'
      AND l.line_id IS NULL
    ORDER BY e.equipment_name
");

echo '<option value="">Select Line</option>';

while ($row = $res->fetch_assoc()) {
    echo "<option value='{$row['equipment_id']}'>" .
         htmlspecialchars($row['equipment_name']) .
         "</option>";
}