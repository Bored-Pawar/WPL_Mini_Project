<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'Admin Dashboard';
$currentPage = 'dashboard.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$totalUsers   = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$activeDrivers = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='driver' AND status='active'")->fetch_assoc()['c'];
$totalTrips   = $conn->query("SELECT COUNT(*) as c FROM trips")->fetch_assoc()['c'];
$pendingMaint = $conn->query("SELECT COUNT(*) as c FROM vehicles WHERE status='maintenance'")->fetch_assoc()['c'];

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
        <div class="stat-sub">3 on trip today</div>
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
        <a href="/WPL/logistics-portal/admin/manage_users.php#add" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Add User</a>
        <a href="/WPL/logistics-portal/admin/manage_users.php#list" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">All Users</a>
        <a href="/WPL/logistics-portal/admin/manage_vehicles.php#add" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Add Vehicle</a>
        <a href="/WPL/logistics-portal/admin/manage_vehicles.php#list" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">All Vehicles</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Recent System Activity</div>
      <table>
        <thead>
          <tr><th>Time</th><th>Event</th><th>User</th></tr>
        </thead>
        <tbody>
          <tr><td>09:14 AM</td><td>New user added</td><td>admin</td></tr>
          <tr><td>08:50 AM</td><td>Trip TRP-001 assigned</td><td>rajesh</td></tr>
          <tr><td>08:30 AM</td><td>Vehicle service logged</td><td>mohan</td></tr>
          <tr><td>Yesterday</td><td>Driver report submitted</td><td>raj</td></tr>
        </tbody>
      </table>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
