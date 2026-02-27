<?php
include 'db.php';

// Handle form submission (AJAX POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['equipment_name'] ?? '';
    $voltage = $_POST['voltage_level'] ?? 0;

    $response = ['success' => false, 'message' => ''];

    if ($name && $voltage) {
        $stmt = $conn->prepare("INSERT INTO equipment (equipment_type, equipment_name, voltage_level) VALUES ('SUBSTATION', ?, ?)");
        $stmt->bind_param('si', $name, $voltage);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Substation added successfully!';
        } else {
            $response['message'] = 'Database error: '.$stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Please provide name and voltage.';
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Fetch existing substations
$result = $conn->query("SELECT * FROM equipment WHERE equipment_type='SUBSTATION' ORDER BY equipment_id DESC");
?>

<!-- Only inner content; do NOT include a container div -->
<h5>Add Substation</h5>
<form id="substationForm" class="mb-3">
    <div class="row mb-2">
        <div class="col">
            <input type="text" name="equipment_name" class="form-control" placeholder="Substation Name" required>
        </div>
        <div class="col">
            <input type="number" name="voltage_level" class="form-control" placeholder="Voltage kV" required>
        </div>
        <div class="col">
            <button type="submit" class="btn btn-primary">Add</button>
        </div>
    </div>
</form>

<h5>Existing Substations</h5>
<table class="data-table table table-bordered table-hover">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Voltage kV</th>
        </tr>
    </thead>
    <tbody>
        <?php if($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['equipment_id'] ?></td>
                    <td><?= htmlspecialchars($row['equipment_name']) ?></td>
                    <td><?= $row['voltage_level'] ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="3">No substations found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<script>
$('#substationForm').off('submit').on('submit', function(e){
    e.preventDefault();
    $.post('substation_panel.php', $(this).serialize(), function(resp){
        alert(resp.message);
        if(resp.success){
            // reload only the inner content
            $('#substationContainer').load('substation_panel.php');
        }
    }, 'json');
});
</script>