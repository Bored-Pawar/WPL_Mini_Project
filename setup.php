<?php
// One-time setup script. Delete this file after running.
$conn = new mysqli('localhost', 'root', '');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$conn->query("DROP DATABASE IF EXISTS logistics_portal");
$conn->query("CREATE DATABASE logistics_portal");
$conn->select_db("logistics_portal");

$tables = [

"CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin','office','driver','mechanic') NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)",

"CREATE TABLE vehicles (
    vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
    registration_no VARCHAR(20) UNIQUE NOT NULL,
    vehicle_type ENUM('truck','van','trailer') NOT NULL,
    make_model VARCHAR(100) DEFAULT NULL,
    status ENUM('available','in_transit','maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)",

"CREATE TABLE trips (
    trip_id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    route_from VARCHAR(100) NOT NULL,
    route_to VARCHAR(100) NOT NULL,
    cargo_description TEXT NULL,
    notes TEXT NULL,
    scheduled_date DATE NOT NULL,
    status ENUM('assigned','in_progress','completed','cancelled') DEFAULT 'assigned',
    assigned_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES users(user_id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id),
    FOREIGN KEY (assigned_by) REFERENCES users(user_id)
)",

"CREATE TABLE trip_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    driver_id INT NULL,
    fuel_used DECIMAL(8,2),
    distance_km DECIMAL(8,2),
    issues TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES trips(trip_id),
    FOREIGN KEY (driver_id) REFERENCES users(user_id) ON DELETE SET NULL
)",

"CREATE TABLE feedback (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    feedback_type ENUM('complaint','suggestion','appreciation') DEFAULT 'suggestion',
    description TEXT NOT NULL,
    is_anonymous TINYINT(1) DEFAULT 0,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
)",

"CREATE TABLE maintenance_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    reported_by INT NULL,
    assigned_mechanic_id INT NULL,
    issue_description TEXT NOT NULL,
    priority ENUM('low','medium','high','urgent') DEFAULT 'medium',
    status ENUM('open','in_progress','resolved','cancelled') DEFAULT 'open',
    resolution_notes TEXT NULL,
    repair_cost DECIMAL(10,2) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE RESTRICT,
    FOREIGN KEY (reported_by) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_mechanic_id) REFERENCES users(user_id) ON DELETE SET NULL
)",

"CREATE TABLE expenses (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    driver_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    category ENUM('fuel','toll','food','repair','other') NOT NULL,
    description TEXT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users(user_id) ON DELETE RESTRICT
)",

"CREATE TABLE audit_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50) NULL,
    target_id INT NULL,
    detail TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
)",

"CREATE TABLE settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)"

];

foreach ($tables as $q) {
    if (!$conn->query($q)) {
        echo "<p style='color:red'>Error creating table: " . $conn->error . "</p>";
    }
}

// --- Users ---
$users = [
    ['Admin User',    'admin@logistics.com',   'admin',    'admin',   'admin123',  '9999999999'],
    ['Rajesh Kumar',  'rajesh@logistics.com',  'office',   'rajesh',  'office123', '9988776655'],
    ['Raj Kumar',     'raj@logistics.com',     'driver',   'raj',     'driver123', '9876543210'],
    ['Sunita Patel',  'sunita@logistics.com',  'driver',   'sunita',  'driver123', '9876543211'],
    ['Vijay Nair',    'vijay@logistics.com',   'driver',   'vijay',   'driver123', '9876543212'],
    ['Mohan Das',     'mohan@logistics.com',   'mechanic', 'mohan',   'mech123',   '9123456780'],
    ['Suresh Pillai', 'suresh@logistics.com',  'mechanic', 'suresh',  'mech123',   '9123456781'],
];
$stmt = $conn->prepare("INSERT IGNORE INTO users (name, email, role, username, password, phone) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($users as $u) {
    $hash = password_hash($u[4], PASSWORD_DEFAULT);
    $stmt->bind_param("ssssss", $u[0], $u[1], $u[2], $u[3], $hash, $u[5]);
    $stmt->execute();
}
$stmt->close();

// --- Vehicles ---
$vehicles = [
    ['MH-12-AB-1234', 'truck',   'Tata LPT 1109',         'available'],
    ['MH-04-CD-5678', 'van',     'Ashok Leyland Dost',     'available'],
    ['MH-01-EF-9012', 'trailer', 'Ashok Leyland 1616',     'maintenance'],
    ['MH-09-GH-3456', 'truck',   'Mahindra Bolero Camper', 'in_transit'],
    ['MH-22-IJ-7890', 'van',     'Force Traveller',        'available'],
];
$stmt = $conn->prepare("INSERT IGNORE INTO vehicles (registration_no, vehicle_type, make_model, status) VALUES (?, ?, ?, ?)");
foreach ($vehicles as $v) {
    $stmt->bind_param("ssss", $v[0], $v[1], $v[2], $v[3]);
    $stmt->execute();
}
$stmt->close();

