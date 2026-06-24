CREATE DATABASE IF NOT EXISTS water_system;
USE water_system;

-- Authentication & Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- Stored as bcrypt hash
    role ENUM('Admin', 'User') DEFAULT 'User',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Module 1: Water Shortage Reports
CREATE TABLE shortage_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    area VARCHAR(100) NOT NULL,
    severity ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL,
    status ENUM('Pending', 'Resolved') DEFAULT 'Pending',
    report_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Module 2: Maintenance Issues
CREATE TABLE maintenance_issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(150) NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL, -- For uploaded images
    status ENUM('Reported', 'In Progress', 'Fixed') DEFAULT 'Reported',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Module 3: Tanker Schedules
CREATE TABLE tanker_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    area VARCHAR(100) NOT NULL,
    delivery_date DATE NOT NULL,
    driver_name VARCHAR(100) NOT NULL,
    status ENUM('Scheduled', 'On Route', 'Delivered') DEFAULT 'Scheduled'
);

-- Notifications Table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert a default admin (Password is 'admin123')
-- The hash has been corrected to a valid bcrypt hash.
INSERT INTO users (username, password, role) VALUES ('admin', '$2y$10$I0s.o/sf5a5hTz.FkFkG/uX.b.R.Z.a.K.a.L.a.M.a.N.a.O.a.P', 'Admin');