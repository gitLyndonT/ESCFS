USE escfs_db;

-- Table for registered workstations
CREATE TABLE IF NOT EXISTS workstations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostname VARCHAR(100) NOT NULL UNIQUE,
    ip_address VARCHAR(45),
    os_info VARCHAR(255),
    status ENUM('online', 'offline') DEFAULT 'offline',
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table for activity logs (browsing/titles)
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workstation_id INT,
    window_title VARCHAR(255),
    url VARCHAR(2083),
    category VARCHAR(50) DEFAULT 'Uncategorized',
    is_threat TINYINT(1) DEFAULT 0,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (workstation_id) REFERENCES workstations(id) ON DELETE CASCADE
);

-- Table for remote intervention commands
CREATE TABLE IF NOT EXISTS remote_commands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workstation_id INT,
    command_type VARCHAR(50), -- e.g., 'CLOSE_WINDOW', 'LOCK_SCREEN', 'MESSG'
    command_value VARCHAR(255),
    status ENUM('pending', 'executed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (workstation_id) REFERENCES workstations(id) ON DELETE CASCADE
);

-- Pre-populate with a sample workstation if none exists
INSERT IGNORE INTO workstations (hostname, ip_address, os_info, status) 
VALUES ('WORKSTATION-B04', '192.168.1.104', 'Windows 10', 'online');
