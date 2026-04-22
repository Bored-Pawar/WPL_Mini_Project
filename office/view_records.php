<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('office');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'View Records';
$currentPage = 'view_records.php';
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
tbody tr[data-clickable]{cursor:pointer;}
tbody tr[data-clickable]:hover td{background-color:#f0faf8;}
tbody tr.row-selected td{background-color:#e8f8f5 !important;outline:2px solid #17a589;}
.detail-panel{background:#fff;border-left:4px solid #17a589;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.08);padding:20px 24px;margin-top:16px;}
.detail-panel .dp-title{font-size:13px;font-weight:700;color:#17a589;text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;}
.detail-panel .dp-close{background:none;border:none;font-size:18px;color:#adb5bd;cursor:pointer;line-height:1;}
.detail-panel .dp-close:hover{color:#e74c3c;}
.detail-panel .dp-row{display:flex;gap:12px;margin-bottom:10px;font-size:14px;}
.detail-panel .dp-label{min-width:130px;font-weight:600;color:#6c757d;}
.detail-panel .dp-value{color:#212529;flex:1;white-space:pre-wrap;}
.detail-panel .dp-empty{color:#adb5bd;font-style:italic;}
.dp-hint{font-size:12px;color:#adb5bd;margin-top:10px;text-align:center;}
';

$allTrips = $conn->query("
    SELECT t.trip_id, u.name as driver_name, v.registration_no,
           t.route_from, t.route_to, t.scheduled_date, t.status,
           t.cargo_description, t.notes
    FROM trips t
    JOIN users u ON t.driver_id = u.user_id
    JOIN vehicles v ON t.vehicle_id = v.vehicle_id
    ORDER BY t.scheduled_date DESC
");

$allMaint = $conn->query("
    SELECT mr.request_id, v.registration_no, mr.issue_description,
           mr.priority, u.name AS mechanic_name, mr.created_at, mr.status,
           mr.resolution_notes
    FROM maintenance_requests mr
    JOIN vehicles v ON mr.vehicle_id = v.vehicle_id
    LEFT JOIN users u ON mr.assigned_mechanic_id = u.user_id
    ORDER BY mr.created_at DESC
");

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">View Records</h1>

    <!-- SELECTION VIEW -->
    <div id="selection-view">
      <p style="color:#6c757d;margin-bottom:24px;font-size:14px;">Select which records you want to view:</p>
      <div class="choice-grid">
        <div class="choice-card" onclick="showView('trips-view')">
          <h2>View Trips</h2>
          <p>Browse all trip assignments — filter by driver, route, date, or status. Track completed, in-progress, and delayed trips.</p>
          <span class="choice-cta">Click to view trips &rarr;</span>
        </div>
        <div class="choice-card" onclick="showView('maint-view')">
          <h2>View Maintenance</h2>
          <p>Browse all maintenance requests — filter by vehicle, priority, or mechanic. Track service status across the fleet.</p>
          <span class="choice-cta">Click to view maintenance &rarr;</span>
        </div>
      </div>
    </div>

    <!-- TRIPS TABLE -->
    <div id="trips-view" style="display:none;">
      <div class="back-row">
        <button class="btn btn-secondary" onclick="showView('selection-view')">&larr; Back</button>
        <h2>All Trips</h2>
      </div>
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
          <input type="text" placeholder="Search..." data-search-table="tripsTable" style="width:280px;">
          <a href="/WPL/logistics-portal/office/assign_work.php#trip" class="btn btn-primary btn-sm">+ Assign Trip</a>
        </div>
        <div class="table-wrapper">
          <table id="tripsTable">
            <thead><tr><th>Trip ID</th><th>Driver</th><th>Vehicle</th><th>From</th><th>To</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
              <?php
              $statusColors = ['assigned'=>'#f39c12','in_progress'=>'#2980b9','completed'=>'#27ae60','cancelled'=>'#e74c3c'];
              while ($row = $allTrips->fetch_assoc()):
                $color = $statusColors[$row['status']] ?? '#95a5a6';
                $cargo = $row['cargo_description'] ?? '';
                $notes = $row['notes'] ?? '';
              ?>
              <tr data-clickable
                  data-id="TRP-<?= str_pad($row['trip_id'], 3, '0', STR_PAD_LEFT) ?>"
                  data-cargo="<?= htmlspecialchars($cargo) ?>"
                  data-notes="<?= htmlspecialchars($notes) ?>">
                <td>TRP-<?= str_pad($row['trip_id'], 3, '0', STR_PAD_LEFT) ?></td>
                <td><?= htmlspecialchars($row['driver_name']) ?></td>
                <td><?= htmlspecialchars($row['registration_no']) ?></td>
                <td><?= htmlspecialchars($row['route_from']) ?></td>
                <td><?= htmlspecialchars($row['route_to']) ?></td>
                <td><?= $row['scheduled_date'] ?></td>
                <td><span class="badge" style="background-color:<?= $color ?>;"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <p class="dp-hint">Click any row to see its cargo and notes.</p>
      </div>

      <!-- TRIP DETAIL PANEL -->
      <div class="detail-panel" id="trip-detail" style="display:none;">
        <div class="dp-title">
          <span id="trip-detail-id"></span>
          <button class="dp-close" onclick="closeDetail('trip-detail','tripsTable')" title="Close">&times;</button>
        </div>
        <div class="dp-row">
          <span class="dp-label">Cargo Description</span>
          <span class="dp-value" id="trip-detail-cargo"></span>
        </div>
        <div class="dp-row">
          <span class="dp-label">Additional Notes</span>
          <span class="dp-value" id="trip-detail-notes"></span>
        </div>
      </div>
    </div>

    <!-- MAINTENANCE TABLE -->
    <div id="maint-view" style="display:none;">
      <div class="back-row">
        <button class="btn btn-secondary" onclick="showView('selection-view')">&larr; Back</button>
        <h2>Maintenance Records</h2>
      </div>
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
          <input type="text" placeholder="Search..." data-search-table="maintTable" style="width:280px;">
          <a href="/WPL/logistics-portal/office/assign_work.php#maintenance" class="btn btn-primary btn-sm">+ New Request</a>
        </div>
        <div class="table-wrapper">
          <table id="maintTable">
            <thead><tr><th>Request ID</th><th>Vehicle</th><th>Issue</th><th>Priority</th><th>Mechanic</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
              <?php
              $priorityColors = ['low'=>'#27ae60','medium'=>'#2980b9','high'=>'#e67e22','urgent'=>'#e74c3c'];
              $maintStatusColors = ['open'=>'#e74c3c','in_progress'=>'#e67e22','resolved'=>'#27ae60','cancelled'=>'#95a5a6'];
              if ($allMaint && $allMaint->num_rows > 0):
                while ($row = $allMaint->fetch_assoc()):
                  $pc = $priorityColors[$row['priority']] ?? '#95a5a6';
                  $sc = $maintStatusColors[$row['status']] ?? '#95a5a6';
                  $resolution = $row['resolution_notes'] ?? '';
              ?>
              <tr data-clickable
                  data-id="MNT-<?= str_pad($row['request_id'], 3, '0', STR_PAD_LEFT) ?>"
                  data-issue="<?= htmlspecialchars($row['issue_description']) ?>"
                  data-resolution="<?= htmlspecialchars($resolution) ?>">
                <td>MNT-<?= str_pad($row['request_id'], 3, '0', STR_PAD_LEFT) ?></td>
                <td><?= htmlspecialchars($row['registration_no']) ?></td>
                <td><?= htmlspecialchars($row['issue_description']) ?></td>
                <td><span class="badge" style="background-color:<?= $pc ?>;"><?= ucfirst($row['priority']) ?></span></td>
                <td><?= htmlspecialchars($row['mechanic_name'] ?? '-') ?></td>
                <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
                <td><span class="badge" style="background-color:<?= $sc ?>;"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="7" style="color:#adb5bd;text-align:center;">No maintenance requests yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <p class="dp-hint">Click any row to see the full issue description and resolution notes.</p>
      </div>

      <!-- MAINTENANCE DETAIL PANEL -->
      <div class="detail-panel" id="maint-detail" style="display:none;">
        <div class="dp-title">
          <span id="maint-detail-id"></span>
          <button class="dp-close" onclick="closeDetail('maint-detail','maintTable')" title="Close">&times;</button>
        </div>
        <div class="dp-row">
          <span class="dp-label">Issue Description</span>
          <span class="dp-value" id="maint-detail-issue"></span>
        </div>
        <div class="dp-row">
          <span class="dp-label">Resolution Notes</span>
          <span class="dp-value" id="maint-detail-resolution"></span>
        </div>
      </div>
    </div>

  </main>

  <script>
    function showView(id) {
      ['selection-view','trips-view','maint-view'].forEach(function(v) {
        document.getElementById(v).style.display = (v === id) ? 'block' : 'none';
      });
    }
    (function() {
      var map = {'#trips':'trips-view','#maintenance':'maint-view'};
      var t = map[window.location.hash];
      if (t) showView(t);
    })();

    function closeDetail(panelId, tableId) {
      document.getElementById(panelId).style.display = 'none';
      document.querySelectorAll('#' + tableId + ' tbody tr').forEach(function(r){ r.classList.remove('row-selected'); });
    }

    // Trip row clicks
    document.querySelectorAll('#tripsTable tbody tr[data-clickable]').forEach(function(row) {
      row.addEventListener('click', function() {
        document.querySelectorAll('#tripsTable tbody tr').forEach(function(r){ r.classList.remove('row-selected'); });
        this.classList.add('row-selected');
        var panel  = document.getElementById('trip-detail');
        var cargo  = this.dataset.cargo;
        var notes  = this.dataset.notes;
        document.getElementById('trip-detail-id').textContent    = this.dataset.id + ' — Instructions';
        document.getElementById('trip-detail-cargo').innerHTML   = cargo  || '<span class="dp-empty">No cargo description provided.</span>';
        document.getElementById('trip-detail-notes').innerHTML   = notes  || '<span class="dp-empty">No additional notes provided.</span>';
        panel.style.display = 'block';
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });

    // Maintenance row clicks
    document.querySelectorAll('#maintTable tbody tr[data-clickable]').forEach(function(row) {
      row.addEventListener('click', function() {
        document.querySelectorAll('#maintTable tbody tr').forEach(function(r){ r.classList.remove('row-selected'); });
        this.classList.add('row-selected');
        var panel      = document.getElementById('maint-detail');
        var resolution = this.dataset.resolution;
        document.getElementById('maint-detail-id').textContent         = this.dataset.id + ' — Details';
        document.getElementById('maint-detail-issue').textContent      = this.dataset.issue;
        document.getElementById('maint-detail-resolution').innerHTML   = resolution || '<span class="dp-empty">Not resolved yet.</span>';
        panel.style.display = 'block';
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
