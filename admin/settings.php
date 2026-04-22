<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';

$message     = '';
$messageType = '';

// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'save_settings') {
    $keys = ['email_notifications','trip_alerts','maintenance_reminders','default_role','session_timeout','max_trips_per_day','timezone'];
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($keys as $key) {
        // Checkboxes send nothing when unchecked, so default to 0
        $val = isset($_POST[$key]) ? trim($_POST[$key]) : '0';
        $stmt->bind_param("ss", $key, $val);
        $stmt->execute();
    }
    $stmt->close();
    $message     = 'Settings saved successfully!';
    $messageType = 'success';
}

// Load current settings
$settingsRaw = $conn->query("SELECT setting_key, setting_value FROM settings");
$settings    = [];
while ($row = $settingsRaw->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$pageTitle   = 'System Settings';
$currentPage = 'settings.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">System Settings</h1>

    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType ?>" style="margin-bottom:20px;"><?= $message ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:600px;margin:0 auto;padding:32px 40px;">
      <div class="card-header">General Settings</div>
      <form id="settingsForm" method="POST" action="">
        <input type="hidden" name="form_type" value="save_settings">
        <div class="form-grid single">

          <div class="form-group" style="flex-direction:row;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f0f0f0;">
            <input type="checkbox" id="email-notify" name="email_notifications" value="1"
                   <?= ($settings['email_notifications'] ?? '1') === '1' ? 'checked' : '' ?>
                   style="width:auto;accent-color:#17a589;width:16px;height:16px;">
            <div>
              <label for="email-notify" style="font-size:14px;cursor:pointer;">Enable Email Notifications</label>
              <div style="font-size:12px;color:#6c757d;margin-top:2px;">Send email alerts for new trips, maintenance requests, and system events.</div>
            </div>
          </div>

          <div class="form-group" style="flex-direction:row;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f0f0f0;">
            <input type="checkbox" id="trip-alerts" name="trip_alerts" value="1"
                   <?= ($settings['trip_alerts'] ?? '0') === '1' ? 'checked' : '' ?>
                   style="width:auto;accent-color:#17a589;width:16px;height:16px;">
            <div>
              <label for="trip-alerts" style="font-size:14px;cursor:pointer;">Trip Delay Alerts</label>
              <div style="font-size:12px;color:#6c757d;margin-top:2px;">Automatically flag trips that exceed expected delivery time.</div>
            </div>
          </div>

          <div class="form-group" style="flex-direction:row;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f0f0f0;">
            <input type="checkbox" id="maintenance-remind" name="maintenance_reminders" value="1"
                   <?= ($settings['maintenance_reminders'] ?? '1') === '1' ? 'checked' : '' ?>
                   style="width:auto;accent-color:#17a589;width:16px;height:16px;">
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
              <?php foreach (['driver'=>'Driver','office'=>'Office Staff','mechanic'=>'Mechanic'] as $val => $label): ?>
                <option value="<?= $val ?>" <?= ($settings['default_role'] ?? 'driver') === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="session-timeout">Session Timeout (minutes)</label>
            <input type="number" id="session-timeout" name="session_timeout"
                   value="<?= htmlspecialchars($settings['session_timeout'] ?? '30') ?>" min="5" max="480">
          </div>
          <div class="form-group">
            <label for="max-trips">Max Trips Per Driver / Day</label>
            <input type="number" id="max-trips" name="max_trips_per_day"
                   value="<?= htmlspecialchars($settings['max_trips_per_day'] ?? '2') ?>" min="1" max="10">
          </div>
          <div class="form-group">
            <label for="timezone">Timezone</label>
            <select id="timezone" name="timezone">
              <?php
              $tzOptions = ['Asia/Kolkata' => 'Asia/Kolkata (IST, UTC+5:30)', 'UTC' => 'UTC', 'Asia/Dubai' => 'Asia/Dubai (GST, UTC+4)'];
              foreach ($tzOptions as $val => $label): ?>
                <option value="<?= $val ?>" <?= ($settings['timezone'] ?? 'Asia/Kolkata') === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div style="margin-top:24px;display:flex;gap:12px;">
          <button type="submit" class="btn btn-primary">Save Settings</button>
          <button type="reset" class="btn btn-secondary">Reset to Defaults</button>
        </div>
      </form>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
