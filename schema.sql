-- Generals Taekwondo Gym enrollment system
-- Import in phpMyAdmin (Import tab) or: mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS generals_tkd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE generals_tkd;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS programs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  age_min TINYINT NOT NULL,
  age_max TINYINT NOT NULL,
  schedule VARCHAR(120) NOT NULL,
  monthly_fee DECIMAL(10,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref_code VARCHAR(12) NOT NULL UNIQUE,
  child_name VARCHAR(120) NOT NULL,
  birth_date DATE NOT NULL,
  guardian_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(120) NOT NULL,
  program_id INT NOT NULL,
  source ENUM('online','walk-in','chat') NOT NULL DEFAULT 'online',
  status ENUM('trial','enrolled','declined','inactive') NOT NULL DEFAULT 'trial',
  trial_start DATE NOT NULL,
  belt VARCHAR(20) NOT NULL DEFAULT 'White',
  uniform_issued TINYINT(1) NOT NULL DEFAULT 0,
  sparring_gear_issued TINYINT(1) NOT NULL DEFAULT 0,
  follow_up_on DATE NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  enrolled_at DATETIME NULL,
  FOREIGN KEY (program_id) REFERENCES programs(id),
  INDEX (status), INDEX (email)
);

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  kind ENUM('registration','monthly','uniform','gear','other') NOT NULL,
  method ENUM('cash','gcash','bank','other') NOT NULL DEFAULT 'cash',
  paid_on DATE NOT NULL,
  note VARCHAR(200) NULL,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS belt_tests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  test_date DATE NOT NULL,
  from_belt VARCHAR(20) NOT NULL,
  to_belt VARCHAR(20) NOT NULL,
  result ENUM('passed','failed') NOT NULL,
  remarks VARCHAR(255) NULL,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Starter data. Edit the fees and schedules to match the gym.
INSERT INTO programs (name, age_min, age_max, schedule, monthly_fee) VALUES
 ('Little Dragons', 5, 7,  'Mon / Wed / Fri, 4:00 PM', 1200.00),
 ('Juniors',        8, 12, 'Mon / Wed / Fri, 5:00 PM', 1500.00),
 ('Teens',         13, 17, 'Tue / Thu / Sat, 5:30 PM', 1500.00);

-- Default staff login: admin / General@2026  (change it after the first sign-in)
INSERT INTO admins (username, password_hash) VALUES
 ('admin', '$2y$10$ACEVvrP4bHfpVA1xK/nryeF57.BRs7Qn7Bb1QtVpYNTwwlEpdFT2S');

-- Parent accounts (added after the first version).
-- On a database you already imported, run just the two statements below.
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(30) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE students ADD COLUMN user_id INT NULL, ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
