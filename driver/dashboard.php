<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('driver');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'Driver Dashboard';
$currentPage = 'dashboard.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$uid = (int)currentUserId();

$myTotal     = $conn->query("SELECT COUNT(*) as c FROM trips WHERE driver_id = $uid")->fetch_assoc()['c'];
$myPending   = $conn->query("SELECT COUNT(*) as c FROM trips WHERE driver_id = $uid AND status IN ('assigned','in_progress')")->fetch_assoc()['c'];
$myCompleted = $conn->query("SELECT COUNT(*) as c FROM trips WHERE driver_id = $uid AND status = 'completed'")->fetch_assoc()['c'];

$pendingReports = $conn->query("
    SELECT COUNT(*) as c
    FROM trips t
    LEFT JOIN trip_reports tr ON t.trip_id = tr.trip_id
    WHERE t.driver_id = $uid AND tr.report_id IS NULL AND t.status = 'completed'
")->fetch_assoc()['c'];

$totalKm = $conn->query("
    SELECT COALESCE(SUM(tr.distance_km), 0) as km
    FROM trip_reports tr
    WHERE tr.driver_id = $uid
")->fetch_assoc()['km'];

$nextTrip = $conn->query("
    SELECT t.trip_id, t.route_from, t.route_to, t.scheduled_date, v.registration_no
    FROM trips t
    JOIN vehicles v ON t.vehicle_id = v.vehicle_id
    WHERE t.driver_id = $uid AND t.status IN ('assigned','in_progress')
    ORDER BY t.scheduled_date ASC
    LIMIT 1
")->fetch_assoc();

$recentHistory = $conn->query("
    SELECT t.trip_id, CONCAT(t.route_from, ' to ', t.route_to) as route, t.scheduled_date, t.status
    FROM trips t
    WHERE t.driver_id = $uid AND t.status = 'completed'
    ORDER BY t.scheduled_date DESC
    LIMIT 3
");

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Driver Dashboard <span>Welcome, <?= htmlspecialchars(currentUserName()) ?>!</span></h1>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">My Total Trips</div>
        <div class="stat-value"><?= $myTotal ?></div>
        <div class="stat-sub">All time</div>
      </div>
      <div class="stat-card accent-orange">
        <div class="stat-label">Pending Trips</div>
        <div class="stat-value"><?= $myPending ?></div>
        <div class="stat-sub">Assigned / in progress</div>
      </div>
      <div class="stat-card accent-blue">
        <div class="stat-label">Km Driven</div>
        <div class="stat-value"><?= number_format($totalKm, 0) ?></div>
        <div class="stat-sub">Total distance logged</div>
      </div>
      <div class="stat-card accent-red">
        <div class="stat-label">Pending Reports</div>
        <div class="stat-value"><?= $pendingReports ?></div>
        <div class="stat-sub">Completed trips without report</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Quick Actions</div>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;">
        <a href="/WPL/logistics-portal/driver/my_trips.php"            class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">My Trips</a>
        <a href="/WPL/logistics-portal/driver/forms.php#report"        class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Submit Report</a>
        <a href="/WPL/logistics-portal/driver/forms.php#expenses"      class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Expenses</a>
        <a href="/WPL/logistics-portal/driver/forms.php#feedback"      class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Feedback</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Next Assigned Trip</div>
      <?php if ($nextTrip): ?>
        <div class="alert alert-info">
          <strong>TRP-<?= str_pad($nextTrip['trip_id'], 3, '0', STR_PAD_LEFT) ?></strong>
          &mdash; <?= htmlspecialchars($nextTrip['route_from']) ?> to <?= htmlspecialchars($nextTrip['route_to']) ?>
          on <strong><?= $nextTrip['scheduled_date'] ?></strong>
          | Vehicle: <?= htmlspecialchars($nextTrip['registration_no']) ?>
        </div>
      <?php else: ?>
        <p style="color:#6c757d;font-size:14px;">No upcoming trips assigned.</p>
      <?php endif; ?>
      <a href="/WPL/logistics-portal/driver/my_trips.php" class="btn btn-primary">View All My Trips</a>
    </div>

    <div class="card">
      <div class="card-header">Recent Trip History</div>
      <table>
        <thead><tr><th>Trip ID</th><th>Route</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
          <?php if ($recentHistory && $recentHistory->num_rows > 0):
            while ($row = $recentHistory->fetch_assoc()): ?>
          <tr>
            <td>TRP-<?= str_pad($row['trip_id'], 3, '0', STR_PAD_LEFT) ?></td>
            <td><?= htmlspecialchars($row['route']) ?></td>
            <td><?= $row['scheduled_date'] ?></td>
            <td><span class="badge" style="background-color:#27ae60;">Completed</span></td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="4" style="color:#adb5bd;text-align:center;">No completed trips yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
