-- Add new columns to existing tables
-- Run this file to add new columns

-- Add to users table
ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL AFTER updated_at;
ALTER TABLE users ADD COLUMN timezone VARCHAR(50) DEFAULT 'UTC' AFTER last_login;
ALTER TABLE users ADD COLUMN social_media TEXT AFTER github;

-- Add to courses table  
ALTER TABLE courses ADD COLUMN language VARCHAR(10) DEFAULT 'en' AFTER level;
ALTER TABLE courses ADD COLUMN difficulty_level INT DEFAULT 1 AFTER language;
ALTER TABLE courses ADD COLUMN subtitle_available BOOLEAN DEFAULT FALSE AFTER difficulty_level;

-- Add to jobs table
ALTER TABLE jobs ADD COLUMN work_type ENUM('remote', 'onsite', 'hybrid') DEFAULT 'remote' AFTER job_type;
ALTER TABLE jobs ADD COLUMN salary_range VARCHAR(50) AFTER work_type;
