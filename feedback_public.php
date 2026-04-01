<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['feedback_type'] ?? 'suggestion';
    $desc = trim(htmlspecialchars($_POST['description'] ?? ''));

    if (!empty($desc)) {
        $stmt = $conn->prepare("INSERT INTO feedback (feedback_type, description, is_anonymous) VALUES (?, ?, 1)");
        $stmt->bind_param("ss", $type, $desc);
        if ($stmt->execute()) {
            $message = 'Thank you! Your feedback has been submitted.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Feedback — Logistics Portal</title>
  <link rel="stylesheet" href="/WPL/logistics-portal/css/style.css">
  <style>
    body { background: linear-gradient(135deg, #0d1b2a 0%, #1a3a5c 100%); min-height: 100vh; display: flex; flex-direction: column; }
    .pub-nav { background: rgba(13,27,42,.8); padding: 0 40px; height: 56px; display: flex; align-items: center; justify-content: space-between; }
    .pub-nav-brand { color: #17a589; font-size: 18px; font-weight: 700; text-decoration: none; }
    .pub-nav a { color: #b0bec5; font-size: 14px; text-decoration: none; }
    .pub-nav a:hover { color: #fff; }
    .feedback-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
    .feedback-card { background: #fff; border-radius: 10px; padding: 40px; width: 100%; max-width: 540px; box-shadow: 0 8px 32px rgba(0,0,0,.2); }
    .feedback-card h2 { font-size: 22px; color: #0d1b2a; margin-bottom: 6px; }
    .feedback-card .sub { font-size: 14px; color: #6c757d; margin-bottom: 28px; }
    .success-banner { background: #eafaf1; border-left: 4px solid #27ae60; padding: 14px 16px; border-radius: 6px; color: #1e8449; font-size: 14px; margin-bottom: 20px; }
  </style>
</head>
<body>

  <nav class="pub-nav">
    <a href="/WPL/logistics-portal/index.php" class="pub-nav-brand">Logistics Portal</a>
    <a href="/WPL/logistics-portal/login.php">Login &rarr;</a>
  </nav>

  <div class="feedback-wrap">
    <div class="feedback-card">
      <h2>Share Your Feedback</h2>
      <p class="sub">Your input helps us improve. Name is optional — submit anonymously if you prefer.</p>

      <?php if ($message): ?>
        <div class="success-banner"><?= $message ?></div>
      <?php endif; ?>

      <form id="feedbackForm" class="validated-form" method="POST" action="" novalidate>
        <div class="form-group" style="margin-bottom:18px;">
          <label for="fb-name">Your Name <span style="color:#adb5bd;font-weight:400;">(optional)</span></label>
          <input type="text" id="fb-name" name="name" placeholder="e.g. John Doe">
        </div>
        <div class="form-group" style="margin-bottom:18px;">
          <label for="fb-type">Feedback Type *</label>
          <select id="fb-type" name="feedback_type" data-required data-err-id="err-type">
            <option value="">-- Select type --</option>
            <option value="suggestion">General</option>
            <option value="suggestion">Feature Request</option>
            <option value="complaint">Bug / Issue</option>
            <option value="complaint">Complaint</option>
            <option value="appreciation">Compliment</option>
          </select>
          <span class="error-msg" id="err-type"></span>
        </div>
        <div class="form-group" style="margin-bottom:24px;">
          <label for="fb-desc">Description *</label>
          <textarea id="fb-desc" name="description" rows="5" placeholder="Describe your feedback..."
                    data-required data-err-id="err-desc"></textarea>
          <span class="error-msg" id="err-desc"></span>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Submit Feedback</button>
      </form>
    </div>
  </div>

  <script src="/WPL/logistics-portal/js/validation.js"></script>
  <script>
    document.getElementById('feedbackForm').addEventListener('submit', function(e) {
      if (!validateForm('feedbackForm')) e.preventDefault();
    });
  </script>
</body>
</html>
