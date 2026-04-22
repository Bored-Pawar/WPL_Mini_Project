<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';

$message     = '';
$messageType = '';

// Helper to write audit log
function logAction($conn, $action, $target_type, $target_id, $detail) {
    $uid  = currentUserId();
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, target_type, target_id, detail) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issis", $uid, $action, $target_type, $target_id, $detail);
    $stmt->execute();
    $stmt->close();
}

// Fetch user for editing
$editUser = null;
if (isset($_GET['edit_user'])) {
    $edit_id = (int)$_GET['edit_user'];
    $estmt = $conn->prepare("SELECT user_id, name, email, role, username, phone, status FROM users WHERE user_id = ?");
    $estmt->bind_param("i", $edit_id);
    $estmt->execute();
    $editUser = $estmt->get_result()->fetch_assoc();
    $estmt->close();
}

// Handle edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'edit_user') {
    $edit_id  = (int)$_POST['edit_user_id'];
    $name     = trim(htmlspecialchars($_POST['name']));
    $email    = trim(htmlspecialchars($_POST['email']));
    $role     = $_POST['role'];
    $username = trim(htmlspecialchars($_POST['username']));
    $phone    = trim(htmlspecialchars($_POST['phone'] ?? ''));
    $status   = $_POST['status'];

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=?, username=?, password=?, phone=?, status=? WHERE user_id=?");
        $stmt->bind_param("sssssssi", $name, $email, $role, $username, $password, $phone, $status, $edit_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=?, username=?, phone=?, status=? WHERE user_id=?");
        $stmt->bind_param("ssssssi", $name, $email, $role, $username, $phone, $status, $edit_id);
    }

    if ($stmt->execute()) {
        $message     = 'User "' . htmlspecialchars($name) . '" updated successfully!';
        $messageType = 'success';
        logAction($conn, 'user_updated', 'user', $edit_id, "Updated user $username ($role)");
        $editUser    = null;
    } else {
        $message     = ($conn->errno === 1062) ? 'Username already exists. Choose a different username.' : 'Error updating user: ' . $conn->error;
        $messageType = 'danger';
    }
    $stmt->close();
}

// Handle delete
if (isset($_GET['delete_user'])) {
    $del_id = (int)$_GET['delete_user'];
    if ($del_id === (int)currentUserId()) {
        $message     = 'You cannot delete your own account.';
        $messageType = 'danger';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $del_id);
        if ($stmt->execute() && $conn->affected_rows > 0) {
            $message     = 'User deleted successfully.';
            $messageType = 'success';
            logAction($conn, 'user_deleted', 'user', $del_id, "Deleted user ID $del_id");
        } else {
            $message     = 'Cannot delete this user — they have associated trip records.';
            $messageType = 'danger';
        }
        $stmt->close();
    }
}

