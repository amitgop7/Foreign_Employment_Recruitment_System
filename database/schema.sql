-- =====================================================================
-- Foreign Employment Recruitment Management System - Database Schema
-- Nepal Foreign Employment Portal
-- Run this in phpMyAdmin or via: mysql -u root -p < schema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS foreign_employment_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foreign_employment_system;

-- ---------------------------------------------------------------------
-- USERS  (all roles: applicant, recruiter, admin)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('applicant','recruiter','admin') NOT NULL DEFAULT 'applicant',
    status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- APPLICANTS  (extended profile for role = applicant)
-- ---------------------------------------------------------------------
CREATE TABLE applicants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date_of_birth DATE DEFAULT NULL,
    gender ENUM('Male','Female','Other') DEFAULT NULL,
    citizenship VARCHAR(100) DEFAULT 'Nepali',
    address VARCHAR(255) DEFAULT NULL,
    province VARCHAR(100) DEFAULT NULL,
    district VARCHAR(100) DEFAULT NULL,
    municipality VARCHAR(100) DEFAULT NULL,
    education VARCHAR(255) DEFAULT NULL,
    experience TEXT DEFAULT NULL,
    skills TEXT DEFAULT NULL,
    passport_number VARCHAR(50) DEFAULT NULL,
    passport_expiry DATE DEFAULT NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- RECRUITERS  (extended profile for role = recruiter)
-- ---------------------------------------------------------------------
CREATE TABLE recruiters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    designation VARCHAR(150) DEFAULT NULL,
    contact_info VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- EMPLOYERS (foreign companies)
-- ---------------------------------------------------------------------
CREATE TABLE employers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(200) NOT NULL,
    country VARCHAR(100) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    contact_info VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- VACANCIES
-- ---------------------------------------------------------------------
CREATE TABLE vacancies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recruiter_id INT NOT NULL,
    employer_id INT DEFAULT NULL,
    job_title VARCHAR(200) NOT NULL,
    country VARCHAR(100) NOT NULL,
    category VARCHAR(100) DEFAULT NULL,
    vacancies_count INT DEFAULT 1,
    salary DECIMAL(12,2) DEFAULT NULL,
    currency VARCHAR(10) DEFAULT 'USD',
    employment_type VARCHAR(50) DEFAULT 'Full-Time',
    qualification VARCHAR(255) DEFAULT NULL,
    experience VARCHAR(150) DEFAULT NULL,
    skills VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    requirements TEXT DEFAULT NULL,
    working_hours VARCHAR(100) DEFAULT NULL,
    overtime VARCHAR(150) DEFAULT NULL,
    accommodation VARCHAR(150) DEFAULT NULL,
    food VARCHAR(150) DEFAULT NULL,
    transportation VARCHAR(150) DEFAULT NULL,
    contract_duration VARCHAR(100) DEFAULT NULL,
    age_requirement VARCHAR(50) DEFAULT NULL,
    gender_requirement VARCHAR(50) DEFAULT 'Any',
    other_requirements TEXT DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('draft','pending','published','closed','rejected','expired') NOT NULL DEFAULT 'pending',
    deadline DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recruiter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (employer_id) REFERENCES employers(id) ON DELETE SET NULL,
    INDEX idx_country (country),
    INDEX idx_status (status),
    INDEX idx_category (category)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- REUSABLE SKILLS (shared by vacancy requirements and applications)
-- ---------------------------------------------------------------------
CREATE TABLE skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO skills (name) VALUES
('Construction'), ('Masonry'), ('Housekeeping'), ('Cleaning'), ('Laundry'),
('Customer Service'), ('Food Serving'), ('Inventory Management'),
('Stock Management'), ('Team Leadership'), ('Security'),
('Physical Fitness'), ('Alertness'), ('Welding');

