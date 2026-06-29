-- EASTC Students Organization (EASTCSO) Database Schema
-- Database: eastcso_db

CREATE DATABASE IF NOT EXISTS eastcso_db;
USE eastcso_db;

-- Admin Users Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Leaders Table
CREATE TABLE IF NOT EXISTS leaders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    photo VARCHAR(255),
    term_start DATE,
    term_end DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Events Table
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    event_date DATE NOT NULL,
    venue VARCHAR(255) NOT NULL,
    description TEXT,
    organizer VARCHAR(100),
    image VARCHAR(255),
    status ENUM('upcoming','past') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Announcements Table
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Gallery Table
CREATE TABLE IF NOT EXISTS gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    image VARCHAR(255) NOT NULL,
    category VARCHAR(100) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Contact Messages Table
CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Newsletter Subscriptions Table
CREATE TABLE IF NOT EXISTS newsletter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default Admin (password: admin123)
INSERT INTO admins (username, password, email) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@eastcso.ac.tz');

-- Sample Leaders
INSERT INTO leaders (name, position, email, phone, term_start, term_end) VALUES
('John Doe', 'President', 'john.doe@eastcso.ac.tz', '+255 123 456 789', '2024-01-01', '2025-12-31'),
('Jane Smith', 'Vice President', 'jane.smith@eastcso.ac.tz', '+255 123 456 790', '2024-01-01', '2025-12-31'),
('Ali Hassan', 'Secretary General', 'ali.hassan@eastcso.ac.tz', '+255 123 456 791', '2024-01-01', '2025-12-31');

-- Sample Events
INSERT INTO events (title, event_date, venue, description, organizer, status) VALUES
('EASTCSO Annual General Meeting', '2025-08-15', 'Main Auditorium', 'Annual meeting to discuss organizational goals and achievements.', 'Executive Committee', 'upcoming'),
('Career Fair 2025', '2025-09-20', 'Sports Complex', 'Connecting students with potential employers and career opportunities.', 'Career Guidance Team', 'upcoming'),
('Cultural Day Celebration', '2025-07-10', 'Campus Grounds', 'Celebrating diversity and cultural heritage of EASTC students.', 'Cultural Committee', 'past');

-- Sample Announcements
INSERT INTO announcements (title, content) VALUES
('Welcome to EASTCSO Portal', 'We are excited to launch our new web portal. Stay tuned for updates!'),
('Registration Open for Clubs', 'Students can now register for various clubs and associations.'),
('Exam Schedule Released', 'The end-of-semester examination schedule is now available.');

-- Sample Gallery
INSERT INTO gallery (title, image, category) VALUES
('Opening Ceremony', 'images/gallery/event1.jpg', 'events'),
('Graduation Day', 'images/gallery/event2.jpg', 'events'),
('Sports Day', 'images/gallery/event3.jpg', 'sports');

-- Students Table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    student_id VARCHAR(50) UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Comments Table
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    announcement_id INT NOT NULL,
    student_id INT NOT NULL,
    comment TEXT NOT NULL,
    reply TEXT DEFAULT NULL,
    replied_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Default Student (password: student123)
INSERT INTO students (full_name, email, student_id, password) VALUES ('Demo Student', 'student@eastc.ac.tz', 'EASTC/2024/001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
