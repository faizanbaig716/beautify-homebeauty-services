-- Create Database
CREATE DATABASE IF NOT EXISTS beautify_db;
USE beautify_db;

-- Users Table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    cnic VARCHAR(15) NOT NULL UNIQUE,
    contact_number VARCHAR(15) NOT NULL,
    address TEXT NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('admin', 'client') DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories Table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Services Table
CREATE TABLE services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image_path VARCHAR(255),
    gender ENUM('male', 'female', 'both') DEFAULT 'both',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Appointments Table
CREATE TABLE appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    service_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    address TEXT NOT NULL,
    contact_number VARCHAR(15) NOT NULL,
    payment_method ENUM('cash', 'credit_card', 'debit_card', 'easypaisa', 'jazzcash') NOT NULL,
    special_instructions TEXT,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Payments Table (Optional for future expansion)
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    appointment_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50) NOT NULL,
    transaction_id VARCHAR(100),
    payment_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
);

-- Insert Default Admin User
INSERT INTO users (full_name, dob, cnic, contact_number, address, email, username, password, user_type) VALUES
('Administrator', '1990-01-01', '12345-1234567-1', '+923001234567', 'Admin Address', 'admin@beautify.com', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert Categories
INSERT INTO categories (name, description) VALUES
('Makeup Services', 'Professional makeup services for all occasions including bridal, party, and engagement makeup'),
('Hair Styling Service', 'Complete hair care services including haircuts, styling, coloring, and bridal hairstyles'),
('Facial Services', 'Rejuvenating facial treatments for glowing and healthy skin'),
('Nails Services', 'Manicure, pedicure, and nail art services for beautiful hands and feet');

-- Insert Services
INSERT INTO services (category_id, name, description, price, gender) VALUES
-- Makeup Services
(1, 'Engagement Makeup', 'Professional makeup for engagement ceremony with long-lasting finish', 5000.00, 'female'),
(1, 'Nikkah Makeup', 'Elegant and sophisticated makeup for Nikkah ceremony', 6000.00, 'female'),
(1, 'Mehndi Makeup', 'Vibrant and colorful makeup for Mehndi function', 4500.00, 'female'),
(1, 'Mayun Makeup', 'Traditional yellow makeup for Mayun ceremony', 4000.00, 'female'),
(1, 'Party Makeup', 'Glamorous makeup for parties and special events', 3500.00, 'both'),
(1, 'Soft Makeup', 'Natural and subtle makeup for daily wear', 2500.00, 'both'),
(1, 'Glam Makeup', 'Bold and dramatic makeup for special occasions', 4000.00, 'both'),
(1, 'Bridal Makeup', 'Complete bridal makeup package with trials', 15000.00, 'female'),

-- Hair Styling Services
(2, 'Blowdry', 'Professional blow drying and styling', 1500.00, 'both'),
(2, 'Hairstyle', 'Special occasion hairstyling', 2000.00, 'both'),
(2, 'Hair Cut', 'Professional haircut and styling', 1200.00, 'both'),
(2, 'Bridal Hairstyle', 'Elaborate bridal hairstyling', 5000.00, 'female'),
(2, 'Hair Dye Application', 'Professional hair color application', 2500.00, 'both'),

-- Facial Services
(3, 'Cleanser', 'Deep cleansing facial for clean pores', 2000.00, 'both'),
(3, 'Face Polisher', 'Exfoliating treatment for smooth skin', 2500.00, 'both'),
(3, 'Dermaclear Facial', 'Advanced facial for clear skin', 3500.00, 'both'),
(3, 'Dermaclear Facial with Polisher', 'Complete facial with polishing', 4500.00, 'both'),
(3, 'Janssen Whitening Facial', 'Whitening facial for bright complexion', 4000.00, 'both'),
(3, 'Janssen Whitening Facial with Polisher', 'Whitening facial with exfoliation', 5000.00, 'both'),
(3, 'HydraFacial', 'Hydrating facial for moisturized skin', 6000.00, 'both'),

-- Nails Services
(4, 'Classic Manicure', 'Basic manicure with nail shaping and polish', 1000.00, 'both'),
(4, 'Classic Pedicure', 'Basic pedicure with foot care and polish', 1500.00, 'both'),
(4, 'Classic Mani Pedi', 'Combined manicure and pedicure', 2000.00, 'both'),
(4, 'Signature Manicure', 'Premium manicure with extra care', 1500.00, 'both'),
(4, 'Signature Pedicure', 'Premium pedicure with massage', 2000.00, 'both'),
(4, 'Signature Mani Pedi', 'Premium combined manicure and pedicure', 3000.00, 'both');

-- Create Indexes for better performance
CREATE INDEX idx_appointments_date ON appointments(appointment_date);
CREATE INDEX idx_appointments_status ON appointments(status);
CREATE INDEX idx_appointments_client ON appointments(client_id);
CREATE INDEX idx_services_category ON services(category_id);
CREATE INDEX idx_users_type ON users(user_type);