<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('mechanic');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'Mechanic Dashboard';
$currentPage = 'dashboard.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$uid = (int)currentUserId();

$openRequests  = $conn->query("SELECT COUNT(*) as c FROM maintenance_requests WHERE status IN ('open','in_progress')")->fetch_assoc()['c'];
$myInProgress  = $conn->query("SELECT COUNT(*) as c FROM maintenance_requests WHERE assigned_mechanic_id = $uid AND status = 'in_progress'")->fetch_assoc()['c'];
$totalVehicles = $conn->query("SELECT COUNT(*) as c FROM vehicles")->fetch_assoc()['c'];

$completedMonth = $conn->query("
    SELECT COUNT(*) as c FROM maintenance_requests
    WHERE status = 'resolved'
    AND MONTH(resolved_at) = MONTH(NOW())
    AND YEAR(resolved_at)  = YEAR(NOW())
")->fetch_assoc()['c'];

$totalRepairCost = $conn->query("
    SELECT COALESCE(SUM(repair_cost), 0) as total FROM maintenance_requests WHERE status = 'resolved'
")->fetch_assoc()['total'];

$vehiclesInService = $conn->query("
    SELECT v.registration_no, v.vehicle_type, mr.issue_description, mr.status AS req_status, u.name AS mechanic_name
    FROM vehicles v
    JOIN maintenance_requests mr ON v.vehicle_id = mr.vehicle_id AND mr.status IN ('open','in_progress')
    LEFT JOIN users u ON mr.assigned_mechanic_id = u.user_id
    ORDER BY mr.created_at DESC
");

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Mechanic Dashboard</h1>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Open Requests</div>
        <div class="stat-value"><?= $openRequests ?></div>
        <div class="stat-sub">Awaiting action</div>
      </div>
      <div class="stat-card accent-orange">
        <div class="stat-label">My In Progress</div>
        <div class="stat-value"><?= $myInProgress ?></div>
        <div class="stat-sub">Assigned to me</div>
      </div>
      <div class="stat-card accent-blue">
        <div class="stat-label">Total Vehicles</div>
        <div class="stat-value"><?= $totalVehicles ?></div>
        <div class="stat-sub">Fleet size</div>
      </div>
      <div class="stat-card accent-red">
        <div class="stat-label">Total Repair Cost</div>
        <div class="stat-value">Rs. <?= number_format($totalRepairCost, 0) ?></div>
        <div class="stat-sub"><?= $completedMonth ?> resolved this month</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Quick Actions</div>
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;">
        <a href="/WPL/logistics-portal/mechanic/requests.php"      class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">View Service Requests</a>
        <a href="/WPL/logistics-portal/mechanic/vehicle_status.php" class="btn btn-primary" style="justify-content:center;padding:14px 10px;font-size:13px;">Vehicle Status</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Vehicles Currently in Service</div>
      <table>
        <thead><tr><th>Vehicle</th><th>Type</th><th>Issue</th><th>Mechanic</th><th>Status</th></tr></thead>
        <tbody>
          <?php if ($vehiclesInService && $vehiclesInService->num_rows > 0):
            while ($row = $vehiclesInService->fetch_assoc()):
              $sc = $row['req_status'] === 'in_progress' ? '#e67e22' : '#e74c3c';
          ?>
          <tr>
            <td><?= htmlspecialchars($row['registration_no']) ?></td>
            <td><?= ucfirst($row['vehicle_type']) ?></td>
            <td><?= htmlspecialchars($row['issue_description']) ?></td>
            <td><?= htmlspecialchars($row['mechanic_name'] ?? '-') ?></td>
            <td><span class="badge" style="background-color:<?= $sc ?>;"><?= ucfirst(str_replace('_', ' ', $row['req_status'])) ?></span></td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="5" style="color:#adb5bd;text-align:center;">No vehicles currently in service.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
