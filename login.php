<?php
require_once __DIR__ . '/config/auth.php';

// Redirect already-logged-in users to their dashboard
if (isLoggedIn()) {
    header('Location: /WPL/logistics-portal/' . getUserRole() . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $user = authenticateUser($username, $password);

    if ($user) {
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['username']  = $user['username'];

        header('Location: /WPL/logistics-portal/' . $user['role'] . '/dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}

if (isset($_GET['error']) && $_GET['error'] === 'unauthorized') {
    $error = 'You do not have permission to access that page.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Logistics Portal</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root { --navy: #0d1b2a; --teal: #17a589; --teal-hover: #148f77; --gray: #f4f6f9; }
    body {
      font-family: 'Segoe UI', system-ui, sans-serif;
      background: linear-gradient(135deg, var(--navy) 0%, #1a3a5c 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-card {
      background: #fff;
      border-radius: 10px;
      padding: 44px 40px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 8px 32px rgba(0,0,0,.25);
    }
    .login-logo { text-align: center; margin-bottom: 28px; }
    .login-logo h1 { font-size: 22px; font-weight: 700; color: var(--navy); margin-bottom: 4px; }
    .login-logo p { font-size: 13px; color: #6c757d; }
    .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 18px; }
    label { font-size: 13px; font-weight: 600; color: #343a40; }
    input[type="text"], input[type="password"] {
      width: 100%; padding: 10px 12px; border: 1px solid #dee2e6;
      border-radius: 6px; font-size: 14px; outline: none;
      transition: border-color .15s, box-shadow .15s;
    }
    input:focus { border-color: var(--teal); box-shadow: 0 0 0 3px rgba(23,165,137,.15); }
    .error-msg { font-size: 12px; color: #e74c3c; display: none; }
    .error-msg.visible { display: block; }
    .alert-danger {
      margin-bottom: 16px; padding: 10px 14px;
      background: #fdf1f0; border-left: 4px solid #e74c3c;
      border-radius: 6px; font-size: 13px; color: #c0392b;
    }
    .btn-login {
      width: 100%; padding: 11px; background: var(--teal); color: #fff;
      border: none; border-radius: 6px; font-size: 15px; font-weight: 700;
      cursor: pointer; margin-top: 6px; transition: background .15s;
    }
    .btn-login:hover { background: var(--teal-hover); }
    .login-footer { text-align: center; margin-top: 20px; font-size: 13px; color: #6c757d; }
    .login-footer a { color: var(--teal); text-decoration: none; }
    .credentials-hint {
      margin-top: 24px; padding-top: 18px; border-top: 1px solid #f0f0f0;
      font-size: 12px; color: #6c757d;
    }
    .credentials-hint p { margin-bottom: 4px; }
  </style>
</head>
<body>

  <div class="login-card">
    <div class="login-logo">
      <h1>Logistics Portal</h1>
      <p>Sign in to your account</p>
    </div>

    <?php if ($error): ?>
      <div class="alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form id="loginForm" method="POST" action="" novalidate>
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Enter username"
               data-required data-err-id="err-username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        <span class="error-msg" id="err-username"></span>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter password"
               data-required data-err-id="err-password">
        <span class="error-msg" id="err-password"></span>
      </div>

      <button type="submit" class="btn-login">Sign In</button>
    </form>

    <div class="login-footer">
      <a href="/WPL/logistics-portal/index.php">Back to Home</a>
    </div>

    <div class="credentials-hint">
      <p><strong>Demo credentials:</strong></p>
      <p>Admin: admin / admin123</p>
      <p>Office: rajesh / office123</p>
      <p>Driver: raj / driver123</p>
      <p>Mechanic: mohan / mech123</p>
    </div>
  </div>

  <script src="/WPL/logistics-portal/js/validation.js"></script>
  <script>
    document.getElementById('loginForm').addEventListener('submit', function(e) {
      if (!validateForm('loginForm')) {
        e.preventDefault();
      }
      // If valid, form submits normally via POST
    });
  </script>
</body>
</html>
