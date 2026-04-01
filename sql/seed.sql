-- Passwords are bcrypt hashed in the app; these are plain for reference only
INSERT IGNORE INTO users (name, email, role, username, password, phone) VALUES
('Admin User',    'admin@logistics.com',  'admin',    'admin',  '[hashed:admin123]',  '9999999999'),
('Rajesh Kumar',  'rajesh@logistics.com', 'office',   'rajesh', '[hashed:office123]', '9988776655'),
('Raj Kumar',     'raj@logistics.com',    'driver',   'raj',    '[hashed:driver123]', '9876543210'),
('Sunita Patel',  'sunita@logistics.com', 'driver',   'sunita', '[hashed:driver123]', '9876543211'),
('Vijay Nair',    'vijay@logistics.com',  'driver',   'vijay',  '[hashed:driver123]', '9876543212'),
('Mohan Das',     'mohan@logistics.com',  'mechanic', 'mohan',  '[hashed:mech123]',   '9123456780'),
('Suresh Pillai', 'suresh@logistics.com', 'mechanic', 'suresh', '[hashed:mech123]',   '9123456781');

INSERT IGNORE INTO vehicles (registration_no, vehicle_type, status) VALUES
('MH-12-AB-1234', 'truck',   'available'),
('MH-04-CD-5678', 'van',     'available'),
('MH-01-EF-9012', 'trailer', 'maintenance'),
('MH-09-GH-3456', 'truck',   'in_transit'),
('MH-22-IJ-7890', 'van',     'available');

INSERT INTO trips (driver_id, vehicle_id, route_from, route_to, scheduled_date, status, assigned_by) VALUES
(3, 1, 'Mumbai', 'Pune',       '2026-03-28', 'completed',   2),
(4, 2, 'Pune',   'Nashik',     '2026-03-29', 'in_progress', 2),
(5, 4, 'Mumbai', 'Aurangabad', '2026-03-30', 'assigned',    2),
(3, 5, 'Pune',   'Kolhapur',   '2026-03-31', 'assigned',    2),
(4, 1, 'Nashik', 'Mumbai',     '2026-04-01', 'assigned',    2);
