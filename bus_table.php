<?php
include 'db.php';

echo '<table class="data-table table-hover table-bordered">'; 
echo '
<thead>
    <tr>
        <th>SN</th>
        <th>Bus Section Name</th>
        <th>Busbar Name</th>
        <th>Substation</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
</thead>
<tbody>
';

$sql = "
SELECT 
    b.bus_id,
    b.bus_name,
    eb.equipment_name AS busbar_name,
    es.equipment_name AS substation_name,
    b.section_no,
    b.status
FROM bus b
JOIN equipment eb 
    ON eb.equipment_id = b.busbar_id
JOIN equipment es 
    ON es.equipment_id = b.substation_id
ORDER BY b.bus_id
";

$res = $conn->query($sql);
$sn = 1;

while ($row = $res->fetch_assoc()) {

    echo '<tr data-id="'.$row['bus_id'].'">';
    echo '<td>'.$sn++.'</td>';

    // Full generated name (66kV_SSBB_A)
    echo '<td>'.htmlspecialchars($row['bus_name']).'</td>';

    // Busbar equipment name only (SSBB)
    echo '<td>'.htmlspecialchars($row['busbar_name']).'</td>';

    // Substation equipment name
    echo '<td>'.htmlspecialchars($row['substation_name']).'</td>';

    $statusClass = ($row['status'] == 'ENERGIZED') 
        ? 'bg-success' 
        : 'bg-secondary';

    echo '<td>
            <span class="badge '.$statusClass.'">
                '.$row['status'].'
            </span>
          </td>';

    echo '
    <td>
        <button class="btn-edit" 
            onclick="editBus('.$row['bus_id'].')">
            Edit
        </button>
    </td>';

    echo '</tr>';
}

echo '</tbody></table>';
?>