-- Passwords are bcrypt hashed in the app; these are plain for reference only
INSERT IGNORE INTO users (name, email, role, username, password, phone) VALUES
('Admin User',    'admin@logistics.com',  'admin',    'admin',  '[hashed:admin123]',  '9999999999'),
('Rajesh Kumar',  'rajesh@logistics.com', 'office',   'rajesh', '[hashed:office123]', '9988776655'),
('Raj Kumar',     'raj@logistics.com',    'driver',   'raj',    '[hashed:driver123]', '9876543210'),
('Sunita Patel',  'sunita@logistics.com', 'driver',   'sunita', '[hashed:driver123]', '9876543211'),
('Vijay Nair',    'vijay@logistics.com',  'driver',   'vijay',  '[hashed:driver123]', '9876543212'),
('Mohan Das',     'mohan@logistics.com',  'mechanic', 'mohan',  '[hashed:mech123]',   '9123456780'),
('Suresh Pillai', 'suresh@logistics.com', 'mechanic', 'suresh', '[hashed:mech123]',   '9123456781');

INSERT IGNORE INTO vehicles (registration_no, vehicle_type, make_model, status) VALUES
('MH-12-AB-1234', 'truck',   'Tata LPT 1109',          'available'),
('MH-04-CD-5678', 'van',     'Ashok Leyland Dost',      'available'),
('MH-01-EF-9012', 'trailer', 'Ashok Leyland 1616',      'maintenance'),
('MH-09-GH-3456', 'truck',   'Mahindra Bolero Camper',  'in_transit'),
('MH-22-IJ-7890', 'van',     'Force Traveller',         'available');

INSERT INTO trips (driver_id, vehicle_id, route_from, route_to, scheduled_date, status, assigned_by) VALUES
(3, 1, 'Mumbai', 'Pune',       '2026-03-28', 'completed',   2),
(4, 2, 'Pune',   'Nashik',     '2026-03-29', 'in_progress', 2),
(5, 4, 'Mumbai', 'Aurangabad', '2026-03-30', 'assigned',    2),
(3, 5, 'Pune',   'Kolhapur',   '2026-03-31', 'assigned',    2),
(4, 1, 'Nashik', 'Mumbai',     '2026-04-01', 'assigned',    2);

-- trip_id 1 is completed; seed one report for it
INSERT INTO trip_reports (trip_id, driver_id, fuel_used, distance_km, issues) VALUES
(1, 3, 45.5, 148.0, 'Minor delay at Khopoli check post. Vehicle in good condition.');

-- Seed maintenance requests (vehicle 3 is already in maintenance status)
INSERT INTO maintenance_requests (vehicle_id, reported_by, assigned_mechanic_id, issue_description, priority, status) VALUES
(3, 2, 6, 'Brake pad replacement and wheel alignment required', 'high',   'open'),
(2, 2, 7, 'Engine overhaul — excessive oil consumption',        'urgent', 'in_progress');

-- Seed expenses for trip 1
INSERT INTO expenses (trip_id, driver_id, amount, category, description) VALUES
(1, 3, 420.00,  'toll', 'Khopoli expressway toll'),
(1, 3, 3200.00, 'fuel', 'Diesel refill at HP pump, Khopoli'),
(1, 3, 180.00,  'food', 'Lunch at Dhaba, Satara bypass');

-- Seed audit log
INSERT INTO audit_log (user_id, action, target_type, target_id, detail) VALUES
(1, 'user_added',    'user',    3, 'Added driver Raj Kumar'),
(2, 'trip_assigned', 'trip',    1, 'Trip TRP-001 assigned: Mumbai to Pune'),
(6, 'report_submitted', 'trip', 1, 'Driver submitted report for TRP-001'),
(2, 'maintenance_assigned', 'vehicle', 3, 'Vehicle MH-01-EF-9012 sent for maintenance');

-- Default system settings
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('email_notifications',   '1'),
('trip_alerts',           '0'),
('maintenance_reminders', '1'),
('default_role',          'driver'),
('session_timeout',       '30'),
('max_trips_per_day',     '2'),
('timezone',              'Asia/Kolkata');
