<?php
include 'db.php';

// Added 'data-table' class to match your CSS and Bootstrap classes for better look
echo '<table class="data-table table-hover table-bordered">'; 
echo '
<thead>
    <tr>
        <th>SN</th>
        <th>Line Name</th>
        <th>Length(KM)</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
</thead>
<tbody>
';

$sql = "
SELECT 
    l.line_id,
    e.equipment_name,
    l.length_km,
    e.status
FROM line l
JOIN equipment e ON e.equipment_id = l.line_id
ORDER BY l.line_id
";

$res = $conn->query($sql);
$sn = 1;

while ($row = $res->fetch_assoc()) {
    // We add a data-id attribute in case you want to use the "click to select" JS feature
    echo '<tr data-id="'.$row['line_id'].'">';
    echo '<td>'.$sn++.'</td>';
    echo '<td>'.htmlspecialchars($row['equipment_name']).'</td>';
    echo '<td>'.htmlspecialchars($row['length_km']).'</td>';
    
    // Optional: Add a badge for Status to make it look like a real dashboard
    $statusClass = ($row['status'] == 'IN_SERVICE') ? 'bg-success' : 'bg-secondary';
    echo '<td><span class="badge '.$statusClass.'">'.$row['status'].'</span></td>';
    
    echo '
    <td>
        <button class="btn-edit" 
            onclick="editLine('.$row['line_id'].',\''.addslashes(htmlspecialchars($row['length_km'])).'\')">
            Edit
        </button>
     </td>';
    echo '</tr>';
}

echo '</tbody></table>';
?>