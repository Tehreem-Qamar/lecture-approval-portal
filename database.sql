-- ============================================================
-- Lecture Approval Portal — Review Tracking System
-- No files stored; lectures emailed as attachments
-- ============================================================

CREATE DATABASE IF NOT EXISTS lecture_approval;
USE lecture_approval;

-- Departments
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Users (faculty): lecturer, chairperson, dean, admin
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    department_id INT NOT NULL,
    role ENUM('lecturer','chairperson','dean','admin') NOT NULL DEFAULT 'lecturer',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

-- Courses (can be added dynamically by lecturers)
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    department_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

-- Lecture reviews — the core tracking table
-- No file stored; just metadata about what was sent
CREATE TABLE lecture_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    course_id INT NOT NULL,
    sent_by INT NOT NULL,
    reviewer_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,           -- original filename (for reference only)
    review_token VARCHAR(64) NOT NULL UNIQUE,   -- secret token for no-login review link
    status ENUM('sent','approved','revision_needed') DEFAULT 'sent',
    reviewer_comments TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    email_sent TINYINT(1) DEFAULT 0,
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (sent_by) REFERENCES users(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Notifications (in-portal bell icon)
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    review_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (review_id) REFERENCES lecture_reviews(id)
) ENGINE=InnoDB;

-- System settings (SMTP config)
CREATE TABLE settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
('smtp_enabled', '0'),
('smtp_host', 'smtp.gmail.com'),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_from_name', 'Lecture Approval Portal');

-- Seed data
INSERT INTO departments (name, code) VALUES
('Computer Science', 'CS'),
('Software Engineering', 'SE'),
('Artificial Intelligence', 'AI'),
('Information Technology', 'IT');

INSERT INTO users (full_name, email, password, department_id, role) VALUES
('System Admin', 'admin@juw.edu.pk', '$2y$10$placeholder_hash_admin', 1, 'admin');

INSERT INTO courses (code, title, department_id) VALUES
('CS3161', 'Data Mining', 1),
('CS3162', 'Data Visualization', 1),
('CS3163', 'Enterprise Web Development', 1),
('CS3164', 'Mobile Application Development', 1),
('CS3165', 'Database Systems', 1);
