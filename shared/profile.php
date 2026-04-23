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
        <span class="pf-value"><?= date('F Y', strtotime($user['created_at'])) ?></span>
      </div>
      <div class="profile-field">
        <span class="pf-label">Account Status</span>
        <span class="pf-value">
          <span class="badge" style="background-color:<?= $user['status'] === 'active' ? '#27ae60' : '#e74c3c' ?>;"><?= ucfirst($user['status']) ?></span>
        </span>
      </div>
    </div>

  </main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
