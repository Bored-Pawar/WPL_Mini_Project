<?php
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin', 'office', 'driver', 'mechanic']);
require_once __DIR__ . '/../config/database.php';

$message     = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid     = (int)currentUserId();
    $fb_type = $_POST['feedback_type'];
    $subject = trim(htmlspecialchars($_POST['subject'] ?? ''));
    $desc    = trim(htmlspecialchars($_POST['description'] ?? ''));
    $full_desc = $subject ? "Subject: $subject\n$desc" : $desc;

    $stmt = $conn->prepare("INSERT INTO feedback (user_id, feedback_type, description, is_anonymous) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("iss", $uid, $fb_type, $full_desc);
    if ($stmt->execute()) {
        $message     = 'Feedback submitted successfully!';
        $messageType = 'success';
    } else {
        $message     = 'Failed to submit feedback. Please try again.';
        $messageType = 'danger';
    }
    $stmt->close();
}

$pageTitle   = 'Feedback';
$currentPage = 'feedback.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Feedback</h1>

    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType ?>" style="margin-bottom:20px;"><?= $message ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:580px;margin:0 auto;padding:32px 40px;">
      <div class="card-header">Submit Feedback</div>
      <form id="feedbackForm" method="POST" action="" novalidate>
        <div class="form-grid single">
          <div class="form-group">
            <label for="fb-type">Feedback Type *</label>
            <select id="fb-type" name="feedback_type" data-required data-err-id="err-fb-type">
              <option value="">-- Select type --</option>
              <option value="complaint">Complaint</option>
              <option value="suggestion">Suggestion</option>
              <option value="appreciation">Appreciation</option>
            </select>
            <span class="error-msg" id="err-fb-type"></span>
          </div>
          <div class="form-group">
            <label for="fb-subject">Subject *</label>
            <input type="text" id="fb-subject" name="subject" placeholder="Brief summary of your feedback"
                   data-required data-err-id="err-subject">
            <span class="error-msg" id="err-subject"></span>
          </div>
          <div class="form-group">
            <label for="fb-desc">Description *</label>
            <textarea id="fb-desc" name="description" rows="5"
                      placeholder="Provide details about your feedback..."
                      data-required data-err-id="err-fb-desc"></textarea>
            <span class="error-msg" id="err-fb-desc"></span>
          </div>
        </div>
        <div style="margin-top:24px;">
          <button type="submit" class="btn btn-primary">Submit Feedback</button>
        </div>
      </form>
    </div>

  </main>

  <script>
    document.getElementById('feedbackForm').addEventListener('submit', function(e) {
      if (!validateForm('feedbackForm')) e.preventDefault();
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