// Handle add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'add_user') {
    $name     = trim(htmlspecialchars($_POST['name']));
    $email    = trim(htmlspecialchars($_POST['email']));
    $role     = $_POST['role'];
    $username = trim(htmlspecialchars($_POST['username']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone    = trim(htmlspecialchars($_POST['phone'] ?? ''));

    $stmt = $conn->prepare("INSERT INTO users (name, email, role, username, password, phone) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $name, $email, $role, $username, $password, $phone);

    if ($stmt->execute()) {
        $new_id      = $conn->insert_id;
        $message     = 'User "' . htmlspecialchars($name) . '" added successfully!';
        $messageType = 'success';
        logAction($conn, 'user_added', 'user', $new_id, "Added user $username ($role)");
    } else {
        $message     = ($conn->errno === 1062) ? 'Username already exists. Choose a different username.' : 'Error adding user: ' . $conn->error;
        $messageType = 'danger';
    }
    $stmt->close();
}

$totalCount = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$users = $conn->query("SELECT user_id, name, role, username, email, phone, status FROM users ORDER BY created_at DESC");

$pageTitle   = 'Manage Users';
$currentPage = 'manage_users.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '
.tab-nav{display:flex;gap:0;margin-bottom:28px;border-bottom:2px solid #dee2e6;}
.tab-btn{padding:10px 28px;font-size:14px;font-weight:600;color:#6c757d;background:none;border:none;cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-2px;transition:color .15s,border-color .15s;}
.tab-btn.active{color:#17a589;border-bottom-color:#17a589;}
.tab-btn:hover:not(.active){color:#0d1b2a;}
.tab-pane{display:none;}
.tab-pane.active{display:block;}
#tab-edit{display:none;}
';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">Manage Users <span><?= $totalCount ?> total</span></h1>

    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType ?>" style="margin-bottom:20px;"><?= $message ?></div>
    <?php endif; ?>

    <div class="tab-nav">
      <button class="tab-btn" id="tab-add" onclick="showTab('add')">Add User</button>
      <button class="tab-btn" id="tab-list" onclick="showTab('list')">All Users</button>
      <button class="tab-btn" id="tab-edit" onclick="showTab('edit')">Edit User</button>
    </div>

    <!-- ADD USER TAB -->
    <div id="pane-add" class="tab-pane">
      <div class="card" style="max-width:680px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">New User Registration</div>
        <form id="addUserForm" method="POST" action="" novalidate>
          <input type="hidden" name="form_type" value="add_user">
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
            <button type="button" class="btn btn-secondary" onclick="showTab('list')">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <!-- EDIT USER TAB -->
    <div id="pane-edit" class="tab-pane">
      <div class="card" style="max-width:680px;margin:0 auto;padding:32px 40px;">
        <div class="card-header">Edit User</div>
        <?php if ($editUser): ?>
        <form id="editUserForm" method="POST" action="" novalidate>
          <input type="hidden" name="form_type" value="edit_user">
          <input type="hidden" name="edit_user_id" value="<?= $editUser['user_id'] ?>">
          <div class="form-grid">
            <div class="form-group">
              <label for="edit-fullname">Full Name *</label>
              <input type="text" id="edit-fullname" name="name"
                     value="<?= htmlspecialchars($editUser['name']) ?>"
                     data-required data-err-id="err-edit-fullname">
              <span class="error-msg" id="err-edit-fullname"></span>
            </div>
            <div class="form-group">
              <label for="edit-email">Email Address *</label>
              <input type="email" id="edit-email" name="email"
                     value="<?= htmlspecialchars($editUser['email'] ?? '') ?>"
                     data-required data-type="email" data-err-id="err-edit-email">
              <span class="error-msg" id="err-edit-email"></span>
            </div>
            <div class="form-group">
              <label for="edit-role">Role *</label>
              <select id="edit-role" name="role" data-required data-err-id="err-edit-role">
                <option value="">-- Select role --</option>
                <option value="admin"    <?= $editUser['role']==='admin'    ? 'selected' : '' ?>>Admin</option>
                <option value="office"   <?= $editUser['role']==='office'   ? 'selected' : '' ?>>Office Staff</option>
                <option value="driver"   <?= $editUser['role']==='driver'   ? 'selected' : '' ?>>Driver</option>
                <option value="mechanic" <?= $editUser['role']==='mechanic' ? 'selected' : '' ?>>Mechanic</option>
              </select>
              <span class="error-msg" id="err-edit-role"></span>
            </div>
            <div class="form-group">
              <label for="edit-status">Status *</label>
              <select id="edit-status" name="status">
                <option value="active"   <?= $editUser['status']==='active'   ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $editUser['status']==='inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>
            <div class="form-group">
              <label for="edit-phone">Phone Number</label>
              <input type="tel" id="edit-phone" name="phone"
                     value="<?= htmlspecialchars($editUser['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="edit-username">Username *</label>
              <input type="text" id="edit-username" name="username"
                     value="<?= htmlspecialchars($editUser['username']) ?>"
                     data-required data-err-id="err-edit-username">
              <span class="error-msg" id="err-edit-username"></span>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
              <label for="edit-password">New Password <small style="color:#adb5bd;">(leave blank to keep current)</small></label>
              <input type="password" id="edit-password" name="password"
                     placeholder="Min. 6 characters or leave blank">
            </div>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="manage_users.php#list" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
        <?php else: ?>
          <p style="color:#6c757d;margin-top:16px;">No user selected. Click <strong>Edit</strong> next to a user in the All Users tab.</p>
          <a href="#list" class="btn btn-secondary" onclick="showTab('list');return false;" style="margin-top:16px;">Go to All Users</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- ALL USERS TAB -->
    <div id="pane-list" class="tab-pane">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
          <input type="text" placeholder="Search..." data-search-table="usersTable" style="width:280px;">
          <button class="btn btn-primary btn-sm" onclick="showTab('add')">+ Add User</button>
        </div>
        <div class="table-wrapper">
          <table id="usersTable">
            <thead>
              <tr><th>#</th><th>Name</th><th>Role</th><th>Username</th><th>Email</th><th>Phone</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
              <?php while ($row = $users->fetch_assoc()): ?>
              <tr>
                <td><?= $row['user_id'] ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= ucfirst($row['role']) ?></td>
                <td><?= htmlspecialchars($row['username']) ?></td>
                <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['phone'] ?? '-') ?></td>
                <td>
                  <span class="badge" style="background-color:<?= $row['status'] === 'active' ? '#27ae60' : '#e74c3c' ?>;">
                    <?= ucfirst($row['status']) ?>
                  </span>
                </td>
                <td style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                  <a href="?edit_user=<?= $row['user_id'] ?>#edit"
                     class="btn btn-secondary btn-sm"
                     onclick="showEditTab()">
                    Edit
                  </a>
                  <?php if ($row['user_id'] !== (int)currentUserId()): ?>
                    <a href="?delete_user=<?= $row['user_id'] ?>#list"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Delete <?= htmlspecialchars(addslashes($row['name'])) ?>? This cannot be undone.')">
                      Delete
                    </a>
                  <?php else: ?>
                    <span style="font-size:12px;color:#adb5bd;">You</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </main>

  <script>
    function showTab(name) {
      document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.remove('active'); });
      document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
      document.getElementById('pane-' + name).classList.add('active');
      document.getElementById('tab-' + name).classList.add('active');
    }
    function showEditTab() {
      document.getElementById('tab-edit').style.display = 'inline-block';
    }
    (function() {
      var hash = window.location.hash;
      <?php if (isset($_GET['edit_user']) && $editUser): ?>
        document.getElementById('tab-edit').style.display = 'inline-block';
        showTab('edit');
      <?php elseif ($messageType === 'success' && strpos($message, 'updated') !== false): ?>
        showTab('list');
      <?php elseif ($messageType === 'success'): ?>
        showTab('list');
      <?php elseif ($messageType === 'danger' && isset($_POST['form_type']) && $_POST['form_type'] === 'edit_user'): ?>
        document.getElementById('tab-edit').style.display = 'inline-block';
        showTab('edit');
      <?php elseif ($messageType === 'danger'): ?>
        showTab('<?= (isset($_GET['delete_user'])) ? 'list' : 'add' ?>');
      <?php else: ?>
        showTab(hash === '#list' ? 'list' : (hash === '#edit' ? 'edit' : 'add'));
      <?php endif; ?>
    })();
    document.getElementById('addUserForm').addEventListener('submit', function(e) {
      if (!validateForm('addUserForm')) e.preventDefault();
    });
    var editForm = document.getElementById('editUserForm');
    if (editForm) {
      editForm.addEventListener('submit', function(e) {
        if (!validateForm('editUserForm')) e.preventDefault();
      });
    }
  </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
