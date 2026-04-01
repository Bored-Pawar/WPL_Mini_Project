<?php
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin', 'office', 'driver', 'mechanic']);

$user = getCurrentUserData();

$pageTitle   = 'Profile';
$currentPage = 'profile.php';
$userRole    = getUserRole();
$userName    = currentUserName();
$extraStyles = '';

include __DIR__ . '/../includes/header.php';
?>

    <h1 class="page-title">My Profile</h1>

    <div class="card profile-card">
      <div class="card-header">Account Information</div>

      <div class="profile-avatar">
        <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 1) . (strpos($user['name'], ' ') !== false ? substr($user['name'], strpos($user['name'], ' ') + 1, 1) : ''))) ?>
      </div>

      <div class="profile-field">
        <span class="pf-label">Full Name</span>
        <span class="pf-value"><?= htmlspecialchars($user['name']) ?></span>
      </div>
      <div class="profile-field">
        <span class="pf-label">Username</span>
        <span class="pf-value"><?= htmlspecialchars($user['username']) ?></span>
      </div>
      <div class="profile-field">
        <span class="pf-label">Email Address</span>
        <span class="pf-value"><?= htmlspecialchars($user['email']) ?></span>
      </div>
      <div class="profile-field">
        <span class="pf-label">Role</span>
        <span class="pf-value">
          <span class="badge" style="background-color:#2980b9;"><?= htmlspecialchars(ucfirst($user['role'])) ?></span>
        </span>
      </div>
      <div class="profile-field">
        <span class="pf-label">Phone</span>
        <span class="pf-value"><?= htmlspecialchars($user['phone']) ?></span>
      </div>
      <div class="profile-field">
        <span class="pf-label">Member Since</span>
        <span class="pf-value">January 2025</span>
      </div>
      <div class="profile-field">
        <span class="pf-label">Last Login</span>
        <span class="pf-value">31 Mar 2026, 09:02 AM</span>
      </div>

      <div style="margin-top:24px;">
        <a href="#" class="btn btn-primary">Edit Profile</a>
        <a href="#" class="btn btn-secondary" style="margin-left:10px;">Change Password</a>
      </div>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
