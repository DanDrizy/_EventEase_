-- ============================================
-- EventEase Database Update
-- Run this file if you already have the database
-- created from database.sql and need to add
-- the admin panel and menu features.
-- ============================================

-- 1. Create admins table for staff/admin login
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Insert default admin account
--    Email:    admin@gmail.com
--    Password: admin123
INSERT IGNORE INTO admins (name, email, password, role) 
VALUES ('Admin', 'admin@gmail.com', '$2y$10$TO.7X5MNHLct.hbzeuGCru9zjRxJGuIulUM4DJUa9EbTRqdsYdLAi', 'admin');

-- 3. Add menu-related columns to bookings table
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS meal_time VARCHAR(20) DEFAULT '';
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS menu_items TEXT DEFAULT '';
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS menu_price DECIMAL(10,2) DEFAULT 0;

-- 4. Add status column to admins table (for pending/approved)
ALTER TABLE admins ADD COLUMN IF NOT EXISTS status ENUM('pending','approved') DEFAULT 'approved';

-- 5. Set all existing admins to approved
UPDATE admins SET status = 'approved' WHERE status IS NULL OR status = '';

-- 6. Add department column to admins table (for staff department selection)
ALTER TABLE admins ADD COLUMN IF NOT EXISTS department TEXT DEFAULT NULL;

-- 7. Create staff_departments table for multi-department support
CREATE TABLE IF NOT EXISTS staff_departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  staff_id INT NOT NULL,
  department VARCHAR(100) NOT NULL,
  status ENUM('pending','approved') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (staff_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- 8. Create team_members table for staff team management
CREATE TABLE IF NOT EXISTS team_members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255),
  phone VARCHAR(50),
  duty VARCHAR(50),
  group_name VARCHAR(255),
  department VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 9. Add end_date column to bookings table
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS end_date DATE DEFAULT NULL;

-- 10. Create staff_service_selections table for staff service assignments
CREATE TABLE IF NOT EXISTS staff_service_selections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  staff_id INT NOT NULL,
  booking_id INT NOT NULL,
  service VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_selection (staff_id, booking_id, service)
);

-- 11. Create service_shifts table for team shift assignments
CREATE TABLE IF NOT EXISTS service_shifts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  service VARCHAR(100) NOT NULL,
  event_date DATE NOT NULL,
  group_name VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_shift (booking_id, service, event_date)
);

-- 12. Create menu_catalog table for Buffet Service menu management
CREATE TABLE IF NOT EXISTS menu_catalog (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  category VARCHAR(50) NOT NULL DEFAULT 'Mains',
  meal_time VARCHAR(20) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  image VARCHAR(500) DEFAULT '',
  created_by INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- Add created_by column if upgrading from old schema
ALTER TABLE menu_catalog ADD COLUMN IF NOT EXISTS created_by INT DEFAULT NULL AFTER image;

-- 13. Create budget_allocations table for department-level budget splits
CREATE TABLE IF NOT EXISTS budget_allocations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  department VARCHAR(100) NOT NULL,
  percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- 14. Create team_budget_allocations table for team-level splits within departments
CREATE TABLE IF NOT EXISTS team_budget_allocations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  allocation_id INT NOT NULL,
  team_name VARCHAR(255) NOT NULL,
  percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (allocation_id) REFERENCES budget_allocations(id) ON DELETE CASCADE
);

-- 15. Create venues table with cost breakdown (Rent, Electricity, Cleaners)
CREATE TABLE IF NOT EXISTS venues (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  capacity INT DEFAULT 0,
  description TEXT DEFAULT '',
  rent DECIMAL(10,2) NOT NULL DEFAULT 0,
  electricity DECIMAL(10,2) NOT NULL DEFAULT 0,
  cleaners DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO venues (name, capacity, description, rent, electricity, cleaners) VALUES
('Venue 1', 200, 'Main hall with modern amenities', 1200, 400, 400),
('Venue 2', 350, 'Large ballroom with stage', 1800, 600, 600),
('Venue 3', 500, 'Grand conference hall', 3000, 1000, 1000),
('Venue 4', 120, 'Cozy garden pavilion', 800, 300, 400),
('Venue 5', 600, 'Grand ballroom with outdoor terrace', 4000, 1500, 1500),
('Venue 6', 80, 'Intimate executive boardroom', 500, 200, 300);


