-- ============================================================
-- Pediatric Clinic Appointment Management System
-- Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS pediatric_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pediatric_clinic;

-- ============================================================
-- DEPARTMENTS
-- ============================================================
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'stethoscope',
    color VARCHAR(20) DEFAULT '#4ECDC4',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO departments (name, description, icon, color) VALUES
('Pediatrics',    'General child healthcare and wellness',         'baby',          '#4ECDC4'),
('ENT',           'Ear, Nose, and Throat specialist care',         'ear',           '#45B7D1'),
('Dental',        'Children dental care and oral hygiene',         'tooth',         '#96CEB4'),
('Orthopedic',    'Bone, joint, and muscle care for children',     'bone',          '#FECA57'),
('Dermatology',   'Skin care and dermatological conditions',       'hand-sparkles', '#FF9FF3');

-- ============================================================
-- PARENTS
-- ============================================================
CREATE TABLE parents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    is_verified TINYINT(1) DEFAULT 1,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_token_expiry DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- DOCTORS
-- ============================================================
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    department_id INT NOT NULL,
    specialization VARCHAR(150),
    qualifications TEXT,
    experience_years INT DEFAULT 0,
    bio TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    consultation_fee DECIMAL(10,2) DEFAULT 50.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
);

-- ============================================================
-- ADMIN / RECEPTIONISTS
-- ============================================================
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','receptionist') DEFAULT 'receptionist',
    phone VARCHAR(20),
    profile_image VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- CHILDREN (Patient profiles)
-- ============================================================
CREATE TABLE children (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male','female','other') NOT NULL,
    blood_type VARCHAR(5) DEFAULT NULL,
    allergies TEXT DEFAULT NULL,
    medical_history TEXT DEFAULT NULL,
    current_medications TEXT DEFAULT NULL,
    medical_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE
);

-- ============================================================
-- DOCTOR SCHEDULES
-- ============================================================
CREATE TABLE doctor_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_duration INT DEFAULT 30 COMMENT 'in minutes',
    max_appointments INT DEFAULT 10,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    UNIQUE KEY unique_schedule (doctor_id, day_of_week)
);

-- ============================================================
-- APPOINTMENTS
-- ============================================================
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    child_id INT NOT NULL,
    doctor_id INT NOT NULL,
    department_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending','confirmed','completed','cancelled','no_show') DEFAULT 'pending',
    is_urgent TINYINT(1) DEFAULT 0,
    urgent_reason TEXT DEFAULT NULL,
    reason_for_visit TEXT,
    doctor_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    active_time TIME GENERATED ALWAYS AS (IF(status='cancelled',NULL,appointment_time)) STORED,
    UNIQUE KEY prevent_double_booking (doctor_id, appointment_date, active_time)
);

-- ============================================================
-- NOTIFICATIONS
-- ============================================================
CREATE TABLE chatbot_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id CHAR(64) CHARACTER SET ascii NOT NULL,
    role ENUM('user','assistant') NOT NULL,
    message TEXT NOT NULL,
    tokens_used INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX conversation (session_id, id),
    INDEX expiry (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('parent','doctor','admin') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('confirmation','reminder','cancellation','update','general') DEFAULT 'general',
    is_read TINYINT(1) DEFAULT 0,
    appointment_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- Synthetic training fixtures only. The marker ! cannot authenticate.
-- An optional local initialization script supplies fresh hashes on first use.
INSERT INTO doctors (id, full_name, email, password, phone, department_id, specialization) VALUES
(1, 'Demo Clinician 01', 'clinician1@example.invalid', '!', '+1-202-555-0101', 1, 'Pediatrics'),
(2, 'Demo Clinician 02', 'clinician2@example.invalid', '!', '+1-202-555-0102', 2, 'ENT'),
(3, 'Demo Clinician 03', 'clinician3@example.invalid', '!', '+1-202-555-0103', 3, 'Dental'),
(4, 'Demo Clinician 04', 'clinician4@example.invalid', '!', '+1-202-555-0104', 4, 'Orthopedic'),
(5, 'Demo Clinician 05', 'clinician5@example.invalid', '!', '+1-202-555-0105', 5, 'Dermatology'),
(6, 'Demo Clinician 06', 'clinician6@example.invalid', '!', '+1-202-555-0106', 1, 'Pediatrics');

INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration, max_appointments) VALUES
(1, 'Monday',    '09:00:00', '17:00:00', 30, 16),
(1, 'Wednesday', '09:00:00', '17:00:00', 30, 16),
(1, 'Friday',    '09:00:00', '13:00:00', 30, 8),
(2, 'Tuesday',   '10:00:00', '18:00:00', 30, 16),
(2, 'Thursday',  '10:00:00', '18:00:00', 30, 16),
(3, 'Monday',    '08:00:00', '16:00:00', 30, 16),
(3, 'Wednesday', '08:00:00', '16:00:00', 30, 16),
(3, 'Saturday',  '09:00:00', '13:00:00', 30, 8),
(4, 'Tuesday',   '09:00:00', '17:00:00', 30, 16),
(4, 'Thursday',  '09:00:00', '17:00:00', 30, 16),
(4, 'Saturday',  '10:00:00', '14:00:00', 30, 8),
(5, 'Monday',    '11:00:00', '19:00:00', 30, 16),
(5, 'Wednesday', '11:00:00', '19:00:00', 30, 16),
(5, 'Friday',    '11:00:00', '15:00:00', 30, 8),
(6, 'Tuesday',   '08:00:00', '16:00:00', 30, 16),
(6, 'Thursday',  '08:00:00', '16:00:00', 30, 16);

INSERT INTO admins (full_name, email, password, role) VALUES
('Demo Administrator', 'administrator@example.invalid', '!', 'admin'),
('Demo Receptionist', 'reception@example.invalid', '!', 'receptionist');
INSERT INTO parents (id, full_name, email, password, phone) VALUES
(1, 'Demo Guardian One', 'guardian1@example.invalid', '!', '+1-202-555-0111'),
(2, 'Demo Guardian Two', 'guardian2@example.invalid', '!', '+1-202-555-0112');
INSERT INTO children (parent_id, full_name, date_of_birth, gender) VALUES
(1, 'Synthetic Child One', '2020-06-01', 'other'),
(2, 'Synthetic Child Two', '2019-02-01', 'other');
