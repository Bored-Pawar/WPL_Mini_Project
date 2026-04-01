<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('mechanic');

$pageTitle   = 'Vehicle Status';
$currentPage = 'vehicle_status.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Vehicle Status <span>Fleet overview</span></h1>

    <div class="card">
      <div class="card-header">All Vehicles</div>
      <div style="margin-bottom:16px;">
        <input type="text" placeholder="Search..." data-search-table="vehicleTable" style="width:280px;">
      </div>
      <div class="table-wrapper">
        <table id="vehicleTable">
          <thead>
            <tr><th>Vehicle ID</th><th>Registration</th><th>Type</th><th>Make / Model</th><th>Last Service</th><th>Status</th></tr>
          </thead>
          <tbody>
            <tr><td>VH-001</td><td>MH-12-AB-1234</td><td>Truck</td><td>Tata LPT 1109</td><td>2026-03-20</td><td><span class="badge" style="background-color:#27ae60;">Available</span></td></tr>
            <tr><td>VH-002</td><td>MH-04-CD-5678</td><td>Van</td><td>Ashok Leyland Dost</td><td>2026-03-28</td><td><span class="badge" style="background-color:#e67e22;">Maintenance</span></td></tr>
            <tr><td>VH-003</td><td>MH-01-EF-9012</td><td>Lorry</td><td>Ashok Leyland 1616</td><td>2026-03-30</td><td><span class="badge" style="background-color:#e67e22;">Maintenance</span></td></tr>
            <tr><td>VH-004</td><td>MH-08-GH-3456</td><td>Van</td><td>Mahindra Bolero Camper</td><td>2026-02-14</td><td><span class="badge" style="background-color:#2980b9;">In Transit</span></td></tr>
            <tr><td>VH-005</td><td>MH-20-JK-7890</td><td>Trailer</td><td>Volvo FMX</td><td>2026-01-30</td><td><span class="badge" style="background-color:#27ae60;">Available</span></td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
