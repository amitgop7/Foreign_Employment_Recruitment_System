-- Migration: job-specific skills and experience matching
-- Run this once in phpMyAdmin with foreign_employment_system selected.
-- Existing applications keep their profile-based details; new applications
-- will store job_experience and job_skills separately.

CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO skills (name) VALUES
('Construction'), ('Masonry'), ('Housekeeping'), ('Cleaning'), ('Laundry'),
('Customer Service'), ('Food Serving'), ('Inventory Management'),
('Stock Management'), ('Team Leadership'), ('Security'),
('Physical Fitness'), ('Alertness'), ('Welding');

ALTER TABLE applications
    ADD COLUMN job_experience VARCHAR(50) DEFAULT NULL AFTER vacancy_id,
    ADD COLUMN job_skills TEXT DEFAULT NULL AFTER job_experience;

UPDATE vacancies
SET qualification = CASE
    WHEN job_title = 'Construction Worker' THEN 'Below SEE'
    WHEN job_title = 'Housekeeping Staff' THEN 'SEE / SLC'
    WHEN job_title = 'Hotel Waiter/Waitress' THEN 'Plus Two / Intermediate'
    WHEN job_title = 'Warehouse Supervisor' THEN 'Bachelor Degree'
    WHEN job_title = 'Security Guard' THEN 'SEE / SLC'
    WHEN job_title = 'Welder' THEN 'Technical/Vocational Certificate'
    ELSE qualification
END
WHERE job_title IN ('Construction Worker', 'Housekeeping Staff', 'Hotel Waiter/Waitress',
                    'Warehouse Supervisor', 'Security Guard', 'Welder');

UPDATE vacancies
SET experience = CASE
    WHEN job_title IN ('Construction Worker', 'Housekeeping Staff', 'Security Guard') THEN '1–2 years'
    WHEN job_title = 'Hotel Waiter/Waitress' THEN '1–2 years'
    WHEN job_title IN ('Warehouse Supervisor', 'Welder') THEN '3–5 years'
    ELSE experience
END
WHERE job_title IN ('Construction Worker', 'Housekeeping Staff', 'Hotel Waiter/Waitress',
                    'Warehouse Supervisor', 'Security Guard', 'Welder');

UPDATE vacancies SET skills = 'Construction, Masonry' WHERE job_title = 'Construction Worker';
UPDATE vacancies SET skills = 'Cleaning, Laundry, Housekeeping' WHERE job_title = 'Housekeeping Staff';
UPDATE vacancies SET skills = 'Customer Service, Food Serving' WHERE job_title = 'Hotel Waiter/Waitress';
UPDATE vacancies SET skills = 'Inventory Management, Stock Management, Team Leadership' WHERE job_title = 'Warehouse Supervisor';
UPDATE vacancies SET skills = 'Security, Physical Fitness, Alertness' WHERE job_title = 'Security Guard';
UPDATE vacancies SET skills = 'Welding' WHERE job_title = 'Welder';
