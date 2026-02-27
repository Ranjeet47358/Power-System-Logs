<?php
include 'db.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Equipment Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/color/jquery.color-2.1.2.min.js"></script>
    <style>
        .data-table { width:100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding:8px; text-align:center; border-bottom:1px solid #ddd; }
        .data-table th { background:#2c3e50; color:#fff; position:sticky; top:0; z-index:2; }
        .data-table tr:hover { background:#eaecef; }

        .panel-container { max-height:600px; overflow-y:auto; border:1px solid #aaa; padding:10px; }
        .btn { padding:4px 8px; margin:2px; }
    </style>
</head>
<body>

<div class="container mt-3">
    <h3>Equipment Management</h3>

    <!-- Status Filter -->
    <div class="mb-3">
        <label>Status Filter: </label>
        <select id="statusFilter" class="form-select" style="width:200px; display:inline-block;">
            <option value="">All</option>
            <option value="IN_SERVICE">In Service</option>
            <option value="OUT_OF_SERVICE">Out of Service</option>
            <option value="RETIRED">Retired</option>
        </select>
    </div>

    <div class="panel-container">
        <table class="data-table table-hover table-bordered" id="equipmentTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Type</th>
                    <th>Name</th>
                    <th>Voltage Level</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
<?php
$query = "SELECT * FROM equipment ORDER BY equipment_type, status, equipment_name";
$res = $conn->query($query);
while($row = $res->fetch_assoc()){
    echo '<tr class="status-'.$row['status'].'">';
    echo '<td>'.$row['equipment_id'].'</td>';
    echo '<td>'.$row['equipment_type'].'</td>';
    echo '<td>'.$row['equipment_name'].'</td>';
    echo '<td>'.$row['voltage_level'].'</td>';
    $statusClass = ($row['status'] == 'IN_SERVICE') ? 'bg-success' : 'bg-secondary';
    echo '<td><span class="badge '.$statusClass.'">'.$row['status'].'</span></td>';
    echo '<td>';
    echo '<button class="btn btn-sm btn-primary btn-edit" 
                data-id="'.$row['equipment_id'].'">Edit</button>';
    echo '</td>';
    echo '</tr>';
}
?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="editForm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Equipment</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="equipment_id" id="equipment_id">
            <div class="mb-3">
                <label>Type</label>
                <select class="form-select" name="equipment_type" id="equipment_type" required>
                    <option value="SUBSTATION">Substation</option>
                    <option value="TRANSFORMER">Transformer</option>
                    <option value="INCOMER">Incomer</option>
                    <option value="FEEDER">Feeder</option>
                    <option value="BUSBAR">Busbar</option>
                    <option value="LINE">Line</option>
                </select>
            </div>
            <div class="mb-3">
                <label>Name</label>
                <input type="text" class="form-control" name="equipment_name" id="equipment_name" required>
            </div>
            <div class="mb-3">
                <label>Voltage Level</label>
                <input type="number" class="form-control" name="voltage_level" id="voltage_level" required>
            </div>
            <div class="mb-3">
                <label>Status</label>
                <select class="form-select" name="status" id="status" required>
                    <option value="IN_SERVICE">In Service</option>
                    <option value="OUT_OF_SERVICE">Out of Service</option>
                    <option value="RETIRED">Retired</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Save Changes</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/color/jquery.color-2.1.2.min.js"></script>
<script>
$(document).ready(function(){
    // --- Status Filter ---
    $('#statusFilter').on('change', function(){
        let val = $(this).val();
        if(val==''){
            $('#equipmentTable tbody tr').show();
        } else {
            $('#equipmentTable tbody tr').hide();
            $('#equipmentTable tbody tr.status-'+val).show();
        }
    });

    // --- Open Edit Modal ---
    $('.btn-edit').click(function(){
        let id = $(this).data('id');
        $.get('get_equipment.php', {id: id}, function(data){
            let eq = JSON.parse(data);
            $('#equipment_id').val(eq.equipment_id);
            $('#equipment_type').val(eq.equipment_type);
            $('#equipment_name').val(eq.equipment_name);
            $('#voltage_level').val(eq.voltage_level);
            $('#status').val(eq.status);
            new bootstrap.Modal(document.getElementById('editModal')).show();
        });
    });

    

    // --- Submit Edit Form ---
    $('#editForm').submit(function(e){
        e.preventDefault();
        let formData = $(this).serialize();
       $.post('update_equipment.php', formData, function(resp){

    if (!resp.success) {
        alert('Update failed: ' + (resp.error ?? 'Unknown error'));
        return;
    }

    let row = $('#equipmentTable tbody tr').filter(function(){
        return $(this).find('td:first').text().trim() == resp.equipment_id;
    });

    row.find('td:nth-child(2)').text(resp.equipment_type);
    row.find('td:nth-child(3)').text(resp.equipment_name);
    row.find('td:nth-child(4)').text(resp.voltage_level);
    row.find('td:nth-child(5)').text(resp.status);

    row.removeClass('status-IN_SERVICE status-OUT_OF_SERVICE status-RETIRED')
       .addClass('status-' + resp.status);
 refreshSubstationDropdown();
    // close modal ✅
    bootstrap.Modal.getInstance(
        document.getElementById('editModal')
    ).hide();

}, 'json');
    });
});
</script>
</body>
</html>