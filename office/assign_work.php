<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('office');
require_once __DIR__ . '/../config/database.php';

// Safe column migrations for installs that haven't re-run setup.php
$conn->query("ALTER TABLE trips ADD COLUMN IF NOT EXISTS cargo_description TEXT NULL");
$conn->query("ALTER TABLE trips ADD COLUMN IF NOT EXISTS notes TEXT NULL");

$tripMessage  = '';
$maintMessage = '';

// Handle assign trip
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'trip') {
    $driver_id        = (int)$_POST['driver_id'];
    $vehicle_id       = (int)$_POST['vehicle_id'];
    $route_from       = trim(htmlspecialchars($_POST['route_from']));
    $route_to         = trim(htmlspecialchars($_POST['route_to']));
    $trip_date        = $_POST['trip_date'];
    $cargo_description = trim(htmlspecialchars($_POST['cargo'] ?? ''));
    $notes            = trim(htmlspecialchars($_POST['notes'] ?? ''));
    $assigned_by      = currentUserId();

    $stmt = $conn->prepare("INSERT INTO trips (driver_id, vehicle_id, route_from, route_to, cargo_description, notes, scheduled_date, assigned_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssssi", $driver_id, $vehicle_id, $route_from, $route_to, $cargo_description, $notes, $trip_date, $assigned_by);
    if ($stmt->execute()) {
        $new_trip_id = $conn->insert_id;
        $tripMessage = 'success';
        // Audit log
        $uid = $assigned_by;
        $det = "Trip TRP-" . str_pad($new_trip_id, 3, '0', STR_PAD_LEFT) . " assigned: $route_from to $route_to";
        $al  = $conn->prepare("INSERT INTO audit_log (user_id, action, target_type, target_id, detail) VALUES (?, 'trip_assigned', 'trip', ?, ?)");
        $al->bind_param("iis", $uid, $new_trip_id, $det);
        $al->execute(); $al->close();
    } else {
        $tripMessage = 'error';
    }
    $stmt->close();
}

// Handle assign maintenance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'maintenance') {
    $vehicle_id       = (int)$_POST['vehicle_id'];
    $mechanic_id      = (int)$_POST['mechanic_id'];
    $issue_description = trim(htmlspecialchars($_POST['issue_description']));
    $priority         = $_POST['priority'];
    $reported_by      = currentUserId();

    $stmt = $conn->prepare("INSERT INTO maintenance_requests (vehicle_id, reported_by, assigned_mechanic_id, issue_description, priority) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiss", $vehicle_id, $reported_by, $mechanic_id, $issue_description, $priority);
    if ($stmt->execute()) {
        $new_req_id   = $conn->insert_id;
        $maintMessage = 'success';
        // Mark vehicle as maintenance
        $conn->query("UPDATE vehicles SET status='maintenance' WHERE vehicle_id=$vehicle_id");
        // Audit log
        $uid = $reported_by;
        $det = "Maintenance request MNT-" . str_pad($new_req_id, 3, '0', STR_PAD_LEFT) . " assigned (priority: $priority)";
        $al  = $conn->prepare("INSERT INTO audit_log (user_id, action, target_type, target_id, detail) VALUES (?, 'maintenance_assigned', 'vehicle', ?, ?)");
        $al->bind_param("iis", $uid, $vehicle_id, $det);
        $al->execute(); $al->close();
    } else {
        $maintMessage = 'error';
    }
    $stmt->close();
}

$drivers     = $conn->query("SELECT user_id, name FROM users WHERE role='driver' AND status='active'");
$vehicles    = $conn->query("SELECT vehicle_id, registration_no, vehicle_type FROM vehicles WHERE status='available'");
$allVehicles = $conn->query("SELECT vehicle_id, registration_no, vehicle_type FROM vehicles ORDER BY registration_no ASC");
$mechanics   = $conn->query("SELECT user_id, name FROM users WHERE role='mechanic' AND status='active'");

