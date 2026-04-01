<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('driver');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'My Trips';
$currentPage = 'my_trips.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

$uid = currentUserId();
$myTrips = $conn->query("
    SELECT t.trip_id, v.registration_no, t.route_from, t.route_to, t.scheduled_date, t.status
    FROM trips t
    JOIN vehicles v ON t.vehicle_id = v.vehicle_id
    WHERE t.driver_id = $uid
    ORDER BY t.scheduled_date DESC
");

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">My Trips</h1>

    <div class="card">
      <div class="card-header">Assigned Trip List</div>
      <div style="margin-bottom:16px;">
        <input type="text" placeholder="Search..." data-search-table="myTripsTable" style="width:280px;">
      </div>
      <div class="table-wrapper">
        <table id="myTripsTable">
          <thead>
            <tr><th>Trip ID</th><th>Vehicle</th><th>From</th><th>To</th><th>Date</th><th>Status</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php
            $statusColors = ['assigned'=>'#8e44ad','in_progress'=>'#2980b9','completed'=>'#27ae60','cancelled'=>'#e74c3c'];
            while ($row = $myTrips->fetch_assoc()):
              $color = $statusColors[$row['status']] ?? '#95a5a6';
            ?>
            <tr>
              <td>TRP-<?= str_pad($row['trip_id'], 3, '0', STR_PAD_LEFT) ?></td>
              <td><?= htmlspecialchars($row['registration_no']) ?></td>
              <td><?= htmlspecialchars($row['route_from']) ?></td>
              <td><?= htmlspecialchars($row['route_to']) ?></td>
              <td><?= $row['scheduled_date'] ?></td>
              <td><span class="badge" style="background-color:<?= $color ?>;"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
              <td><a href="/WPL/logistics-portal/driver/forms.php#report" class="btn btn-secondary btn-sm">Report</a></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
