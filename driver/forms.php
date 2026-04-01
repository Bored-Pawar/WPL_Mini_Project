<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('driver');
require_once __DIR__ . '/../config/database.php';

$uid = currentUserId();

$reportMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'report') {
    $trip_id  = (int)$_POST['trip_id'];
    $fuel     = (float)$_POST['fuel_used'];
    $distance = (float)$_POST['distance'];
    $issues   = trim(htmlspecialchars($_POST['issues'] ?? ''));

    $stmt = $conn->prepare("INSERT INTO trip_reports (trip_id, fuel_used, distance_km, issues) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("idds", $trip_id, $fuel, $distance, $issues);

    if ($stmt->execute()) {
        $conn->query("UPDATE trips SET status='completed' WHERE trip_id=$trip_id");
        $reportMessage = 'success';
    } else {
        $reportMessage = 'error';
    }
    $stmt->close();
}

$unreportedTrips = $conn->query("
    SELECT t.trip_id, t.route_from, t.route_to, t.scheduled_date
    FROM trips t
    LEFT JOIN trip_reports tr ON t.trip_id = tr.trip_id
    WHERE t.driver_id = $uid AND tr.report_id IS NULL
    ORDER BY t.scheduled_date DESC
");

$pageTitle   = 'Forms';
$currentPage = 'forms.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '
.forms-search{margin-bottom:24px;}
.forms-search input{width:100%;max-width:420px;padding:10px 16px;font-size:15px;border:1px solid #dee2e6;border-radius:6px;outline:none;transition:border-color .15s,box-shadow .15s;}
.forms-search input:focus{border-color:#17a589;box-shadow:0 0 0 3px rgba(23,165,137,.15);}
.tile-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;}
.form-tile{background:#fff;border-top:4px solid #17a589;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.1);padding:40px 28px;cursor:pointer;transition:transform .18s,box-shadow .18s;min-height:190px;display:flex;flex-direction:column;justify-content:center;}
.form-tile:hover{transform:translateY(-5px);box-shadow:0 8px 24px rgba(0,0,0,.15);}
.form-tile.hidden{display:none;}
.form-tile h2{font-size:20px;font-weight:700;color:#0d1b2a;margin-bottom:10px;}
.form-tile p{font-size:13px;color:#6c757d;line-height:1.6;margin-bottom:18px;}
.form-tile .tile-cta{font-size:13px;font-weight:600;color:#17a589;}
.no-tiles-msg{display:none;color:#6c757d;font-size:14px;padding:20px 0;}
.back-row{display:flex;align-items:center;gap:16px;margin-bottom:20px;}
.back-row h2{font-size:20px;font-weight:700;color:#0d1b2a;}
@media(max-width:768px){.tile-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:480px){.tile-grid{grid-template-columns:1fr;}}
';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Forms</h1>

    <!-- SELECTION VIEW -->
    <div id="selection-view">
      <div class="forms-search">
        <input type="text" id="tileSearch" placeholder="Search forms..." autocomplete="off">
      </div>
      <div class="tile-grid" id="tileGrid">
        <div class="form-tile" id="tile-report" data-label="submit report trip" onclick="showForm('report-view')">
          <h2>Submit Report</h2>
          <p>Log the details of a completed trip — fuel used, distance covered, and any issues encountered on the road.</p>
          <span class="tile-cta">Click to open &rarr;</span>
        </div>
        <div class="form-tile" id="tile-expenses" data-label="expenses log cost fuel toll food" onclick="showForm('expenses-view')">
          <h2>Expenses</h2>
          <p>Record trip-related costs such as fuel, toll charges, food, and other on-road expenditure.</p>
          <span class="tile-cta">Click to open &rarr;</span>
        </div>
        <div class="form-tile" id="tile-feedback" data-label="feedback complaint suggestion appreciation" onclick="showForm('feedback-view')">
          <h2>Feedback</h2>
          <p>Share a complaint, suggestion, or appreciation with the office. Your feedback helps improve operations.</p>
          <span class="tile-cta">Click to open &rarr;</span>
        </div>
      </div>
      <p class="no-tiles-msg" id="noTilesMsg">No forms match your search.</p>
    </div>

    <!-- TRIP REPORT -->
    <div id="report-view" style="display:none;">
      <div class="back-row">
        <button class="btn btn-secondary" onclick="showSelection()">&larr; Back</button>
        <h2>Submit Trip Report</h2>
      </div>
      <div class="card" style="max-width:620px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">Trip Completion Report</div>
        <?php if ($reportMessage === 'success'): ?>
          <div class="alert alert-success">Report submitted successfully!</div>
        <?php elseif ($reportMessage === 'error'): ?>
          <div class="alert alert-danger">Failed to submit report. Please try again.</div>
        <?php endif; ?>
        <form id="reportForm" method="POST" action="" novalidate>
          <input type="hidden" name="form_type" value="report">
          <div class="form-grid single">
            <div class="form-group">
              <label for="trip-sel">Select Trip *</label>
              <select id="trip-sel" name="trip_id" data-required data-err-id="err-trip">
                <option value="">-- Select trip --</option>
                <?php while ($t = $unreportedTrips->fetch_assoc()): ?>
                  <option value="<?= $t['trip_id'] ?>">TRP-<?= str_pad($t['trip_id'], 3, '0', STR_PAD_LEFT) ?> &mdash; <?= htmlspecialchars($t['route_from']) ?> to <?= htmlspecialchars($t['route_to']) ?> (<?= $t['scheduled_date'] ?>)</option>
                <?php endwhile; ?>
              </select>
              <span class="error-msg" id="err-trip"></span>
            </div>
          </div>
          <div class="form-grid" style="margin-top:18px;">
            <div class="form-group">
              <label for="fuel-used">Fuel Used (Litres) *</label>
              <input type="number" id="fuel-used" name="fuel_used" placeholder="e.g. 45" min="0" step="0.1" data-required data-err-id="err-fuel">
              <span class="error-msg" id="err-fuel"></span>
            </div>
            <div class="form-group">
              <label for="distance">Distance Covered (km) *</label>
              <input type="number" id="distance" name="distance" placeholder="e.g. 152" min="0" data-required data-err-id="err-dist">
              <span class="error-msg" id="err-dist"></span>
            </div>
            <div class="form-group full">
              <label for="issues">Issues / Observations</label>
              <textarea id="issues" name="issues" placeholder="Describe any vehicle issues, road conditions, or delivery problems..."></textarea>
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Submit Report</button>
            <button type="button" class="btn btn-secondary" onclick="showSelection()">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- EXPENSES -->
    <div id="expenses-view" style="display:none;">
      <div class="back-row">
        <button class="btn btn-secondary" onclick="showSelection()">&larr; Back</button>
        <h2>Log Expenses</h2>
      </div>
      <div class="card" style="max-width:620px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">Log a New Expense</div>
        <div class="alert alert-success" id="expenseSuccess" style="display:none;">Expense logged successfully!</div>
        <form id="expenseForm" novalidate>
          <div class="form-grid">
            <div class="form-group full">
              <label for="exp-trip">Trip *</label>
              <select id="exp-trip" name="trip" data-required data-err-id="err-exp-trip">
                <option value="">-- Select trip --</option>
                <option>TRP-001 — Mumbai to Pune</option>
                <option>TRP-004 — Pune to Kolhapur</option>
              </select>
              <span class="error-msg" id="err-exp-trip"></span>
            </div>
            <div class="form-group">
              <label for="exp-amount">Amount (Rs.) *</label>
              <input type="number" id="exp-amount" name="amount" placeholder="e.g. 850" min="0" data-required data-err-id="err-amount">
              <span class="error-msg" id="err-amount"></span>
            </div>
            <div class="form-group">
              <label for="exp-category">Category *</label>
              <select id="exp-category" name="category" data-required data-err-id="err-cat">
                <option value="">-- Select category --</option>
                <option>Fuel</option><option>Toll</option><option>Food</option><option>Other</option>
              </select>
              <span class="error-msg" id="err-cat"></span>
            </div>
            <div class="form-group full">
              <label for="exp-desc">Description</label>
              <input type="text" id="exp-desc" name="description" placeholder="e.g. Toll at Khopoli gate">
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Log Expense</button>
            <button type="button" class="btn btn-secondary" onclick="showSelection()">Cancel</button>
          </div>
        </form>
      </div>
      <div class="card" style="margin-top:24px;">
        <div class="card-header">Recent Expenses</div>
        <table>
          <thead><tr><th>Date</th><th>Trip</th><th>Category</th><th>Amount (Rs.)</th><th>Description</th></tr></thead>
          <tbody>
            <tr><td>2026-03-28</td><td>TRP-001</td><td>Toll</td><td>420</td><td>Khopoli expressway toll</td></tr>
            <tr><td>2026-03-28</td><td>TRP-001</td><td>Fuel</td><td>3,200</td><td>Diesel refill at HP pump, Khopoli</td></tr>
            <tr><td>2026-03-20</td><td>TRP-004</td><td>Food</td><td>180</td><td>Lunch at Dhaba, Satara bypass</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- FEEDBACK -->
    <div id="feedback-view" style="display:none;">
      <div class="back-row">
        <button class="btn btn-secondary" onclick="showSelection()">&larr; Back</button>
        <h2>Submit Feedback</h2>
      </div>
      <div class="card" style="max-width:580px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">Driver Feedback Form</div>
        <div class="alert alert-success" id="feedbackSuccess" style="display:none;">Feedback submitted successfully!</div>
        <form id="feedbackForm" novalidate>
          <div class="form-grid single">
            <div class="form-group">
              <label for="fb-type">Feedback Type *</label>
              <select id="fb-type" name="type" data-required data-err-id="err-fb-type">
                <option value="">-- Select type --</option>
                <option>Complaint</option><option>Suggestion</option><option>Appreciation</option>
              </select>
              <span class="error-msg" id="err-fb-type"></span>
            </div>
            <div class="form-group">
              <label for="fb-subject">Subject *</label>
              <input type="text" id="fb-subject" name="subject" placeholder="Brief summary of your feedback" data-required data-err-id="err-subject">
              <span class="error-msg" id="err-subject"></span>
            </div>
            <div class="form-group">
              <label for="fb-desc">Description *</label>
              <textarea id="fb-desc" name="description" rows="5" placeholder="Provide details about your feedback..." data-required data-err-id="err-fb-desc"></textarea>
              <span class="error-msg" id="err-fb-desc"></span>
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Submit Feedback</button>
            <button type="button" class="btn btn-secondary" onclick="showSelection()">Cancel</button>
          </div>
        </form>
      </div>
    </div>

  </main>

  <script>
    var allViews = ['selection-view','report-view','expenses-view','feedback-view'];
    function showForm(id) {
      allViews.forEach(function(v){ document.getElementById(v).style.display=(v===id)?'block':'none'; });
    }
    function showSelection() {
      allViews.forEach(function(v){ document.getElementById(v).style.display=(v==='selection-view')?'block':'none'; });
    }
    document.getElementById('tileSearch').addEventListener('input', function() {
      var q = this.value.trim().toLowerCase();
      var tiles = document.querySelectorAll('.form-tile');
      var visible = 0;
      tiles.forEach(function(tile) {
        var label = tile.dataset.label + ' ' + tile.querySelector('h2').textContent.toLowerCase();
        if (!q || label.includes(q)) { tile.classList.remove('hidden'); visible++; }
        else { tile.classList.add('hidden'); }
      });
      document.getElementById('noTilesMsg').style.display = (visible===0)?'block':'none';
    });
    (function() {
      var map = {'#report':'report-view','#expenses':'expenses-view','#feedback':'feedback-view'};
      var t = map[window.location.hash];
      if (t) showForm(t);
    })();
    <?php if ($reportMessage): ?>
    document.addEventListener('DOMContentLoaded', function(){ showForm('report-view'); });
    <?php endif; ?>
    document.getElementById('reportForm').addEventListener('submit', function(e) {
      if (!validateForm('reportForm')) e.preventDefault();
    });
    document.getElementById('expenseForm').addEventListener('submit', function(e) {
      e.preventDefault();
      if (validateForm('expenseForm')) { this.reset(); document.getElementById('expenseSuccess').style.display='block'; }
    });
    document.getElementById('feedbackForm').addEventListener('submit', function(e) {
      e.preventDefault();
      if (validateForm('feedbackForm')) { this.reset(); document.getElementById('feedbackSuccess').style.display='block'; }
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
