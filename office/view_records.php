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
';

$allTrips = $conn->query("
    SELECT t.trip_id, u.name as driver_name, v.registration_no,
           t.route_from, t.route_to, t.scheduled_date, t.status
    FROM trips t
    JOIN users u ON t.driver_id = u.user_id
    JOIN vehicles v ON t.vehicle_id = v.vehicle_id
    ORDER BY t.scheduled_date DESC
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
              ?>
              <tr>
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
      </div>
    </div>

    <!-- MAINTENANCE TABLE (dummy) -->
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
              <tr><td>MNT-018</td><td>MH-04-CD-5678</td><td>Engine overhaul — oil consumption</td><td><span class="badge" style="background-color:#e74c3c;">Critical</span></td><td>Mohan Das</td><td>2026-03-28</td><td><span class="badge" style="background-color:#e67e22;">In Progress</span></td></tr>
              <tr><td>MNT-019</td><td>MH-01-EF-9012</td><td>Brake pad + wheel alignment</td><td><span class="badge" style="background-color:#e67e22;">High</span></td><td>Suresh Pillai</td><td>2026-03-30</td><td><span class="badge" style="background-color:#e74c3c;">Not Started</span></td></tr>
              <tr><td>MNT-020</td><td>MH-08-GH-3456</td><td>Headlight electrical fault</td><td><span class="badge" style="background-color:#2980b9;">Medium</span></td><td>Mohan Das</td><td>2026-03-31</td><td><span class="badge" style="background-color:#e74c3c;">Not Started</span></td></tr>
              <tr><td>MNT-017</td><td>MH-12-AB-1234</td><td>Routine oil change and filter</td><td><span class="badge" style="background-color:#27ae60;">Low</span></td><td>Suresh Pillai</td><td>2026-03-20</td><td><span class="badge" style="background-color:#27ae60;">Completed</span></td></tr>
              <tr><td>MNT-016</td><td>MH-04-CD-5678</td><td>Tyre replacement (rear axle)</td><td><span class="badge" style="background-color:#e67e22;">High</span></td><td>Mohan Das</td><td>2026-03-15</td><td><span class="badge" style="background-color:#27ae60;">Completed</span></td></tr>
            </tbody>
          </table>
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
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
