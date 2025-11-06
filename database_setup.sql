-- Database setup for Program Report System
-- Create database if not exists
CREATE DATABASE IF NOT EXISTS school_management;
USE school_management;

-- Create program_reports table
CREATE TABLE IF NOT EXISTS program_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Page 1: Basic Information
    program VARCHAR(255) NOT NULL,
    date VARCHAR(100) NOT NULL,
    location VARCHAR(255) NOT NULL,
    time VARCHAR(100) NOT NULL,
    students_count INT DEFAULT 0,
    teachers_count INT DEFAULT 0,
    admin_count INT DEFAULT 0,
    hadir_name VARCHAR(255),
    hadir_title VARCHAR(255),
    guru1 VARCHAR(255),
    guru1_title VARCHAR(255),
    guru2 VARCHAR(255),
    guru2_title VARCHAR(255),
    guru3 VARCHAR(255),
    guru4 VARCHAR(255),
    guru5 VARCHAR(255),
    guru6 VARCHAR(255),
    guru_additional TEXT,
    
    -- Page 2: Activity Details (stored as TEXT for flexibility)
    activity_details TEXT,
    summary_report TEXT,
    
    -- Page 3: Photos and Signatures
    photo1_path VARCHAR(500),
    photo2_path VARCHAR(500),
    photo3_path VARCHAR(500),
    photo4_path VARCHAR(500),
    prepared_by_name VARCHAR(255),
    prepared_by_title VARCHAR(255),
    prepared_by_school VARCHAR(255),
    prepared_date DATE,
    verified_by_name VARCHAR(255),
    verified_by_title VARCHAR(255),
    verified_by_school VARCHAR(255),
    verified_date DATE,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_program (program)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data (optional)
-- INSERT INTO program_reports (
--     program, date, location, time, 
--     students_count, teachers_count, admin_count, 
--     hadir_name, hadir_title, 
--     guru1, guru1_title,
--     activity_details, summary_report,
--     prepared_by_name, prepared_by_title, prepared_by_school,
--     verified_by_name, verified_by_title, verified_by_school
-- ) VALUES (
--     'Lawatan Sambil Belajar di Taman Agroteknologi MARDI Tanjong Karang', 
--     '19 Ogos 2025 (Sabtu)', 
--     'Taman Agroteknologi MARDI Tanjong Karang', 
--     '7.30 pagi - 5.30 petang', 
--     50, 6, 1, 
--     'Dr. Kama Bin Shaffeei', 
--     'Chief of Education Sekolah Rendah Seri Budiman', 
--     'Sharifah Nuraini binti Syed Fesal', 
--     'Guru Penolong Kanan',
--     'Activity details here...',
--     'Summary report here...',
--     'Muhamad Luqman bin Zainal',
--     'Guru Akademik',
--     'Sekolah Rendah Seri Budiman',
--     'Dr. Kama Bin Shaffeei',
--     'Chief of Education',
--     'Sekolah Rendah Seri Budiman'
-- );

-- Create activity_items table for flexible activity list storage
CREATE TABLE IF NOT EXISTS activity_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    item_order INT NOT NULL,
    activity_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES program_reports(id) ON DELETE CASCADE,
    INDEX idx_report (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create summary_items table for flexible summary list storage
CREATE TABLE IF NOT EXISTS summary_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    item_order INT NOT NULL,
    summary_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES program_reports(id) ON DELETE CASCADE,
    INDEX idx_report (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
