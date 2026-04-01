<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('mechanic');

$pageTitle   = 'Service Requests';
$currentPage = 'requests.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Service Requests</h1>

    <div class="card">
      <div class="card-header">Vehicles in Maintenance</div>
      <div style="margin-bottom:16px;">
        <input type="text" placeholder="Search..." data-search-table="requestsTable" style="width:280px;">
      </div>
      <div class="table-wrapper">
        <table id="requestsTable">
          <thead>
            <tr><th>Vehicle ID</th><th>Make / Model</th><th>Issue Reported</th><th>Date In</th><th>Est. Cost (Rs.)</th><th>Status</th></tr>
          </thead>
          <tbody>
            <tr><td>MH-04-CD-5678</td><td>Tata LPT 1109</td><td>Engine overhaul — excessive oil consumption</td><td>2026-03-28</td><td>18,500</td><td><span class="badge" style="background-color:#e67e22;">In Progress</span></td></tr>
            <tr><td>MH-01-EF-9012</td><td>Ashok Leyland 1616</td><td>Brake pad replacement + wheel alignment</td><td>2026-03-30</td><td>6,200</td><td><span class="badge" style="background-color:#e74c3c;">Not Started</span></td></tr>
            <tr><td>MH-08-GH-3456</td><td>Mahindra Bolero Camper</td><td>Electrical fault — headlight circuit</td><td>2026-03-31</td><td>3,800</td><td><span class="badge" style="background-color:#e74c3c;">Not Started</span></td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card" style="max-width:640px;margin:0 auto;padding:32px 40px;">
      <div class="card-header">Log / Update a Repair</div>
      <div class="alert alert-success" id="successMsg" style="display:none;">Repair log saved successfully!</div>
      <form id="repairForm" novalidate>
        <div class="form-grid">
          <div class="form-group full">
            <label for="vehicle-sel">Vehicle *</label>
            <select id="vehicle-sel" name="vehicle" data-required data-err-id="err-vehicle">
              <option value="">-- Select vehicle --</option>
              <option>MH-04-CD-5678 — Tata LPT 1109</option>
              <option>MH-01-EF-9012 — Ashok Leyland 1616</option>
              <option>MH-08-GH-3456 — Mahindra Bolero Camper</option>
            </select>
            <span class="error-msg" id="err-vehicle"></span>
          </div>
          <div class="form-group full">
            <label for="repair-notes">Repair Notes *</label>
            <textarea id="repair-notes" name="notes" rows="4" placeholder="Describe work done, parts replaced, etc." data-required data-err-id="err-notes"></textarea>
            <span class="error-msg" id="err-notes"></span>
          </div>
          <div class="form-group">
            <label for="repair-cost">Repair Cost (Rs.) *</label>
            <input type="number" id="repair-cost" name="cost" placeholder="e.g. 4500" min="0" data-required data-err-id="err-cost">
            <span class="error-msg" id="err-cost"></span>
          </div>
          <div class="form-group">
            <label for="repair-status">New Status *</label>
            <select id="repair-status" name="status" data-required data-err-id="err-status">
              <option value="">-- Select status --</option>
              <option>In Progress</option><option>Completed</option>
            </select>
            <span class="error-msg" id="err-status"></span>
          </div>
        </div>
        <div style="margin-top:24px;">
          <button type="submit" class="btn btn-primary">Save Repair Log</button>
        </div>
      </form>
    </div>

  </main>

  <script>
    document.getElementById('repairForm').addEventListener('submit', function(e) {
      e.preventDefault();
      if (validateForm('repairForm')) { this.reset(); document.getElementById('successMsg').style.display='block'; }
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
