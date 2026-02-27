<?php
include 'db.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Grid Management Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .data-table { width:100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding:8px; text-align:center; border-bottom:1px solid #ddd; }
        .data-table th { background:#2c3e50; color:#fff; position:sticky; top:0; }
        .data-table tr:hover { background:#eaecef; }
        .selected { background:#ffeaa7 !important; }
        .btn-edit { background:#3498db; color:#fff; border:none; padding:5px 10px; border-radius:4px; cursor:pointer; }
        .btn-delete { background:#e74c3c; color:#fff; border:none; padding:5px 10px; border-radius:4px; cursor:pointer; }
        .panel-container { max-height:600px; max-width:1800px; overflow-y:auto; border:1px solid #aaa; padding:10px; }
    </style>
</head>
<body>

<div class="container mt-3">
    <h3>Grid Management Dashboard</h3>

    <!-- Top Menu Tabs -->
    <ul class="nav nav-pills mb-3" id="panelTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#equipment-panel">Equipment</button>
        </li>
         <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#substation-panel">Substation</button>
        </li>
         <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#line-panel">Line</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#busbar-panel">Busbar</button>
        </li>
         <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#transformer-panel">Transformer</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#bay-panel">Bay</button>
        </li>
         <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#terminal-panel">Connection Terminal</button>
        </li>
    </ul>

    <!-- Panels -->
    <div class="tab-content">
        <!-- Equipment Panel -->
        <div class="tab-pane fade show active" id="equipment-panel">
            <div class="panel-container">
                <h5>Add Equipment</h5>
                <form id="equipmentForm">
                    <div class="row mb-2">
                        <div class="col">
                            <select class="form-select" name="equipment_type" required>
                                <option value="">Select Type</option>
                                <option value="SUBSTATION">Substation</option>
                                <option value="TRANSFORMER">Transformer</option>
                                <option value="BUSBAR">Busbar</option>
                                <option value="LINE">Line</option>
                            </select>
                        </div>
                        <div class="col">
                            <input type="text" class="form-control" name="equipment_name" placeholder="Name" required>
                        </div>
                        <div class="col">
                            <input type="number" class="form-control" name="voltage_level" placeholder="Voltage kV" required>
                        </div>
                        <div class="col">
                            <button type="submit" class="btn btn-primary">Add</button>
                        </div>
                    </div>
                </form>
                <div id="equipmentTable">Loading...</div>
            </div>
        </div>
    
       <!-- Substation Panel -->
        <div class="tab-pane fade" id="substation-panel">
             <div class="panel-container">
             <h5>Add Substation</h5>
            <form id="substationForm">
                 <div class="row mb-2">
                 <div class="col">
                    <select class="form-select" name="equipment_id" required>
                        <option value="">Select Substation</option>
                        <?php
                        // Fetch only equipment of type SUBSTATION that are not assigned yet
                        $res = $conn->query("
                            SELECT e.equipment_id, e.equipment_name
                            FROM equipment e
                            LEFT JOIN substation s ON s.substation_id = e.equipment_id
                            WHERE e.equipment_type = 'SUBSTATION'
                            AND e.status = 'IN_SERVICE'
                            AND s.substation_id IS NULL
                            ORDER BY e.equipment_name
                        ");
                        while($row = $res->fetch_assoc()){
                            echo "<option value='{$row['equipment_id']}'>".htmlspecialchars($row['equipment_name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col">
                    <input type="text" class="form-control" name="location_name" placeholder="Location" required>
                </div>
                <div class="col">
                    <button type="submit" class="btn btn-primary">Add</button>
                </div>
            </div>
        </form>

        <!-- Substation Table -->
            <div id="substationTable">Loading...</div>
            </div>
     </div>
<!-- Busbar Panel -->
        <div class="tab-pane fade" id="busbar-panel">
             <div class="panel-container">
             <h5>Add Busbar Details</h5>
            <form id="busbarForm">
                 <div class="row mb-2">
                 <div class="col">
                    <select class="form-select" name="busbar_id" required>
                        <option value="">Select Busbar</option>
                        <?php
                       
                        $res = $conn->query("
                            SELECT equipment_id, equipment_name
                            FROM equipment
                             WHERE equipment_type = 'BUSBAR'
                            AND status = 'IN_SERVICE'
                              ORDER BY equipment_name
                        ");
                        while($row = $res->fetch_assoc()){
                            echo "<option value='{$row['equipment_id']}'>".htmlspecialchars($row['equipment_name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col">
                    <select class="form-select" name="substation_id" required>
                        <option value="">Select Substation</option>
                        <?php
                       
                        $res = $conn->query("
                            SELECT e.equipment_id, e.equipment_name
                            FROM equipment e
                            LEFT JOIN substation s ON s.substation_id = e.equipment_id
                            WHERE e.equipment_type = 'SUBSTATION'
                            AND e.status = 'IN_SERVICE'
                            ORDER BY e.equipment_name
                        ");
                        while($row = $res->fetch_assoc()){
                            echo "<option value='{$row['equipment_id']}'>".htmlspecialchars($row['equipment_name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col">
                    <button type="submit" class="btn btn-primary">Add</button>
                </div>
            </div>
        </form>

        <!-- Busbar Table -->
            <div id="busTable">Loading...</div>
            </div>
     </div>
<!-- line Panel -->
        <div class="tab-pane fade" id="line-panel">
             <div class="panel-container">
             <h5>Add Line Terminal</h5>
            <form id="lineForm">
                 <div class="row mb-2">
                 <div class="col">
                    <select class="form-select" name="equipment_id" required>
                        <option value="">Select Line</option>
                        <?php
                        // Fetch only equipment of type LINE that are not assigned yet
                        $res = $conn->query("
                            SELECT e.equipment_id, e.equipment_name
                            FROM equipment e
                            LEFT JOIN line l ON l.line_id = e.equipment_id
                            WHERE e.equipment_type = 'LINE'
                            AND e.status = 'IN_SERVICE'
                            AND l.line_id IS NULL
                            ORDER BY e.equipment_name
                        ");
                        while($row = $res->fetch_assoc()){
                            echo "<option value='{$row['equipment_id']}'>".htmlspecialchars($row['equipment_name'])."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col">
                    <input type="number" class="form-control" name="length_km" placeholder="Length in KM" step="any"  min="0" required>
                </div>
                <div class="col">
                    <button type="submit" class="btn btn-primary">Add</button>
                </div>
            </div>
        </form>

        <!-- LINE Table -->
            <div id="lineTable">Loading...</div>
            </div>
     </div>
</div>
<div class="toast-container position-fixed top-0 end-0 p-3">
  <div id="appToast" class="toast align-items-center text-bg-success border-0" role="alert">
    <div class="d-flex">
      <div class="toast-body" id="toastMsg"></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>
<!-- Edit Substation Modal (ONLY ONCE) -->
<div class="modal fade" id="editSubstation" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Substation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form id="editSubstationForm">
        <div class="modal-body">
          <input type="hidden" name="substation_id" id="edit_sub_id">
          <div class="mb-3">
            <label class="form-label">Location</label>
            <input type="text" class="form-control" name="location" id="edit_sub_location" required>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- Edit Line Modal (ONLY ONCE) -->
<div class="modal fade" id="editLine" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Line</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form id="editLineForm">
        <div class="modal-body">
          <input type="hidden" name="line_id" id="edit_line_id">
          <div class="mb-3">
            <label class="form-label">Length in KM</label>
            <input type="number" class="form-control" name="length_km" placeholder="Length in KM" step="any"  min="0" required>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
    
function showToast(message, type = 'success'){
    let toastEl = $('#appToast');
    toastEl.removeClass('text-bg-success text-bg-danger text-bg-warning')
           .addClass('text-bg-' + type);
    $('#toastMsg').text(message);
    new bootstrap.Toast(toastEl[0]).show();
}
function refreshSubstationDropdown() {
    $.get('fetch_available_substations.php', function(options){
        $('select[name="equipment_id"]').html(options);
    });
}
function refreshlineDropdown() {
    $.get('fetch_available_line.php', function(options){
        $('select[name="equipment_id"]').html(options);
    });
}

// Initial table loads
$('#equipmentTable').load('equipment_table.php');
$('#substationTable').load('substation_table.php');
$('#lineTable').load('line_table.php');
$('#busTable').load('bus_table.php');

// ================= EQUIPMENT =================
$('#equipmentForm').on('submit', function(e){
    e.preventDefault();
    $.post('add_equipment.php', $(this).serialize(), function(resp){
        showToast(resp.message, resp.success ? 'success' : 'danger');
        if(resp.success){
            $('#equipmentForm')[0].reset();
            $('#equipmentTable').load('equipment_table.php');
        }
    }, 'json');
      refreshSubstationDropdown();
            refreshlineDropdown();
});

// ================= SUBSTATION =================
$('#substationForm').on('submit', function(e){
    e.preventDefault();
    $.post('add_substation.php', $(this).serialize(), function(resp){
        showToast(resp.message, resp.success ? 'success' : 'danger');
        if(resp.success){
            $('#substationForm')[0].reset();
            $('#substationTable').load('substation_table.php');
        }
    }, 'json');
      refreshSubstationDropdown();
            refreshlineDropdown();
});

// ================= LINE =================
$('#lineForm').on('submit', function(e){
    e.preventDefault();
    $.post('add_line.php', $(this).serialize(), function(resp){
        showToast(resp.message, resp.success ? 'success' : 'danger');
        if(resp.success){
            $('#lineForm')[0].reset();
            $('#lineTable').load('line_table.php');
        }
    }, 'json');
      refreshSubstationDropdown();
            refreshlineDropdown();
});

// ================= BUS =================
$('#busbarForm').on('submit', function(e){
    e.preventDefault();
    $.post('add_bus.php', $(this).serialize(), function(resp){
        showToast(resp.message, resp.success ? 'success' : 'danger');
        if(resp.success){
            $('#busbarForm')[0].reset();
            $('#busTable').load('bus_table.php');
        }
    }, 'json');
});

// ================= STATUS CHANGE =================
$(document).on('change', '.status-toggle', function(){
    $.post('update_equipment_status.php', {
        equipment_id: $(this).data('id'),
        status: $(this).val()
    }, function(resp){
        if(resp.success){
            $('#equipmentTable').load('equipment_table.php');
        }
    }, 'json');
});

// ================= EDIT SUBSTATION =================
function editSubstation(id, location) {
    $('#edit_sub_id').val(id);
    $('#edit_sub_location').val(location);
    new bootstrap.Modal(document.getElementById('editSubstation')).show();
}

$(document).on('submit', '#editSubstationForm', function(e){
    e.preventDefault();
    $.post('edit_substation.php', $(this).serialize(), function(res){
        showToast(res.message, res.success ? 'success' : 'danger');
        if(res.success){
            bootstrap.Modal.getInstance(document.getElementById('editSubstation')).hide();
            $('#substationTable').load('substation_table.php');
        }
    }, 'json');
});

// ================= EDIT LINE =================
function editLine(id, length) {
    $('#edit_line_id').val(id);
    $('#edit_line_length').val(length);
    new bootstrap.Modal(document.getElementById('editLine')).show();
}

$(document).on('submit', '#editLineForm', function(e){
    e.preventDefault();
    $.post('edit_line.php', $(this).serialize(), function(res){
        showToast(res.message, res.success ? 'success' : 'danger');
        if(res.success){
            bootstrap.Modal.getInstance(document.getElementById('editLine')).hide();
            $('#lineTable').load('line_table.php');
        }
    }, 'json');
});
</script>
</body>
</html>