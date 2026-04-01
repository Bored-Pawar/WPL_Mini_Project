<?php
// One-time setup script. Delete this file after running.
$conn = new mysqli('localhost', 'root', '');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$conn->query("CREATE DATABASE IF NOT EXISTS logistics_portal");
$conn->select_db("logistics_portal");

$queries = [

"CREATE TABLE IF NOT EXISTS users (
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

"CREATE TABLE IF NOT EXISTS vehicles (
    vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
    registration_no VARCHAR(20) UNIQUE NOT NULL,
    vehicle_type ENUM('truck','van','trailer') NOT NULL,
    status ENUM('available','in_transit','maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)",

"CREATE TABLE IF NOT EXISTS trips (
    trip_id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    route_from VARCHAR(100) NOT NULL,
    route_to VARCHAR(100) NOT NULL,
    scheduled_date DATE NOT NULL,
    status ENUM('assigned','in_progress','completed','cancelled') DEFAULT 'assigned',
    assigned_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES users(user_id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id),
    FOREIGN KEY (assigned_by) REFERENCES users(user_id)
)",

"CREATE TABLE IF NOT EXISTS trip_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    fuel_used DECIMAL(8,2),
    distance_km DECIMAL(8,2),
    issues TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES trips(trip_id)
)",

"CREATE TABLE IF NOT EXISTS feedback (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    feedback_type ENUM('complaint','suggestion','appreciation') DEFAULT 'suggestion',
    description TEXT NOT NULL,
    is_anonymous TINYINT(1) DEFAULT 0,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
)"

];

foreach ($queries as $q) {
    if (!$conn->query($q)) {
        echo "Error creating table: " . $conn->error . "<br>";
    }
}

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

$vehicles = [
    ['MH-12-AB-1234', 'truck',   'available'],
    ['MH-04-CD-5678', 'van',     'available'],
    ['MH-01-EF-9012', 'trailer', 'maintenance'],
    ['MH-09-GH-3456', 'truck',   'in_transit'],
    ['MH-22-IJ-7890', 'van',     'available'],
];

$stmt = $conn->prepare("INSERT IGNORE INTO vehicles (registration_no, vehicle_type, status) VALUES (?, ?, ?)");
foreach ($vehicles as $v) {
    $stmt->bind_param("sss", $v[0], $v[1], $v[2]);
    $stmt->execute();
}
$stmt->close();

// driver IDs: raj=3, sunita=4, vijay=5 | assigned_by: rajesh=2
$trips = [
    [3, 1, 'Mumbai',  'Pune',       '2026-03-28', 'completed',   2],
    [4, 2, 'Pune',    'Nashik',     '2026-03-29', 'in_progress', 2],
    [5, 4, 'Mumbai',  'Aurangabad', '2026-03-30', 'assigned',    2],
    [3, 5, 'Pune',    'Kolhapur',   '2026-03-31', 'assigned',    2],
    [4, 1, 'Nashik',  'Mumbai',     '2026-04-01', 'assigned',    2],
];

$stmt = $conn->prepare("INSERT INTO trips (driver_id, vehicle_id, route_from, route_to, scheduled_date, status, assigned_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
foreach ($trips as $t) {
    $stmt->bind_param("iissssi", $t[0], $t[1], $t[2], $t[3], $t[4], $t[5], $t[6]);
    $stmt->execute();
}
$stmt->close();

echo "<h2>Setup complete!</h2>";
echo "<p>Database 'logistics_portal' created with 5 tables and seed data.</p>";
echo "<p><strong>Delete this file now.</strong></p>";
echo "<p><a href='/WPL/logistics-portal/login.php'>Go to Login</a></p>";

$conn->close();
