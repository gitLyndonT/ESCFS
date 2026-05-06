USE escfs_db;

-- Update workstations table with hardware columns
ALTER TABLE workstations ADD COLUMN IF NOT EXISTS cpu_info VARCHAR(255) AFTER os_info;
ALTER TABLE workstations ADD COLUMN IF NOT EXISTS ram_info VARCHAR(50) AFTER cpu_info;
ALTER TABLE workstations ADD COLUMN IF NOT EXISTS disk_info VARCHAR(50) AFTER ram_info;

-- Table for Scheduled Tasks
CREATE TABLE IF NOT EXISTS scheduled_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_name VARCHAR(100) NOT NULL,
    task_type ENUM('LOCK', 'MESSAGE', 'UPDATE_AGENT') NOT NULL,
    task_value TEXT,
    target_type ENUM('GLOBAL', 'GROUP', 'SINGLE') DEFAULT 'GLOBAL',
    target_id INT DEFAULT NULL, -- workstation_id if SINGLE
    schedule_time TIME NOT NULL,
    days_of_week VARCHAR(20) DEFAULT '1,2,3,4,5', -- 0=Sun, 6=Sat
    is_active TINYINT(1) DEFAULT 1,
    last_run TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
