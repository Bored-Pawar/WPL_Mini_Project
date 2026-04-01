<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$pageTitle   = 'System Settings';
$currentPage = 'settings.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">System Settings</h1>

    <div class="alert alert-success" id="successMsg" style="display:none;">
      Settings saved successfully!
    </div>

    <div class="card" style="max-width:600px;margin:0 auto;padding:32px 40px;">
      <div class="card-header">General Settings</div>
      <form id="settingsForm">
        <div class="form-grid single">

          <div class="form-group" style="flex-direction:row;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f0f0f0;">
            <input type="checkbox" id="email-notify" name="email_notifications" checked style="width:auto;accent-color:#17a589;width:16px;height:16px;">
            <div>
              <label for="email-notify" style="font-size:14px;cursor:pointer;">Enable Email Notifications</label>
              <div style="font-size:12px;color:#6c757d;margin-top:2px;">Send email alerts for new trips, maintenance requests, and system events.</div>
            </div>
          </div>

          <div class="form-group" style="flex-direction:row;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f0f0f0;">
            <input type="checkbox" id="trip-alerts" name="trip_alerts" style="width:auto;accent-color:#17a589;width:16px;height:16px;">
            <div>
              <label for="trip-alerts" style="font-size:14px;cursor:pointer;">Trip Delay Alerts</label>
              <div style="font-size:12px;color:#6c757d;margin-top:2px;">Automatically flag trips that exceed expected delivery time.</div>
            </div>
          </div>

          <div class="form-group" style="flex-direction:row;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f0f0f0;">
            <input type="checkbox" id="maintenance-remind" name="maintenance_reminders" checked style="width:auto;accent-color:#17a589;width:16px;height:16px;">
            <div>
              <label for="maintenance-remind" style="font-size:14px;cursor:pointer;">Scheduled Maintenance Reminders</label>
              <div style="font-size:12px;color:#6c757d;margin-top:2px;">Remind mechanics of upcoming scheduled services.</div>
            </div>
          </div>

        </div>

        <div class="form-grid" style="margin-top:20px;">
          <div class="form-group">
            <label for="default-role">Default New User Role</label>
            <select id="default-role" name="default_role">
              <option>Driver</option><option>Office Staff</option><option>Mechanic</option>
            </select>
          </div>
          <div class="form-group">
            <label for="session-timeout">Session Timeout (minutes)</label>
            <input type="number" id="session-timeout" name="session_timeout" value="30" min="5" max="480">
          </div>
          <div class="form-group">
            <label for="max-trips">Max Trips Per Driver / Day</label>
            <input type="number" id="max-trips" name="max_trips_per_day" value="2" min="1" max="10">
          </div>
          <div class="form-group">
            <label for="timezone">Timezone</label>
            <select id="timezone" name="timezone">
              <option selected>Asia/Kolkata (IST, UTC+5:30)</option>
              <option>UTC</option>
              <option>Asia/Dubai (GST, UTC+4)</option>
            </select>
          </div>
        </div>

        <div style="margin-top:24px;display:flex;gap:12px;">
          <button type="button" class="btn btn-primary" onclick="document.getElementById('successMsg').style.display='block'">Save Settings</button>
          <button type="reset" class="btn btn-secondary">Reset to Defaults</button>
        </div>
      </form>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
