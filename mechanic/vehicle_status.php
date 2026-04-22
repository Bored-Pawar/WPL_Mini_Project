<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('mechanic');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'Vehicle Status';
$currentPage = 'vehicle_status.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$vehicles = $conn->query("
    SELECT v.vehicle_id, v.registration_no, v.vehicle_type, v.make_model, v.status,
           MAX(mr.resolved_at) AS last_service
    FROM vehicles v
    LEFT JOIN maintenance_requests mr ON v.vehicle_id = mr.vehicle_id AND mr.status = 'resolved'
    GROUP BY v.vehicle_id
    ORDER BY v.vehicle_id ASC
");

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
            <tr><th>#</th><th>Registration</th><th>Type</th><th>Make / Model</th><th>Last Service</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php
            $statusColors = ['available'=>'#27ae60','in_transit'=>'#2980b9','maintenance'=>'#e67e22'];
            if ($vehicles && $vehicles->num_rows > 0):
              while ($row = $vehicles->fetch_assoc()):
                $color = $statusColors[$row['status']] ?? '#95a5a6';
            ?>
            <tr>
              <td>VH-<?= str_pad($row['vehicle_id'], 3, '0', STR_PAD_LEFT) ?></td>
              <td><?= htmlspecialchars($row['registration_no']) ?></td>
              <td><?= ucfirst($row['vehicle_type']) ?></td>
              <td><?= htmlspecialchars($row['make_model'] ?? '-') ?></td>
              <td><?= $row['last_service'] ? date('Y-m-d', strtotime($row['last_service'])) : 'No service record' ?></td>
              <td><span class="badge" style="background-color:<?= $color ?>;"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6" style="color:#adb5bd;text-align:center;">No vehicles in fleet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