// --- Trips --- (driver IDs: raj=3,sunita=4,vijay=5 | assigned_by: rajesh=2)
$trips = [
    [3, 1, 'Mumbai', 'Pune',       '2026-03-28', 'completed',   2],
    [4, 2, 'Pune',   'Nashik',     '2026-03-29', 'in_progress', 2],
    [5, 4, 'Mumbai', 'Aurangabad', '2026-03-30', 'assigned',    2],
    [3, 5, 'Pune',   'Kolhapur',   '2026-03-31', 'assigned',    2],
    [4, 1, 'Nashik', 'Mumbai',     '2026-04-01', 'assigned',    2],
];
$stmt = $conn->prepare("INSERT INTO trips (driver_id, vehicle_id, route_from, route_to, scheduled_date, status, assigned_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
foreach ($trips as $t) {
    $stmt->bind_param("iissssi", $t[0], $t[1], $t[2], $t[3], $t[4], $t[5], $t[6]);
    $stmt->execute();
}
$stmt->close();

// --- Trip Report for completed trip 1 ---
$conn->query("INSERT INTO trip_reports (trip_id, driver_id, fuel_used, distance_km, issues) VALUES (1, 3, 45.5, 148.0, 'Minor delay at Khopoli check post. Vehicle in good condition.')");

// --- Maintenance Requests ---
$maint = [
    [3, 2, 6, 'Brake pad replacement and wheel alignment required', 'high',   'open'],
    [2, 2, 7, 'Engine overhaul — excessive oil consumption',        'urgent', 'in_progress'],
];
$stmt = $conn->prepare("INSERT INTO maintenance_requests (vehicle_id, reported_by, assigned_mechanic_id, issue_description, priority, status) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($maint as $m) {
    $stmt->bind_param("iiisss", $m[0], $m[1], $m[2], $m[3], $m[4], $m[5]);
    $stmt->execute();
}
$stmt->close();

// --- Expenses for trip 1 ---
$expenses = [
    [1, 3, 420.00,  'toll', 'Khopoli expressway toll'],
    [1, 3, 3200.00, 'fuel', 'Diesel refill at HP pump, Khopoli'],
    [1, 3, 180.00,  'food', 'Lunch at Dhaba, Satara bypass'],
];
$stmt = $conn->prepare("INSERT INTO expenses (trip_id, driver_id, amount, category, description) VALUES (?, ?, ?, ?, ?)");
foreach ($expenses as $e) {
    $stmt->bind_param("iidss", $e[0], $e[1], $e[2], $e[3], $e[4]);
    $stmt->execute();
}
$stmt->close();

// --- Audit Log seed ---
$logs = [
    [1, 'user_added',            'user',    3, 'Added driver Raj Kumar'],
    [2, 'trip_assigned',         'trip',    1, 'Trip TRP-001 assigned: Mumbai to Pune'],
    [3, 'report_submitted',      'trip',    1, 'Driver submitted report for TRP-001'],
    [2, 'maintenance_assigned',  'vehicle', 3, 'Vehicle MH-01-EF-9012 sent for maintenance'],
];
$stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, target_type, target_id, detail) VALUES (?, ?, ?, ?, ?)");
foreach ($logs as $l) {
    $stmt->bind_param("issis", $l[0], $l[1], $l[2], $l[3], $l[4]);
    $stmt->execute();
}
$stmt->close();

// --- Default Settings ---
$settingsData = [
    ['email_notifications',   '1'],
    ['trip_alerts',           '0'],
    ['maintenance_reminders', '1'],
    ['default_role',          'driver'],
    ['session_timeout',       '30'],
    ['max_trips_per_day',     '2'],
    ['timezone',              'Asia/Kolkata'],
];
$stmt = $conn->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
foreach ($settingsData as $s) {
    $stmt->bind_param("ss", $s[0], $s[1]);
    $stmt->execute();
}
$stmt->close();

$conn->close();
?>
<!DOCTYPE html><html><head><title>Setup</title>
<style>body{font-family:sans-serif;max-width:600px;margin:60px auto;padding:20px;} h2{color:#17a589;} table{border-collapse:collapse;width:100%;margin-top:16px;} td,th{padding:8px 12px;border:1px solid #dee2e6;font-size:13px;} th{background:#f8f9fa;}</style>
</head><body>
<h2>Setup Complete!</h2>
<p>Database <strong>logistics_portal</strong> created fresh with all 9 tables and seed data.</p>
<table>
  <tr><th>Table</th><th>Records</th></tr>
  <tr><td>users</td><td>7 (admin, office, 3 drivers, 2 mechanics)</td></tr>
  <tr><td>vehicles</td><td>5</td></tr>
  <tr><td>trips</td><td>5</td></tr>
  <tr><td>trip_reports</td><td>1 (for completed trip)</td></tr>
  <tr><td>feedback</td><td>0</td></tr>
  <tr><td>maintenance_requests</td><td>2</td></tr>
  <tr><td>expenses</td><td>3</td></tr>
  <tr><td>audit_log</td><td>4</td></tr>
  <tr><td>settings</td><td>7 defaults</td></tr>
</table>
<h3>Login Credentials</h3>
<table>
  <tr><th>Role</th><th>Username</th><th>Password</th></tr>
  <tr><td>Admin</td><td>admin</td><td>admin123</td></tr>
  <tr><td>Office</td><td>rajesh</td><td>office123</td></tr>
  <tr><td>Driver</td><td>raj / sunita / vijay</td><td>driver123</td></tr>
  <tr><td>Mechanic</td><td>mohan / suresh</td><td>mech123</td></tr>
</table>
<p style="margin-top:24px;"><strong>Delete this file now.</strong></p>
<p><a href="/logistics-portal/login.php">Go to Login &rarr;</a></p>
</body></html>
