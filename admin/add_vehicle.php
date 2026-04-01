<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle   = 'Add Vehicle';
$currentPage = 'add_vehicle.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Add Vehicle</h1>

    <div class="card" style="max-width:620px;margin:0 auto;padding:32px 40px;">
      <div class="card-header">Vehicle Registration Form</div>

      <div class="alert alert-success" id="successMsg" style="display:none;">
        Vehicle added successfully!
      </div>

      <form id="addVehicleForm" novalidate>
        <div class="form-grid">

          <div class="form-group">
            <label for="reg-no">Registration No. *</label>
            <input type="text" id="reg-no" name="reg_no" placeholder="e.g. MH-12-AB-1234"
                   data-required data-err-id="err-reg">
            <span class="error-msg" id="err-reg"></span>
          </div>

          <div class="form-group">
            <label for="veh-type">Vehicle Type *</label>
            <select id="veh-type" name="vehicle_type" data-required data-err-id="err-type">
              <option value="">-- Select type --</option>
              <option>Truck</option><option>Van</option><option>Trailer</option><option>Lorry</option>
            </select>
            <span class="error-msg" id="err-type"></span>
          </div>

          <div class="form-group">
            <label for="capacity">Capacity (Tonnes) *</label>
            <input type="number" id="capacity" name="capacity" placeholder="e.g. 5"
                   min="0" step="0.5" data-required data-err-id="err-cap">
            <span class="error-msg" id="err-cap"></span>
          </div>

          <div class="form-group">
            <label for="veh-status">Status *</label>
            <select id="veh-status" name="status" data-required data-err-id="err-status">
              <option value="">-- Select status --</option>
              <option>Available</option><option>In Transit</option><option>Maintenance</option><option>Retired</option>
            </select>
            <span class="error-msg" id="err-status"></span>
          </div>

          <div class="form-group">
            <label for="make-model">Make / Model</label>
            <input type="text" id="make-model" name="make_model" placeholder="e.g. Tata LPT 1109">
          </div>

          <div class="form-group">
            <label for="year">Year of Manufacture</label>
            <input type="number" id="year" name="year" placeholder="e.g. 2021" min="1990" max="2026">
          </div>

        </div>

        <div style="margin-top:24px;display:flex;gap:12px;">
          <button type="submit" class="btn btn-primary">Add Vehicle</button>
          <a href="/WPL/logistics-portal/admin/dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>

  </main>

  <script>
    document.getElementById('addVehicleForm').addEventListener('submit', function(e) {
      e.preventDefault();
      if (validateForm('addVehicleForm')) {
        this.reset();
        document.getElementById('successMsg').style.display = 'block';
      }
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
