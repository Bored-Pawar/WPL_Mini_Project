<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$message     = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../config/database.php';

    $name     = trim(htmlspecialchars($_POST['name']));
    $email    = trim(htmlspecialchars($_POST['email']));
    $role     = $_POST['role'];
    $username = trim(htmlspecialchars($_POST['username']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone    = trim(htmlspecialchars($_POST['phone'] ?? ''));

    $stmt = $conn->prepare("INSERT INTO users (name, email, role, username, password, phone) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $name, $email, $role, $username, $password, $phone);

    if ($stmt->execute()) {
        $message     = 'User added successfully!';
        $messageType = 'success';
    } else {
        if ($conn->errno === 1062) {
            $message = 'Username already exists. Choose a different username.';
        } else {
            $message = 'Error adding user: ' . $conn->error;
        }
        $messageType = 'danger';
    }
    $stmt->close();
}

$pageTitle   = 'Add User';
$currentPage = 'add_user.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Add New User</h1>

    <div class="card" style="max-width:680px;margin:0 auto;padding:32px 40px;">
      <div class="card-header">User Registration Form</div>

      <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= $message ?></div>
      <?php endif; ?>

      <form id="addUserForm" method="POST" action="" novalidate>
        <div class="form-grid">

          <div class="form-group">
            <label for="fullname">Full Name *</label>
            <input type="text" id="fullname" name="name" placeholder="e.g. Raj Kumar"
                   data-required data-err-id="err-fullname">
            <span class="error-msg" id="err-fullname"></span>
          </div>

          <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" placeholder="e.g. raj@company.com"
                   data-required data-type="email" data-err-id="err-email">
            <span class="error-msg" id="err-email"></span>
          </div>

          <div class="form-group">
            <label for="role">Role *</label>
            <select id="role" name="role" data-required data-err-id="err-role">
              <option value="">-- Select role --</option>
              <option value="admin">Admin</option>
              <option value="office">Office Staff</option>
              <option value="driver">Driver</option>
              <option value="mechanic">Mechanic</option>
            </select>
            <span class="error-msg" id="err-role"></span>
          </div>

          <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" placeholder="e.g. 9876543210">
          </div>

          <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" placeholder="e.g. raj_k"
                   data-required data-err-id="err-username">
            <span class="error-msg" id="err-username"></span>
          </div>

          <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" placeholder="Min. 6 characters"
                   data-required data-type="minlen" data-min="6" data-err-id="err-password">
            <span class="error-msg" id="err-password"></span>
          </div>

        </div>

        <div style="margin-top:24px;display:flex;gap:12px;">
          <button type="submit" class="btn btn-primary">Create User</button>
          <a href="/WPL/logistics-portal/admin/manage_users.php" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>

  </main>

  <script>
    document.getElementById('addUserForm').addEventListener('submit', function(e) {
      if (!validateForm('addUserForm')) e.preventDefault();
    });
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
