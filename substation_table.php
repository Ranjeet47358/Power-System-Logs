<?php
include 'db.php';

// Added 'data-table' class to match your CSS and Bootstrap classes for better look
echo '<table class="data-table table-hover table-bordered">'; 
echo '
<thead>
    <tr>
        <th>SN</th>
        <th>Substation Name</th>
        <th>Location</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
</thead>
<tbody>
';

$sql = "
SELECT 
    s.substation_id,
    e.equipment_name,
    s.location,
    e.status
FROM substation s
JOIN equipment e ON e.equipment_id = s.substation_id
ORDER BY s.substation_id
";

$res = $conn->query($sql);
$sn = 1;

while ($row = $res->fetch_assoc()) {
    // We add a data-id attribute in case you want to use the "click to select" JS feature
    echo '<tr data-id="'.$row['substation_id'].'">';
    echo '<td>'.$sn++.'</td>';
    echo '<td>'.htmlspecialchars($row['equipment_name']).'</td>';
    echo '<td>'.htmlspecialchars($row['location']).'</td>';
    
    // Optional: Add a badge for Status to make it look like a real dashboard
    $statusClass = ($row['status'] == 'IN_SERVICE') ? 'bg-success' : 'bg-secondary';
    echo '<td><span class="badge '.$statusClass.'">'.$row['status'].'</span></td>';
    
    echo '
    <td>
        <button class="btn-edit" 
            onclick="editSubstation('.$row['substation_id'].',\''.addslashes(htmlspecialchars($row['location'])).'\')">
            Edit
        </button>
     </td>';
    echo '</tr>';
}

echo '</tbody></table>';
?>