$pageTitle   = 'Assign Work';
$currentPage = 'assign_work.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '
.choice-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:8px;}
.choice-card{background:#fff;border-top:4px solid #17a589;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.1);padding:40px 32px;cursor:pointer;transition:transform .18s,box-shadow .18s;min-height:200px;display:flex;flex-direction:column;justify-content:center;}
.choice-card:hover{transform:translateY(-5px);box-shadow:0 8px 24px rgba(0,0,0,.15);}
.choice-card h2{font-size:22px;font-weight:700;color:#0d1b2a;margin-bottom:10px;}
.choice-card p{font-size:14px;color:#6c757d;line-height:1.6;margin-bottom:20px;}
.choice-card .choice-cta{font-size:13px;font-weight:600;color:#17a589;}
.back-row{display:flex;align-items:center;gap:16px;margin-bottom:20px;}
.back-row h2{font-size:20px;font-weight:700;color:#0d1b2a;}
@media(max-width:640px){.choice-grid{grid-template-columns:1fr;}}
';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Assign Work</h1>

    <!-- SELECTION VIEW -->
    <div id="selection-view">
      <p style="color:#6c757d;margin-bottom:24px;font-size:14px;">Select what you want to assign:</p>
      <div class="choice-grid">
        <div class="choice-card" onclick="showView('trip-form-view')">
          <h2>Assign Trip</h2>
          <p>Assign a driver and vehicle to a route. Set the departure date, cargo details, and any special instructions.</p>
          <span class="choice-cta">Click to assign a trip &rarr;</span>
        </div>
        <div class="choice-card" onclick="showView('maint-form-view')">
          <h2>Assign Maintenance</h2>
          <p>Submit a vehicle for servicing. Set the priority level and assign the job to an available mechanic.</p>
          <span class="choice-cta">Click to assign maintenance &rarr;</span>
        </div>
      </div>
    </div>

    <!-- TRIP FORM VIEW -->
    <div id="trip-form-view" style="display:none;">
      <div class="back-row">
        <button class="btn btn-secondary" onclick="showView('selection-view')">&larr; Back</button>
        <h2>Assign Trip</h2>
      </div>
      <div class="card" style="max-width:680px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">New Trip Assignment</div>
        <?php if ($tripMessage === 'success'): ?>
          <div class="alert alert-success">Trip assigned successfully!</div>
        <?php elseif ($tripMessage === 'error'): ?>
          <div class="alert alert-danger">Failed to assign trip. Please try again.</div>
        <?php endif; ?>
        <form id="assignTripForm" method="POST" action="" novalidate>
          <input type="hidden" name="form_type" value="trip">
          <div class="form-grid">
            <div class="form-group">
              <label for="driver">Assign Driver *</label>
              <select id="driver" name="driver_id" data-required data-err-id="err-driver">
                <option value="">-- Select driver --</option>
                <?php $drivers->data_seek(0); while ($d = $drivers->fetch_assoc()): ?>
                  <option value="<?= $d['user_id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                <?php endwhile; ?>
              </select>
              <span class="error-msg" id="err-driver"></span>
            </div>
            <div class="form-group">
              <label for="vehicle">Assign Vehicle *</label>
              <select id="vehicle" name="vehicle_id" data-required data-err-id="err-vehicle">
                <option value="">-- Select vehicle --</option>
                <?php $vehicles->data_seek(0); while ($v = $vehicles->fetch_assoc()): ?>
                  <option value="<?= $v['vehicle_id'] ?>"><?= htmlspecialchars($v['registration_no']) ?> (<?= ucfirst($v['vehicle_type']) ?>)</option>
                <?php endwhile; ?>
              </select>
              <span class="error-msg" id="err-vehicle"></span>
            </div>
            <div class="form-group">
              <label for="route-from">Route From *</label>
              <input type="text" id="route-from" name="route_from" placeholder="e.g. Mumbai" data-required data-err-id="err-from">
              <span class="error-msg" id="err-from"></span>
            </div>
            <div class="form-group">
              <label for="route-to">Route To *</label>
              <input type="text" id="route-to" name="route_to" placeholder="e.g. Pune" data-required data-err-id="err-to">
              <span class="error-msg" id="err-to"></span>
            </div>
            <div class="form-group">
              <label for="trip-date">Trip Date *</label>
              <input type="date" id="trip-date" name="trip_date" data-required data-err-id="err-date">
              <span class="error-msg" id="err-date"></span>
            </div>
            <div class="form-group">
              <label for="cargo">Cargo Description</label>
              <input type="text" id="cargo" name="cargo" placeholder="e.g. Industrial equipment">
            </div>
            <div class="form-group full">
              <label for="notes">Additional Notes</label>
              <textarea id="notes" name="notes" placeholder="Any special instructions..."></textarea>
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Assign Trip</button>
            <button type="button" class="btn btn-secondary" onclick="showView('selection-view')">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- MAINTENANCE FORM VIEW -->
    <div id="maint-form-view" style="display:none;">
      <div class="back-row">
        <button class="btn btn-secondary" onclick="showView('selection-view')">&larr; Back</button>
        <h2>Assign Maintenance</h2>
      </div>
      <div class="card" style="max-width:640px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">New Maintenance Request</div>
        <?php if ($maintMessage === 'success'): ?>
          <div class="alert alert-success">Maintenance request submitted successfully!</div>
        <?php elseif ($maintMessage === 'error'): ?>
          <div class="alert alert-danger">Failed to submit request. Please try again.</div>
        <?php endif; ?>
        <form id="maintForm" method="POST" action="" novalidate>
          <input type="hidden" name="form_type" value="maintenance">
          <div class="form-grid">
            <div class="form-group full">
              <label for="maint-vehicle">Vehicle *</label>
              <select id="maint-vehicle" name="vehicle_id" data-required data-err-id="err-mvehicle">
                <option value="">-- Select vehicle --</option>
                <?php while ($v = $allVehicles->fetch_assoc()): ?>
                  <option value="<?= $v['vehicle_id'] ?>"><?= htmlspecialchars($v['registration_no']) ?> (<?= ucfirst($v['vehicle_type']) ?>)</option>
                <?php endwhile; ?>
              </select>
              <span class="error-msg" id="err-mvehicle"></span>
            </div>
            <div class="form-group full">
              <label for="issue-desc">Issue Description *</label>
              <textarea id="issue-desc" name="issue_description" placeholder="Describe the issue or service needed..." rows="4" data-required data-err-id="err-issue"></textarea>
              <span class="error-msg" id="err-issue"></span>
            </div>
            <div class="form-group">
              <label for="priority">Priority *</label>
              <select id="priority" name="priority" data-required data-err-id="err-priority">
                <option value="">-- Select priority --</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
              </select>
              <span class="error-msg" id="err-priority"></span>
            </div>
            <div class="form-group">
              <label for="mechanic">Assign to Mechanic *</label>
              <select id="mechanic" name="mechanic_id" data-required data-err-id="err-mechanic">
                <option value="">-- Select mechanic --</option>
                <?php while ($m = $mechanics->fetch_assoc()): ?>
                  <option value="<?= $m['user_id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                <?php endwhile; ?>
              </select>
              <span class="error-msg" id="err-mechanic"></span>
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Submit Request</button>
            <button type="button" class="btn btn-secondary" onclick="showView('selection-view')">Cancel</button>
          </div>
        </form>
      </div>
    </div>

  </main>

  <script>
    function showView(id) {
      ['selection-view','trip-form-view','maint-form-view'].forEach(function(v) {
        document.getElementById(v).style.display = (v === id) ? 'block' : 'none';
      });
    }
    (function() {
      var map = {'#trip':'trip-form-view','#maintenance':'maint-form-view'};
      var t = map[window.location.hash];
      if (t) showView(t);
    })();
    <?php if ($tripMessage): ?>
    document.addEventListener('DOMContentLoaded', function(){ showView('trip-form-view'); });
    <?php elseif ($maintMessage): ?>
    document.addEventListener('DOMContentLoaded', function(){ showView('maint-form-view'); });
    <?php endif; ?>
    document.getElementById('assignTripForm').addEventListener('submit', function(e) {
      if (!validateForm('assignTripForm')) e.preventDefault();
    });
    document.getElementById('maintForm').addEventListener('submit', function(e) {
      if (!validateForm('maintForm')) e.preventDefault();
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
