<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('office');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'Office Dashboard';
$currentPage = 'dashboard.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$tripsToday   = $conn->query("SELECT COUNT(*) as c FROM trips WHERE scheduled_date = CURDATE()")->fetch_assoc()['c'];
$inProgress   = $conn->query("SELECT COUNT(*) as c FROM trips WHERE status='in_progress'")->fetch_assoc()['c'];
$driversAvail = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='driver' AND status='active'")->fetch_assoc()['c'];
$delayed      = $conn->query("SELECT COUNT(*) as c FROM trips WHERE status='assigned' AND scheduled_date < CURDATE()")->fetch_assoc()['c'];
$maintReqs    = $conn->query("SELECT COUNT(*) as c FROM maintenance_requests WHERE status IN ('open','in_progress')")->fetch_assoc()['c'];
$maintVehicles = $conn->query("SELECT COUNT(*) as c FROM vehicles WHERE status='in_transit'")->fetch_assoc()['c'];

$recentTrips  = $conn->query("
    SELECT t.trip_id, u.name as driver_name, CONCAT(t.route_from, ' to ', t.route_to) as route, t.status
    FROM trips t
    JOIN users u ON t.driver_id = u.user_id
    ORDER BY t.created_at DESC
    LIMIT 5
");

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Office Dashboard <span>Overview</span></h1>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Trips Today</div>
        <div class="stat-value"><?= $tripsToday ?></div>
        <div class="stat-sub">Scheduled for today</div>
      </div>
      <div class="stat-card accent-orange">
        <div class="stat-label">In Progress</div>
        <div class="stat-value"><?= $inProgress ?></div>
        <div class="stat-sub">On route now</div>
      </div>
      <div class="stat-card accent-blue">
        <div class="stat-label">Drivers Available</div>
        <div class="stat-value"><?= $driversAvail ?></div>
        <div class="stat-sub">Ready to assign</div>
      </div>
      <div class="stat-card accent-red">
        <div class="stat-label">Delayed Trips</div>
        <div class="stat-value"><?= $delayed ?></div>
        <div class="stat-sub">Needs attention</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Maintenance Requests</div>
        <div class="stat-value"><?= $maintReqs ?></div>
        <div class="stat-sub">Open requests</div>
      </div>
      <div class="stat-card accent-orange">
        <div class="stat-label">Vehicles in Transit</div>
        <div class="stat-value"><?= $maintVehicles ?></div>
        <div class="stat-sub">Currently on road</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Quick Actions</div>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;">
        <a href="/WPL/logistics-portal/office/assign_work.php#trip" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Assign Trip</a>
        <a href="/WPL/logistics-portal/office/assign_work.php#maintenance" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Assign Maintenance</a>
        <a href="/WPL/logistics-portal/office/view_records.php#trips" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">View Trips</a>
        <a href="/WPL/logistics-portal/office/view_records.php#maintenance" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">View Maintenance</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Recent Trip Summary</div>
      <?php
      $statusColors = ['assigned'=>'#f39c12','in_progress'=>'#2980b9','completed'=>'#27ae60','cancelled'=>'#e74c3c'];
      ?>
      <table>
        <thead>
          <tr><th>Trip ID</th><th>Driver</th><th>Route</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php while ($row = $recentTrips->fetch_assoc()):
            $color = $statusColors[$row['status']] ?? '#95a5a6';
          ?>
          <tr>
            <td>TRP-<?= str_pad($row['trip_id'], 3, '0', STR_PAD_LEFT) ?></td>
            <td><?= htmlspecialchars($row['driver_name']) ?></td>
            <td><?= htmlspecialchars($row['route']) ?></td>
            <td><span class="badge" style="background-color:<?= $color ?>;"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
