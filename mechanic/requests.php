<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('mechanic');
require_once __DIR__ . '/../config/database.php';

$uid     = (int)currentUserId();
$message = '';
$messageType = '';

// Handle resolve/update repair
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'resolve_repair') {
    $request_id   = (int)$_POST['request_id'];
    $notes        = trim(htmlspecialchars($_POST['repair_notes']));
    $cost         = (float)$_POST['repair_cost'];
    $new_status   = $_POST['new_status'];

    $resolved_at = $new_status === 'resolved' ? date('Y-m-d H:i:s') : null;

    if ($resolved_at) {
        $stmt = $conn->prepare("UPDATE maintenance_requests SET status=?, resolution_notes=?, repair_cost=?, resolved_at=? WHERE request_id=?");
        $stmt->bind_param("ssdsi", $new_status, $notes, $cost, $resolved_at, $request_id);
    } else {
        $stmt = $conn->prepare("UPDATE maintenance_requests SET status=?, resolution_notes=?, repair_cost=? WHERE request_id=?");
        $stmt->bind_param("ssdi", $new_status, $notes, $cost, $request_id);
    }

    if ($stmt->execute()) {
        $message     = 'Repair log updated successfully!';
        $messageType = 'success';
        // If resolved, set vehicle back to available
        if ($new_status === 'resolved') {
            $vidRow = $conn->query("SELECT vehicle_id FROM maintenance_requests WHERE request_id=$request_id")->fetch_assoc();
            if ($vidRow) {
                $conn->query("UPDATE vehicles SET status='available' WHERE vehicle_id=" . (int)$vidRow['vehicle_id']);
            }
        }
    } else {
        $message     = 'Error updating repair: ' . $conn->error;
        $messageType = 'danger';
    }
    $stmt->close();
}

// All requests assigned to this mechanic
$myRequests = $conn->query("
    SELECT mr.request_id, v.registration_no, v.make_model, mr.issue_description,
           mr.priority, mr.status, mr.created_at, mr.repair_cost
    FROM maintenance_requests mr
    JOIN vehicles v ON mr.vehicle_id = v.vehicle_id
    WHERE mr.assigned_mechanic_id = $uid
    ORDER BY mr.created_at DESC
");

// Open/in_progress requests for the update form dropdown
$openRequests = $conn->query("
    SELECT mr.request_id, v.registration_no, mr.issue_description
    FROM maintenance_requests mr
    JOIN vehicles v ON mr.vehicle_id = v.vehicle_id
    WHERE mr.assigned_mechanic_id = $uid AND mr.status IN ('open','in_progress')
    ORDER BY mr.created_at DESC
");

$pageTitle   = 'Service Requests';
$currentPage = 'requests.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Service Requests</h1>

    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType ?>" style="margin-bottom:20px;"><?= $message ?></div>
    <?php endif; ?>

    <div class="card">
      <div class="card-header">My Assigned Requests</div>
      <div style="margin-bottom:16px;">
        <input type="text" placeholder="Search..." data-search-table="requestsTable" style="width:280px;">
      </div>
      <div class="table-wrapper">
        <table id="requestsTable">
          <thead>
            <tr><th>Request ID</th><th>Vehicle</th><th>Make / Model</th><th>Issue</th><th>Priority</th><th>Date</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php
            $priorityColors = ['low'=>'#27ae60','medium'=>'#2980b9','high'=>'#e67e22','urgent'=>'#e74c3c'];
            $statusColors   = ['open'=>'#e74c3c','in_progress'=>'#e67e22','resolved'=>'#27ae60','cancelled'=>'#95a5a6'];
            if ($myRequests && $myRequests->num_rows > 0):
              while ($row = $myRequests->fetch_assoc()):
                $pc = $priorityColors[$row['priority']] ?? '#95a5a6';
                $sc = $statusColors[$row['status']] ?? '#95a5a6';
            ?>
            <tr>
              <td>MNT-<?= str_pad($row['request_id'], 3, '0', STR_PAD_LEFT) ?></td>
              <td><?= htmlspecialchars($row['registration_no']) ?></td>
              <td><?= htmlspecialchars($row['make_model'] ?? '-') ?></td>
              <td><?= htmlspecialchars($row['issue_description']) ?></td>
              <td><span class="badge" style="background-color:<?= $pc ?>;"><?= ucfirst($row['priority']) ?></span></td>
              <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
              <td><span class="badge" style="background-color:<?= $sc ?>;"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="7" style="color:#adb5bd;text-align:center;">No service requests assigned to you.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card" style="max-width:640px;margin:24px auto 0;padding:32px 40px;">
      <div class="card-header">Log / Update a Repair</div>
      <form id="repairForm" method="POST" action="" novalidate>
        <input type="hidden" name="form_type" value="resolve_repair">
        <div class="form-grid">
          <div class="form-group full">
            <label for="request-sel">Select Request *</label>
            <select id="request-sel" name="request_id" data-required data-err-id="err-request">
              <option value="">-- Select open request --</option>
              <?php if ($openRequests && $openRequests->num_rows > 0):
                while ($r = $openRequests->fetch_assoc()): ?>
                <option value="<?= $r['request_id'] ?>">
                  MNT-<?= str_pad($r['request_id'], 3, '0', STR_PAD_LEFT) ?> &mdash; <?= htmlspecialchars($r['registration_no']) ?> &mdash; <?= htmlspecialchars(substr($r['issue_description'], 0, 50)) ?>
                </option>
              <?php endwhile; else: ?>
                <option value="" disabled>No open requests assigned to you</option>
              <?php endif; ?>
            </select>
            <span class="error-msg" id="err-request"></span>
          </div>
          <div class="form-group full">
            <label for="repair-notes">Repair Notes *</label>
            <textarea id="repair-notes" name="repair_notes" rows="4" placeholder="Describe work done, parts replaced, etc." data-required data-err-id="err-notes"></textarea>
            <span class="error-msg" id="err-notes"></span>
          </div>
          <div class="form-group">
            <label for="repair-cost">Repair Cost (Rs.) *</label>
            <input type="number" id="repair-cost" name="repair_cost" placeholder="e.g. 4500" min="0" step="0.01" data-required data-err-id="err-cost">
            <span class="error-msg" id="err-cost"></span>
          </div>
          <div class="form-group">
            <label for="repair-status">New Status *</label>
            <select id="repair-status" name="new_status" data-required data-err-id="err-status">
              <option value="">-- Select status --</option>
              <option value="in_progress">In Progress</option>
              <option value="resolved">Resolved (marks vehicle available)</option>
            </select>
            <span class="error-msg" id="err-status"></span>
          </div>
        </div>
        <div style="margin-top:24px;">
          <button type="submit" class="btn btn-primary">Save Repair Log</button>
        </div>
      </form>
    </div>

  </main>

  <script>
    document.getElementById('repairForm').addEventListener('submit', function(e) {
      if (!validateForm('repairForm')) e.preventDefault();
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
