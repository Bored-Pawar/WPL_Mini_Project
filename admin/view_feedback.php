<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';

$pageTitle   = 'View Feedback';
$currentPage = 'view_feedback.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '
.badge-complaint{background-color:#e74c3c;}
.badge-suggestion{background-color:#2980b9;}
.badge-appreciation{background-color:#27ae60;}
tbody tr[data-clickable]{cursor:pointer;}
tbody tr[data-clickable]:hover td{background-color:#f0faf8;}
tbody tr.row-selected td{background-color:#e8f8f5 !important;outline:2px solid #17a589;}
.detail-panel{background:#fff;border-left:4px solid #17a589;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.08);padding:20px 24px;margin-top:16px;}
.detail-panel .dp-title{font-size:13px;font-weight:700;color:#17a589;text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;}
.detail-panel .dp-close{background:none;border:none;font-size:18px;color:#adb5bd;cursor:pointer;line-height:1;}
.detail-panel .dp-close:hover{color:#e74c3c;}
.detail-panel .dp-row{display:flex;gap:12px;margin-bottom:10px;font-size:14px;}
.detail-panel .dp-label{min-width:130px;font-weight:600;color:#6c757d;}
.detail-panel .dp-value{color:#212529;flex:1;white-space:pre-wrap;}
.dp-hint{font-size:12px;color:#adb5bd;margin-top:10px;text-align:center;}
';

$feedback = $conn->query("
    SELECT f.feedback_id, f.feedback_type, f.description, f.is_anonymous,
           f.submitted_at, u.name AS user_name
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.user_id
    ORDER BY f.submitted_at DESC
");

$totalCount = $conn->query("SELECT COUNT(*) as c FROM feedback")->fetch_assoc()['c'];

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Feedback <span><?= $totalCount ?> total</span></h1>

    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <input type="text" placeholder="Search feedback..." data-search-table="feedbackTable" style="width:280px;">
      </div>
      <div class="table-wrapper">
        <table id="feedbackTable">
          <thead>
            <tr><th>#</th><th>Type</th><th>Submitted By</th><th>Description</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php if ($feedback && $feedback->num_rows > 0):
              while ($row = $feedback->fetch_assoc()): ?>
            <tr data-clickable
                data-id="FBK-<?= str_pad($row['feedback_id'], 3, '0', STR_PAD_LEFT) ?>"
                data-type="<?= ucfirst($row['feedback_type']) ?>"
                data-by="<?= $row['is_anonymous'] ? 'Anonymous' : htmlspecialchars($row['user_name'] ?? 'Unknown') ?>"
                data-desc="<?= htmlspecialchars($row['description']) ?>"
                data-date="<?= date('d M Y, h:i A', strtotime($row['submitted_at'])) ?>">
              <td><?= $row['feedback_id'] ?></td>
              <td>
                <span class="badge badge-<?= $row['feedback_type'] ?>">
                  <?= ucfirst($row['feedback_type']) ?>
                </span>
              </td>
              <td>
                <?php if ($row['is_anonymous']): ?>
                  <span style="color:#adb5bd;font-style:italic;">Anonymous</span>
                <?php else: ?>
                  <?= htmlspecialchars($row['user_name'] ?? 'Unknown') ?>
                <?php endif; ?>
              </td>
              <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($row['description']) ?></td>
              <td style="white-space:nowrap;"><?= date('d M Y, h:i A', strtotime($row['submitted_at'])) ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="5" style="color:#adb5bd;text-align:center;">No feedback submitted yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <p class="dp-hint">Click any row to read the full feedback.</p>
    </div>

    <!-- FEEDBACK DETAIL PANEL -->
    <div class="detail-panel" id="fb-detail" style="display:none;">
      <div class="dp-title">
        <span id="fb-detail-id"></span>
        <button class="dp-close" onclick="closeDetail()" title="Close">&times;</button>
      </div>
      <div class="dp-row">
        <span class="dp-label">Type</span>
        <span class="dp-value" id="fb-detail-type"></span>
      </div>
      <div class="dp-row">
        <span class="dp-label">Submitted By</span>
        <span class="dp-value" id="fb-detail-by"></span>
      </div>
      <div class="dp-row">
        <span class="dp-label">Date</span>
        <span class="dp-value" id="fb-detail-date"></span>
      </div>
      <div class="dp-row">
        <span class="dp-label">Description</span>
        <span class="dp-value" id="fb-detail-desc"></span>
      </div>
    </div>

  </main>

  <script>
    function closeDetail() {
      document.getElementById('fb-detail').style.display = 'none';
      document.querySelectorAll('#feedbackTable tbody tr').forEach(function(r){ r.classList.remove('row-selected'); });
    }

    document.querySelectorAll('#feedbackTable tbody tr[data-clickable]').forEach(function(row) {
      row.addEventListener('click', function() {
        document.querySelectorAll('#feedbackTable tbody tr').forEach(function(r){ r.classList.remove('row-selected'); });
        this.classList.add('row-selected');
        var panel = document.getElementById('fb-detail');
        document.getElementById('fb-detail-id').textContent   = this.dataset.id + ' — Full Feedback';
        document.getElementById('fb-detail-type').textContent = this.dataset.type;
        document.getElementById('fb-detail-by').textContent   = this.dataset.by;
        document.getElementById('fb-detail-date').textContent = this.dataset.date;
        document.getElementById('fb-detail-desc').textContent = this.dataset.desc;
        panel.style.display = 'block';
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
