-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS escfs_db;
USE escfs_db;

-- Create the admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert a default admin account (password is 'admin123' hashed with bcrypt)
-- Using a dummy hash for now, will replace with proper hash if needed or let user change it.
-- For demonstration: 'admin' / 'admin123'
INSERT INTO admins (username, password, email) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@escfs.com')
ON DUPLICATE KEY UPDATE username=username;
