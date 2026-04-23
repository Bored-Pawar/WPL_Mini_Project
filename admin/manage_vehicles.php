<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';

// Safe migration for existing installs that predate make_model column
$conn->query("ALTER TABLE vehicles ADD COLUMN IF NOT EXISTS make_model VARCHAR(100) DEFAULT NULL");

$message     = '';
$messageType = '';

// Helper to write audit log
function logAction($conn, $action, $target_type, $target_id, $detail) {
    $uid  = currentUserId();
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, target_type, target_id, detail) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issis", $uid, $action, $target_type, $target_id, $detail);
    $stmt->execute();
    $stmt->close();
}

// Fetch vehicle for editing
$editVehicle = null;
if (isset($_GET['edit_vehicle'])) {
    $edit_id = (int)$_GET['edit_vehicle'];
    $estmt   = $conn->prepare("SELECT vehicle_id, registration_no, vehicle_type, make_model, status FROM vehicles WHERE vehicle_id = ?");
    $estmt->bind_param("i", $edit_id);
    $estmt->execute();
    $editVehicle = $estmt->get_result()->fetch_assoc();
    $estmt->close();
}

// Handle edit vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'edit_vehicle') {
    $edit_id      = (int)$_POST['edit_vehicle_id'];
    $reg_no       = trim(htmlspecialchars($_POST['reg_no']));
    $vehicle_type = $_POST['vehicle_type'];
    $make_model   = trim(htmlspecialchars($_POST['make_model'] ?? ''));
    $status       = $_POST['status'];

    $stmt = $conn->prepare("UPDATE vehicles SET registration_no=?, vehicle_type=?, make_model=?, status=? WHERE vehicle_id=?");
    $stmt->bind_param("ssssi", $reg_no, $vehicle_type, $make_model, $status, $edit_id);

    if ($stmt->execute()) {
        $message     = 'Vehicle "' . htmlspecialchars($reg_no) . '" updated successfully!';
        $messageType = 'success';
        logAction($conn, 'vehicle_updated', 'vehicle', $edit_id, "Updated vehicle $reg_no");
        $editVehicle = null;
    } else {
        $message     = ($conn->errno === 1062) ? 'Registration number already exists.' : 'Error updating vehicle: ' . $conn->error;
        $messageType = 'danger';
    }
    $stmt->close();
}

// Handle delete
if (isset($_GET['delete_vehicle'])) {
    $del_id = (int)$_GET['delete_vehicle'];
    // Get reg_no for log before deleting
    $regRow = $conn->query("SELECT registration_no FROM vehicles WHERE vehicle_id=$del_id")->fetch_assoc();
    $stmt   = $conn->prepare("DELETE FROM vehicles WHERE vehicle_id = ?");
    $stmt->bind_param("i", $del_id);
    if ($stmt->execute() && $conn->affected_rows > 0) {
        $message     = 'Vehicle deleted successfully.';
        $messageType = 'success';
        if ($regRow) logAction($conn, 'vehicle_deleted', 'vehicle', $del_id, "Deleted vehicle " . $regRow['registration_no']);
    } else {
        $message     = 'Cannot delete this vehicle — it has associated trip records.';
        $messageType = 'danger';
    }
    $stmt->close();
}

// Handle add vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'add_vehicle') {
    $reg_no       = trim(htmlspecialchars($_POST['reg_no']));
    $vehicle_type = $_POST['vehicle_type'];
    $status       = $_POST['status'];
    $make_model   = trim(htmlspecialchars($_POST['make_model'] ?? ''));

    $stmt = $conn->prepare("INSERT INTO vehicles (registration_no, vehicle_type, status, make_model) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $reg_no, $vehicle_type, $status, $make_model);

    if ($stmt->execute()) {
        $new_id      = $conn->insert_id;
        $message     = 'Vehicle "' . htmlspecialchars($reg_no) . '" added successfully!';
        $messageType = 'success';
        logAction($conn, 'vehicle_added', 'vehicle', $new_id, "Added vehicle $reg_no ($vehicle_type)");
    } else {
        $message     = ($conn->errno === 1062) ? 'Registration number already exists.' : 'Error adding vehicle: ' . $conn->error;
        $messageType = 'danger';
    }
    $stmt->close();
}

$totalCount = $conn->query("SELECT COUNT(*) as c FROM vehicles")->fetch_assoc()['c'];
$vehicles   = $conn->query("SELECT vehicle_id, registration_no, vehicle_type, make_model, status FROM vehicles ORDER BY vehicle_id ASC");