-- ---------------------------------------------------------------------
-- APPLICATIONS
-- ---------------------------------------------------------------------
CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    vacancy_id INT NOT NULL,
    job_experience VARCHAR(50) DEFAULT NULL,
    job_skills TEXT DEFAULT NULL,
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('submitted','under_review','selected','rejected','processing','completed') NOT NULL DEFAULT 'submitted',
    current_stage VARCHAR(50) NOT NULL DEFAULT 'Application Submitted',
    remarks TEXT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_application (applicant_id, vacancy_id),
    FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (vacancy_id) REFERENCES vacancies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- APPLICATION STAGES (SHRAM, Medical, Orientation, Work Permit, Contract, E-Visa)
-- ---------------------------------------------------------------------
CREATE TABLE application_stages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    stage_name ENUM('SHRAM','Medical','Orientation','Work Permit','Contract Paper','E-Visa') NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Pending',
    updated_date DATE DEFAULT NULL,
    remarks TEXT DEFAULT NULL,
    document VARCHAR(255) DEFAULT NULL,
    updated_by INT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_stage (application_id, stage_name),
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- FLIGHTS (final stage)
-- ---------------------------------------------------------------------
CREATE TABLE flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL UNIQUE,
    flight_date DATE DEFAULT NULL,
    flight_time TIME DEFAULT NULL,
    airline VARCHAR(150) DEFAULT NULL,
    flight_number VARCHAR(50) DEFAULT NULL,
    departure_airport VARCHAR(150) DEFAULT NULL,
    destination_airport VARCHAR(150) DEFAULT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Pending',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- DOCUMENTS
-- ---------------------------------------------------------------------
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    application_id INT DEFAULT NULL,
    document_type VARCHAR(100) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- NOTIFICATIONS
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    application_id INT DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    message VARCHAR(500) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- SEED DATA
-- =====================================================================

-- Default Administrator  (email: admin@nepalforeignjobs.com / password: Admin@123)
INSERT INTO users (name, email, phone, password, role, status) VALUES
('System Administrator', 'admin@nepalforeignjobs.com', '9800000000',
 '$2y$10$YPFqD/xGO341LERaGb6DZ.kawrWUR72b7X7C3EJsucgGWNqYuxHQi', 'admin', 'active');

-- Sample recruiter (email: recruiter@nepalforeignjobs.com / password: Recruiter@123)
INSERT INTO users (name, email, phone, password, role, status) VALUES
('Sita Sharma', 'recruiter@nepalforeignjobs.com', '9811111111',
 '$2y$10$X4YKnf27sOmuuHzyBSm.eujsPKD1d3NWxBWY5rObwN5YNQ.1ibA3m', 'recruiter', 'active');
INSERT INTO recruiters (user_id, designation, contact_info) VALUES
(2, 'Senior Recruitment Officer', '9811111111');

-- Sample employers
INSERT INTO employers (company_name, country, address, contact_info) VALUES
('Al-Rayyan Construction LLC', 'Qatar', 'Doha, Qatar', 'hr@alrayyan-qa.com'),
('Gulf Facilities Management', 'Saudi Arabia', 'Riyadh, Saudi Arabia', 'careers@gulf-fm.sa'),
('Emirates Hospitality Group', 'UAE', 'Dubai, UAE', 'jobs@ehg-uae.com'),
('Kuwait Gulf Trading Co.', 'Kuwait', 'Kuwait City, Kuwait', 'recruit@kgt.com.kw'),
('Bahrain Logistics Co.', 'Bahrain', 'Manama, Bahrain', 'hr@bahrainlogistics.bh'),
('Oman Steel Industries', 'Oman', 'Muscat, Oman', 'careers@omansteel.om');

-- Sample vacancies
INSERT INTO vacancies (recruiter_id, employer_id, job_title, country, category, vacancies_count, salary, currency,
    employment_type, qualification, experience, skills, description, requirements, working_hours, overtime,
    accommodation, food, transportation, contract_duration, age_requirement, gender_requirement, status, deadline) VALUES
