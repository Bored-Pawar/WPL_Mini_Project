<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('mechanic');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'Mechanic Dashboard';
$currentPage = 'dashboard.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$maintVehicles = $conn->query("SELECT COUNT(*) as c FROM vehicles WHERE status='maintenance'")->fetch_assoc()['c'];
$totalVehicles = $conn->query("SELECT COUNT(*) as c FROM vehicles")->fetch_assoc()['c'];

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Mechanic Dashboard</h1>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Open Requests</div>
        <div class="stat-value"><?= $maintVehicles ?></div>
        <div class="stat-sub">Awaiting action</div>
      </div>
      <div class="stat-card accent-orange">
        <div class="stat-label">In Maintenance</div>
        <div class="stat-value"><?= $maintVehicles ?></div>
        <div class="stat-sub">Vehicles in shop</div>
      </div>
      <div class="stat-card accent-blue">
        <div class="stat-label">Total Vehicles</div>
        <div class="stat-value"><?= $totalVehicles ?></div>
        <div class="stat-sub">Fleet size</div>
      </div>
      <div class="stat-card accent-red">
        <div class="stat-label">Total Repair Cost</div>
        <div class="stat-value">Rs. 38K</div>
        <div class="stat-sub">This month</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Quick Actions</div>
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;">
        <a href="/WPL/logistics-portal/mechanic/requests.php" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">View Service Requests</a>
        <a href="/WPL/logistics-portal/mechanic/vehicle_status.php" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Vehicle Status</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Vehicles Currently in Service</div>
      <table>
        <thead><tr><th>Vehicle</th><th>Issue</th><th>Since</th><th>Status</th></tr></thead>
        <tbody>
          <tr><td>MH-04-CD-5678</td><td>Engine overhaul</td><td>2026-03-28</td><td><span class="badge" style="background-color:#e67e22;">In Progress</span></td></tr>
          <tr><td>MH-01-EF-9012</td><td>Brake pad replacement</td><td>2026-03-30</td><td><span class="badge" style="background-color:#e74c3c;">Not Started</span></td></tr>
        </tbody>
      </table>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
