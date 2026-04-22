<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Logistics Portal</title>
  <link rel="stylesheet" href="/WPL/logistics-portal/css/style.css">
  <?php if (!empty($extraStyles)): ?>
  <style><?= $extraStyles ?></style>
  <?php endif; ?>
</head>
<body>
<div class="app-wrapper">

  <aside class="sidebar">
    <div class="sidebar-brand">Logistics Portal</div>
    <div class="sidebar-section">
      <?php
        $roleLabels = [
            'admin'    => 'Admin',
            'office'   => 'Office Staff',
            'driver'   => 'Driver',
            'mechanic' => 'Mechanic'
        ];
        $sidebarLabel = $roleLabels[$userRole] ?? ucfirst($userRole);
      ?>
      <div class="sidebar-section-label"><?= htmlspecialchars($sidebarLabel) ?></div>
      <nav>
        <?php if ($userRole === 'admin'): ?>
          <a href="/WPL/logistics-portal/admin/dashboard.php"<?= $currentPage === 'dashboard.php' ? ' class="active"' : '' ?>>Dashboard</a>
          <a href="/WPL/logistics-portal/admin/manage_users.php"<?= $currentPage === 'manage_users.php' ? ' class="active"' : '' ?>>Manage Users</a>
          <a href="/WPL/logistics-portal/admin/manage_vehicles.php"<?= $currentPage === 'manage_vehicles.php' ? ' class="active"' : '' ?>>Manage Vehicles</a>
          <a href="/WPL/logistics-portal/admin/settings.php"<?= $currentPage === 'settings.php' ? ' class="active"' : '' ?>>System Settings</a>
          <a href="/WPL/logistics-portal/admin/view_feedback.php"<?= $currentPage === 'view_feedback.php' ? ' class="active"' : '' ?>>View Feedback</a>
        <?php elseif ($userRole === 'office'): ?>
          <a href="/WPL/logistics-portal/office/dashboard.php"<?= $currentPage === 'dashboard.php' ? ' class="active"' : '' ?>>Dashboard</a>
          <a href="/WPL/logistics-portal/office/assign_work.php"<?= $currentPage === 'assign_work.php' ? ' class="active"' : '' ?>>Assign Work</a>
          <a href="/WPL/logistics-portal/office/view_records.php"<?= $currentPage === 'view_records.php' ? ' class="active"' : '' ?>>View Records</a>
        <?php elseif ($userRole === 'driver'): ?>
          <a href="/WPL/logistics-portal/driver/dashboard.php"<?= $currentPage === 'dashboard.php' ? ' class="active"' : '' ?>>Dashboard</a>
          <a href="/WPL/logistics-portal/driver/my_trips.php"<?= $currentPage === 'my_trips.php' ? ' class="active"' : '' ?>>My Trips</a>
          <a href="/WPL/logistics-portal/driver/forms.php"<?= $currentPage === 'forms.php' ? ' class="active"' : '' ?>>Forms</a>
        <?php elseif ($userRole === 'mechanic'): ?>
          <a href="/WPL/logistics-portal/mechanic/dashboard.php"<?= $currentPage === 'dashboard.php' ? ' class="active"' : '' ?>>Dashboard</a>
          <a href="/WPL/logistics-portal/mechanic/requests.php"<?= $currentPage === 'requests.php' ? ' class="active"' : '' ?>>Service Requests</a>
          <a href="/WPL/logistics-portal/mechanic/vehicle_status.php"<?= $currentPage === 'vehicle_status.php' ? ' class="active"' : '' ?>>Vehicle Status</a>
        <?php endif; ?>
      </nav>
    </div>
    <div class="sidebar-section">
      <nav>
        <a href="/WPL/logistics-portal/shared/profile.php"<?= $currentPage === 'profile.php' ? ' class="active"' : '' ?>>Profile</a>
        <a href="/WPL/logistics-portal/shared/feedback.php"<?= $currentPage === 'feedback.php' ? ' class="active"' : '' ?>>Feedback</a>
        <a href="/WPL/logistics-portal/logout.php">Logout</a>
      </nav>
    </div>
  </aside>

  <header class="topbar">
    <span class="topbar-brand">Logistics Portal</span>
    <div class="topbar-right">
      <span class="topbar-user"><?= htmlspecialchars($userName) ?></span>
      <a href="/WPL/logistics-portal/logout.php" class="topbar-logout">Logout</a>
    </div>
  </header>

  <main class="main-content">
