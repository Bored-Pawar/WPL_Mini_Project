<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'Admin Dashboard';
$currentPage = 'dashboard.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$totalUsers    = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$activeDrivers = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='driver' AND status='active'")->fetch_assoc()['c'];
$totalTrips    = $conn->query("SELECT COUNT(*) as c FROM trips")->fetch_assoc()['c'];
$pendingMaint  = $conn->query("SELECT COUNT(*) as c FROM maintenance_requests WHERE status IN ('open','in_progress')")->fetch_assoc()['c'];

$recentActivity = $conn->query("
    SELECT al.created_at, al.action, al.detail, u.username as actor
    FROM audit_log al
    LEFT JOIN users u ON al.user_id = u.user_id
    ORDER BY al.created_at DESC
    LIMIT 10
");

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Admin Dashboard <span>Overview</span></h1>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Total Users</div>
        <div class="stat-value"><?= $totalUsers ?></div>
        <div class="stat-sub">4 roles registered</div>
      </div>
      <div class="stat-card accent-orange">
        <div class="stat-label">Active Drivers</div>
        <div class="stat-value"><?= $activeDrivers ?></div>
        <div class="stat-sub">Currently in fleet</div>
      </div>
      <div class="stat-card accent-blue">
        <div class="stat-label">Total Trips</div>
        <div class="stat-value"><?= $totalTrips ?></div>
        <div class="stat-sub">All time</div>
      </div>
      <div class="stat-card accent-red">
        <div class="stat-label">Pending Requests</div>
        <div class="stat-value"><?= $pendingMaint ?></div>
        <div class="stat-sub">Maintenance queue</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Quick Actions</div>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;">
        <a href="/WPL/logistics-portal/admin/manage_users.php#add"      class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Add User</a>
        <a href="/WPL/logistics-portal/admin/manage_users.php#list"     class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">All Users</a>
        <a href="/WPL/logistics-portal/admin/manage_vehicles.php#add"   class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Add Vehicle</a>
        <a href="/WPL/logistics-portal/admin/manage_vehicles.php#list"  class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">All Vehicles</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Recent System Activity</div>
      <table>
        <thead>
          <tr><th>Time</th><th>Event</th><th>Detail</th><th>User</th></tr>
        </thead>
        <tbody>
          <?php if ($recentActivity && $recentActivity->num_rows > 0):
            while ($row = $recentActivity->fetch_assoc()): ?>
          <tr>
            <td style="white-space:nowrap;"><?= date('d M, h:i A', strtotime($row['created_at'])) ?></td>
            <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $row['action']))) ?></td>
            <td><?= htmlspecialchars($row['detail'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['actor'] ?? 'system') ?></td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="4" style="color:#adb5bd;text-align:center;">No activity recorded yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
