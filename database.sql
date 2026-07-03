CREATE DATABASE IF NOT EXISTS eventease;
USE eventease;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') DEFAULT 'staff',
  status ENUM('pending','approved') DEFAULT 'approved',
  department TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO admins (name, email, password, role) VALUES ('Admin', 'admin@gmail.com', '$2y$10$TO.7X5MNHLct.hbzeuGCru9zjRxJGuIulUM4DJUa9EbTRqdsYdLAi', 'admin');

CREATE TABLE IF NOT EXISTS staff_departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  staff_id INT NOT NULL,
  department VARCHAR(100) NOT NULL,
  status ENUM('pending','approved') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (staff_id) REFERENCES admins(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  event_name VARCHAR(200) DEFAULT '',
  event_type VARCHAR(50) DEFAULT '',
  guests INT DEFAULT 0,
  budget DECIMAL(10,2) DEFAULT 0,
  event_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  venue_name VARCHAR(100) DEFAULT '',
  decoration VARCHAR(50) DEFAULT '',
  services TEXT DEFAULT '',
  meal_time VARCHAR(20) DEFAULT '',
  menu_items TEXT DEFAULT '',
  menu_price DECIMAL(10,2) DEFAULT 0,
  venue_price DECIMAL(10,2) DEFAULT 0,
  decoration_price DECIMAL(10,2) DEFAULT 0,
  services_price DECIMAL(10,2) DEFAULT 0,
  total_amount DECIMAL(10,2) DEFAULT 0,
  payment_method VARCHAR(50) DEFAULT '',
  status ENUM('pending','confirmed','paid','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS staff_service_selections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  staff_id INT NOT NULL,
  booking_id INT NOT NULL,
  service VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_selection (staff_id, booking_id, service)
);

CREATE TABLE IF NOT EXISTS service_shifts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  service VARCHAR(100) NOT NULL,
  event_date DATE NOT NULL,
  group_name VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_shift (booking_id, service, event_date)
);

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

CREATE TABLE IF NOT EXISTS budget_allocations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  department VARCHAR(100) NOT NULL,
  percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS team_budget_allocations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  allocation_id INT NOT NULL,
  team_name VARCHAR(255) NOT NULL,
  percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (allocation_id) REFERENCES budget_allocations(id) ON DELETE CASCADE
);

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