(2, 1, 'Construction Worker', 'Qatar', 'Construction', 25, 1200.00, 'QAR', 'Full-Time',
 'Below SEE', '1–2 years', 'Construction, Masonry',
 'Al-Rayyan Construction is hiring general construction workers for a major infrastructure project in Doha.',
 'Must pass medical exam. No criminal record. Willing to relocate.',
 '8 hours/day, 6 days/week', 'Paid overtime as per company policy',
 'Free company accommodation', 'Free meals provided', 'Free transportation to site',
 '2 years (renewable)', '20-40 years', 'Male', 'published', DATE_ADD(CURDATE(), INTERVAL 45 DAY)),
(2, 2, 'Housekeeping Staff', 'Saudi Arabia', 'Hospitality', 15, 1500.00, 'SAR', 'Full-Time',
 'SEE / SLC', '1–2 years', 'Cleaning, Laundry, Housekeeping',
 'Gulf Facilities Management seeks housekeeping staff for corporate offices in Riyadh.',
 'Basic English communication preferred. Medical fitness required.',
 '8 hours/day, 6 days/week', 'As per Saudi labor law',
 'Free shared accommodation', 'Free meals provided', 'Free transportation',
 '2 years (renewable)', '21-38 years', 'Female', 'published', DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
(2, 3, 'Hotel Waiter/Waitress', 'UAE', 'Hospitality', 10, 1800.00, 'AED', 'Full-Time',
 'Plus Two / Intermediate', '1–2 years', 'Customer Service, Food Serving',
 'Emirates Hospitality Group is hiring experienced waitstaff for 5-star hotels in Dubai.',
 'Prior hotel experience required. Good communication skills.',
 '9 hours/day, 6 days/week', 'Paid overtime',
 'Free company accommodation', 'Free meals provided', 'Free transportation',
 '2 years (renewable)', '21-35 years', 'Any', 'published', DATE_ADD(CURDATE(), INTERVAL 60 DAY)),
(2, 4, 'Warehouse Supervisor', 'Kuwait', 'Logistics', 5, 350.00, 'KWD', 'Full-Time',
 'Bachelor Degree', '3–5 years', 'Inventory Management, Stock Management, Team Leadership',
 'Kuwait Gulf Trading Co. requires an experienced warehouse supervisor to oversee daily logistics operations.',
 'Prior supervisory experience mandatory. Valid driving license preferred.',
 '9 hours/day, 6 days/week', 'As per company policy',
 'Accommodation allowance provided', 'Food allowance provided', 'Company transportation',
 '2 years (renewable)', '25-45 years', 'Any', 'published', DATE_ADD(CURDATE(), INTERVAL 40 DAY)),
(2, 5, 'Security Guard', 'Bahrain', 'Security', 20, 150.00, 'BHD', 'Full-Time',
 'SEE / SLC', '1–2 years', 'Security, Physical Fitness, Alertness',
 'Bahrain Logistics Co. is looking for security guards for warehouse and facility protection.',
 'Prior security or army/police background preferred.',
 '12 hours/day (shift based)', 'Paid overtime',
 'Free company accommodation', 'Free meals provided', 'Free transportation',
 '2 years (renewable)', '22-40 years', 'Male', 'published', DATE_ADD(CURDATE(), INTERVAL 25 DAY)),
(2, 6, 'Welder', 'Oman', 'Skilled Labour', 12, 220.00, 'OMR', 'Full-Time',
 'Technical/Vocational Certificate', '3–5 years', 'Welding',
 'Oman Steel Industries requires certified welders for its steel fabrication plant in Muscat.',
 'Welding certificate/trade test required. Must pass skill test.',
 '8 hours/day, 6 days/week', 'Paid overtime',
 'Free company accommodation', 'Free meals provided', 'Free transportation',
 '2 years (renewable)', '22-42 years', 'Male', 'published', DATE_ADD(CURDATE(), INTERVAL 50 DAY));
