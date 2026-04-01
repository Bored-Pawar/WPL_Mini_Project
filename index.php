<?php require_once __DIR__ . '/config/auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logistics Portal</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root { --navy: #0d1b2a; --teal: #17a589; --teal-hover: #148f77; --white: #fff; --gray-100: #f4f6f9; --gray-600: #6c757d; }
    body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--gray-100); color: #212529; }
    a { text-decoration: none; }
    .navbar { background: var(--navy); padding: 0 40px; height: 60px; display: flex; align-items: center; justify-content: space-between; }
    .navbar-brand { color: var(--teal); font-size: 20px; font-weight: 700; }
    .navbar-links { display: flex; gap: 16px; align-items: center; }
    .navbar-links a { color: #b0bec5; font-size: 14px; padding: 6px 14px; border-radius: 4px; transition: color .15s; }
    .navbar-links a:hover { color: var(--white); }
    .btn-nav-login { background: var(--teal); color: var(--white) !important; font-weight: 600; }
    .btn-nav-login:hover { background: var(--teal-hover); }
    .hero { background: linear-gradient(135deg, var(--navy) 60%, #1a3a5c 100%); color: var(--white); padding: 90px 40px 80px; text-align: center; }
    .hero h1 { font-size: 42px; font-weight: 800; margin-bottom: 16px; }
    .hero h1 span { color: var(--teal); }
    .hero p { font-size: 18px; color: #b0bec5; max-width: 540px; margin: 0 auto 36px; line-height: 1.6; }
    .hero-actions { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }
    .btn-hero-primary { background: var(--teal); color: var(--white); padding: 13px 32px; border-radius: 6px; font-size: 16px; font-weight: 700; transition: background .15s; }
    .btn-hero-primary:hover { background: var(--teal-hover); }
    .btn-hero-outline { border: 2px solid #b0bec5; color: #b0bec5; padding: 11px 28px; border-radius: 6px; font-size: 16px; font-weight: 600; transition: border-color .15s, color .15s; }
    .btn-hero-outline:hover { border-color: var(--white); color: var(--white); }
    .features { padding: 70px 40px; max-width: 1000px; margin: 0 auto; }
    .features h2 { text-align: center; font-size: 28px; color: var(--navy); margin-bottom: 40px; font-weight: 700; }
    .feature-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; }
    .feature-card { background: var(--white); border-radius: 8px; padding: 30px 24px; box-shadow: 0 2px 8px rgba(0,0,0,.08); border-top: 4px solid var(--teal); }
    .feature-card h3 { font-size: 17px; font-weight: 700; color: var(--navy); margin-bottom: 10px; }
    .feature-card p { font-size: 14px; color: var(--gray-600); line-height: 1.6; }
    footer { background: var(--navy); color: #b0bec5; text-align: center; padding: 24px; font-size: 13px; }
    footer a { color: var(--teal); }
  </style>
</head>
<body>

  <nav class="navbar">
    <span class="navbar-brand">Logistics Portal</span>
    <div class="navbar-links">
      <a href="/WPL/logistics-portal/feedback_public.php">Feedback</a>
      <?php if (isLoggedIn()): ?>
        <a href="/WPL/logistics-portal/<?= getUserRole() ?>/dashboard.php" class="btn-nav-login">Go to Dashboard</a>
      <?php else: ?>
        <a href="/WPL/logistics-portal/login.php" class="btn-nav-login">Login</a>
      <?php endif; ?>
    </div>
  </nav>

  <section class="hero">
    <h1>Manage Logistics <span>Smarter</span></h1>
    <p>A unified platform for fleet management, trip tracking, and team coordination — built for efficiency.</p>
    <div class="hero-actions">
      <a href="/WPL/logistics-portal/login.php" class="btn-hero-primary">Get Started</a>
      <a href="/WPL/logistics-portal/feedback_public.php" class="btn-hero-outline">Give Feedback</a>
    </div>
  </section>

  <section class="features">
    <h2>What the Portal Offers</h2>
    <div class="feature-cards">
      <div class="feature-card">
        <h3>Trip Management</h3>
        <p>Assign trips to drivers, track real-time status, and maintain a full audit log of all routes completed.</p>
      </div>
      <div class="feature-card">
        <h3>Vehicle Maintenance</h3>
        <p>Log service requests, track repair costs, and keep your fleet in top condition with mechanic workflows.</p>
      </div>
      <div class="feature-card">
        <h3>Role-Based Access</h3>
        <p>Separate dashboards for Admins, Office Staff, Drivers, and Mechanics — everyone sees what they need.</p>
      </div>
    </div>
  </section>

  <footer>
    &copy; 2026 Logistics Portal &mdash; <a href="/WPL/logistics-portal/feedback_public.php">Submit Feedback</a>
  </footer>

</body>
</html>
