-- Database schema for School Fees App
-- Run this in MySQL (e.g. via phpMyAdmin or mysql CLI)
CREATE DATABASE IF NOT EXISTS school_fees_app DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_fees_app;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  academic_year_id INT DEFAULT NULL,
  fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_number VARCHAR(100) DEFAULT NULL,
  first_name VARCHAR(100) DEFAULT NULL,
  last_name VARCHAR(100) DEFAULT NULL,
  other_names VARCHAR(255) DEFAULT NULL,
  full_name VARCHAR(255) NOT NULL,
  class_id INT,
  gender VARCHAR(16),
  dob DATE,
  contact VARCHAR(255),
  parent_name VARCHAR(255) DEFAULT NULL,
  parent_contact VARCHAR(100) DEFAULT NULL,
  religion VARCHAR(32) DEFAULT NULL,
  language_spoken VARCHAR(64) DEFAULT NULL,
  half_scholarship TINYINT(1) NOT NULL DEFAULT 0,
  fee_percentage DECIMAL(5,2) NOT NULL DEFAULT 100,
  fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  term_id INT DEFAULT NULL,
  method VARCHAR(50),
  note TEXT,
  paid_at DATE DEFAULT CURRENT_DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (term_id) REFERENCES terms(id) ON DELETE SET NULL
);

-- Daily records (attendance, feeding fee, bus fee) for each student per date
CREATE TABLE IF NOT EXISTS daily_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  day_date DATE NOT NULL,
  feeding_paid TINYINT(1) NOT NULL DEFAULT 0,
  bus_paid TINYINT(1) NOT NULL DEFAULT 0,
  attendance ENUM('present','absent') NOT NULL DEFAULT 'absent',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_student_date (student_id, day_date),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Academic years table
CREATE TABLE IF NOT EXISTS academic_years (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  total_weeks INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Terms table: each academic year typically has 3 terms. Terms are optional but recommended.
CREATE TABLE IF NOT EXISTS terms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  academic_year_id INT NOT NULL,
  term_no INT NOT NULL,
  name VARCHAR(100) DEFAULT NULL,
  start_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  total_weeks INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE
);

-- Insert a default admin (username: admin, password: admin123) - change after setup
INSERT IGNORE INTO admins (username, password) VALUES ('admin', '$2y$10$zj1qz7fhO5tG3xq2ZO3u6eWv8a9Q0k1v7dXcm3b2hVjQH3kVg3s9a');
-- The above hash is password_hash('admin123', PASSWORD_DEFAULT) at time of generation - replace in production.