$pageTitle   = 'Manage Vehicles';
$currentPage = 'manage_vehicles.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '
.tab-nav{display:flex;gap:0;margin-bottom:28px;border-bottom:2px solid #dee2e6;}
.tab-btn{padding:10px 28px;font-size:14px;font-weight:600;color:#6c757d;background:none;border:none;cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-2px;transition:color .15s,border-color .15s;}
.tab-btn.active{color:#17a589;border-bottom-color:#17a589;}
.tab-btn:hover:not(.active){color:#0d1b2a;}
.tab-pane{display:none;}
.tab-pane.active{display:block;}
#tab-edit{display:none;}
';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Manage Vehicles <span><?= $totalCount ?> total</span></h1>

    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType ?>" style="margin-bottom:20px;"><?= $message ?></div>
    <?php endif; ?>

    <div class="tab-nav">
      <button class="tab-btn" id="tab-add"  onclick="showTab('add')">Add Vehicle</button>
      <button class="tab-btn" id="tab-list" onclick="showTab('list')">All Vehicles</button>
      <button class="tab-btn" id="tab-edit" onclick="showTab('edit')">Edit Vehicle</button>
    </div>

    <!-- ADD VEHICLE TAB -->
    <div id="pane-add" class="tab-pane">
      <div class="card" style="max-width:620px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">Vehicle Registration Form</div>
        <form id="addVehicleForm" method="POST" action="" novalidate>
          <input type="hidden" name="form_type" value="add_vehicle">
          <div class="form-grid">
            <div class="form-group">
              <label for="reg-no">Registration No. *</label>
              <input type="text" id="reg-no" name="reg_no" placeholder="e.g. MH-12-AB-1234"
                     data-required data-err-id="err-reg">
              <span class="error-msg" id="err-reg"></span>
            </div>
            <div class="form-group">
              <label for="veh-type">Vehicle Type *</label>
              <select id="veh-type" name="vehicle_type" data-required data-err-id="err-type">
                <option value="">-- Select type --</option>
                <option value="truck">Truck</option>
                <option value="van">Van</option>
                <option value="trailer">Trailer</option>
              </select>
              <span class="error-msg" id="err-type"></span>
            </div>
            <div class="form-group">
              <label for="veh-status">Status *</label>
              <select id="veh-status" name="status" data-required data-err-id="err-status">
                <option value="">-- Select status --</option>
                <option value="available">Available</option>
                <option value="in_transit">In Transit</option>
                <option value="maintenance">Maintenance</option>
              </select>
              <span class="error-msg" id="err-status"></span>
            </div>
            <div class="form-group">
              <label for="make-model">Make / Model</label>
              <input type="text" id="make-model" name="make_model" placeholder="e.g. Tata LPT 1109">
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Add Vehicle</button>
            <button type="button" class="btn btn-secondary" onclick="showTab('list')">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- EDIT VEHICLE TAB -->
    <div id="pane-edit" class="tab-pane">
      <div class="card" style="max-width:620px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">Edit Vehicle</div>
        <?php if ($editVehicle): ?>
        <form id="editVehicleForm" method="POST" action="" novalidate>
          <input type="hidden" name="form_type" value="edit_vehicle">
          <input type="hidden" name="edit_vehicle_id" value="<?= $editVehicle['vehicle_id'] ?>">
          <div class="form-grid">
            <div class="form-group">
              <label for="edit-reg-no">Registration No. *</label>
              <input type="text" id="edit-reg-no" name="reg_no"
                     value="<?= htmlspecialchars($editVehicle['registration_no']) ?>"
                     data-required data-err-id="err-edit-reg">
              <span class="error-msg" id="err-edit-reg"></span>
            </div>
            <div class="form-group">
              <label for="edit-veh-type">Vehicle Type *</label>
              <select id="edit-veh-type" name="vehicle_type" data-required data-err-id="err-edit-type">
                <option value="">-- Select type --</option>
                <option value="truck"   <?= $editVehicle['vehicle_type']==='truck'   ? 'selected' : '' ?>>Truck</option>
                <option value="van"     <?= $editVehicle['vehicle_type']==='van'     ? 'selected' : '' ?>>Van</option>
                <option value="trailer" <?= $editVehicle['vehicle_type']==='trailer' ? 'selected' : '' ?>>Trailer</option>
              </select>
              <span class="error-msg" id="err-edit-type"></span>
            </div>
            <div class="form-group">
              <label for="edit-veh-status">Status *</label>
              <select id="edit-veh-status" name="status">
                <option value="available"  <?= $editVehicle['status']==='available'  ? 'selected' : '' ?>>Available</option>
                <option value="in_transit" <?= $editVehicle['status']==='in_transit' ? 'selected' : '' ?>>In Transit</option>
                <option value="maintenance"<?= $editVehicle['status']==='maintenance'? 'selected' : '' ?>>Maintenance</option>
              </select>
            </div>
            <div class="form-group">
              <label for="edit-make-model">Make / Model</label>
              <input type="text" id="edit-make-model" name="make_model"
                     value="<?= htmlspecialchars($editVehicle['make_model'] ?? '') ?>"
                     placeholder="e.g. Tata LPT 1109">
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="manage_vehicles.php#list" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
        <?php else: ?>
          <p style="color:#6c757d;margin-top:16px;">No vehicle selected. Click <strong>Edit</strong> next to a vehicle in the All Vehicles tab.</p>
          <a href="#list" class="btn btn-secondary" onclick="showTab('list');return false;" style="margin-top:16px;">Go to All Vehicles</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- ALL VEHICLES TAB -->
    <div id="pane-list" class="tab-pane">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
          <input type="text" placeholder="Search..." data-search-table="vehiclesTable" style="width:280px;">
          <button class="btn btn-primary btn-sm" onclick="showTab('add')">+ Add Vehicle</button>
        </div>
        <div class="table-wrapper">
          <table id="vehiclesTable">
            <thead>
              <tr><th>#</th><th>Registration No.</th><th>Type</th><th>Make / Model</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
              <?php
              $statusColors = ['available'=>'#27ae60','in_transit'=>'#2980b9','maintenance'=>'#e67e22'];
              while ($row = $vehicles->fetch_assoc()):
                $color = $statusColors[$row['status']] ?? '#95a5a6';
              ?>
              <tr>
                <td><?= $row['vehicle_id'] ?></td>
                <td><?= htmlspecialchars($row['registration_no']) ?></td>
                <td><?= ucfirst($row['vehicle_type']) ?></td>
                <td><?= htmlspecialchars($row['make_model'] ?? '-') ?></td>
                <td>
                  <span class="badge" style="background-color:<?= $color ?>;">
                    <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
                  </span>
                </td>
                <td style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                  <a href="?edit_vehicle=<?= $row['vehicle_id'] ?>#edit"
                     class="btn btn-secondary btn-sm"
                     onclick="showEditTab()">
                    Edit
                  </a>
                  <a href="?delete_vehicle=<?= $row['vehicle_id'] ?>#list"
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Delete vehicle <?= htmlspecialchars(addslashes($row['registration_no'])) ?>? This cannot be undone.')">
                    Delete
                  </a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </main>

  <script>
    function showTab(name) {
      document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.remove('active'); });
      document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
      document.getElementById('pane-' + name).classList.add('active');
      document.getElementById('tab-' + name).classList.add('active');
    }
    function showEditTab() {
      document.getElementById('tab-edit').style.display = 'inline-block';
    }
    (function() {
      var hash = window.location.hash;
      <?php if (isset($_GET['edit_vehicle']) && $editVehicle): ?>
        document.getElementById('tab-edit').style.display = 'inline-block';
        showTab('edit');
      <?php elseif ($messageType === 'success' && strpos($message, 'updated') !== false): ?>
        showTab('list');
      <?php elseif ($messageType): ?>
        showTab('<?= isset($_GET['delete_vehicle']) ? 'list' : ($messageType === 'success' ? 'list' : 'add') ?>');
      <?php elseif (isset($_POST['form_type']) && $_POST['form_type'] === 'edit_vehicle'): ?>
        document.getElementById('tab-edit').style.display = 'inline-block';
        showTab('edit');
      <?php else: ?>
        showTab(hash === '#list' ? 'list' : (hash === '#edit' ? 'edit' : 'add'));
      <?php endif; ?>
    })();
    document.getElementById('addVehicleForm').addEventListener('submit', function(e) {
      if (!validateForm('addVehicleForm')) e.preventDefault();
    });
    var editForm = document.getElementById('editVehicleForm');
    if (editForm) {
      editForm.addEventListener('submit', function(e) {
        if (!validateForm('editVehicleForm')) e.preventDefault();
      });
    }
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
