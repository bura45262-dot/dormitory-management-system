-- Bahir Dar University Dormitory Management System Database
CREATE DATABASE IF NOT EXISTS bdu_dormitory;
USE bdu_dormitory;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student', 'staff') NOT NULL DEFAULT 'student',
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    student_id VARCHAR(20),
    department VARCHAR(100),
    year_of_study INT,
    profile_picture VARCHAR(255) DEFAULT 'default.png',
    status ENUM('pending', 'active', 'rejected') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Dorms table
CREATE TABLE IF NOT EXISTS dorms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    total_rooms INT NOT NULL DEFAULT 0,
    gender ENUM('male', 'female', 'mixed') NOT NULL DEFAULT 'mixed',
    location VARCHAR(200),
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Rooms table
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dorm_id INT NOT NULL,
    room_number VARCHAR(20) NOT NULL,
    capacity INT NOT NULL DEFAULT 2,
    occupied INT NOT NULL DEFAULT 0,
    floor INT DEFAULT 1,
    type ENUM('single', 'double', 'triple', 'quad') DEFAULT 'double',
    status ENUM('available', 'full', 'maintenance') DEFAULT 'available',
    monthly_fee DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dorm_id) REFERENCES dorms(id) ON DELETE CASCADE
);

-- Room assignments
CREATE TABLE IF NOT EXISTS room_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    room_id INT NOT NULL,
    assigned_date DATE NOT NULL,
    end_date DATE,
    status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
    assigned_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Room change requests
CREATE TABLE IF NOT EXISTS room_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    current_room_id INT,
    requested_room_id INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (current_room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (requested_room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Complaints
CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    room_id INT,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    category ENUM('maintenance', 'noise', 'cleanliness', 'security', 'other') DEFAULT 'other',
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    attachment VARCHAR(255),
    resolved_by INT,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Announcements
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    target ENUM('all', 'students', 'staff') DEFAULT 'all',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default users (password: password)
INSERT INTO users (username, email, password, role, full_name, phone) VALUES
('admin', 'admin@bdu.edu.et', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator', '+251911234567'),
('staff1', 'staff@bdu.edu.et', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'Alemayehu Tadesse', '+251922345678'),
('student1', 'student@bdu.edu.et', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Tigist Bekele', '+251933456789');

-- Insert sample dorms
INSERT INTO dorms (name, description, total_rooms, gender, location) VALUES
('Block A - Male Dormitory', 'Modern male dormitory with excellent facilities near the main campus', 25, 'male', 'Main Campus, Near Library'),
('Block B - Female Dormitory', 'Comfortable female dormitory with 24/7 security and study rooms', 25, 'female', 'Main Campus, Near Cafeteria'),
('Block C - Postgraduate Dorm', 'Mixed dormitory for postgraduate students with private study areas', 20, 'mixed', 'Postgraduate Campus'),
('Block D - Engineering Dorm', 'Male dormitory close to engineering faculty', 30, 'male', 'Engineering Campus');

-- Insert sample rooms
INSERT INTO rooms (dorm_id, room_number, capacity, floor, type, monthly_fee) VALUES
-- Block A rooms
(1, 'A101', 2, 1, 'double', 500.00),
(1, 'A102', 2, 1, 'double', 500.00),
(1, 'A103', 1, 1, 'single', 750.00),
(1, 'A104', 4, 1, 'quad', 350.00),
(1, 'A201', 2, 2, 'double', 500.00),
(1, 'A202', 2, 2, 'double', 500.00),
-- Block B rooms
(2, 'B101', 2, 1, 'double', 500.00),
(2, 'B102', 2, 1, 'double', 500.00),
(2, 'B103', 1, 1, 'single', 750.00),
(2, 'B201', 3, 2, 'triple', 400.00),
-- Block C rooms
(3, 'C101', 1, 1, 'single', 900.00),
(3, 'C102', 1, 1, 'single', 900.00),
(3, 'C103', 2, 1, 'double', 650.00),
-- Block D rooms
(4, 'D101', 2, 1, 'double', 500.00),
(4, 'D102', 4, 1, 'quad', 350.00),
(4, 'D201', 2, 2, 'double', 500.00);
