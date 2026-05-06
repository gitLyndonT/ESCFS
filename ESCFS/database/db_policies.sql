USE escfs_db;

-- Table for Global System Policies
CREATE TABLE IF NOT EXISTS system_policies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    policy_name VARCHAR(100) NOT NULL UNIQUE,
    policy_value TEXT,
    policy_type ENUM('toggle', 'list', 'text') DEFAULT 'text',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Initial Policies
INSERT IGNORE INTO system_policies (policy_name, policy_value, policy_type) VALUES 
('office_hours_strict', '0', 'toggle'),
('blocked_keywords', 'malware,phishing,illegal,gamble', 'list'),
('agent_report_interval', '10', 'text'),
('auto_lock_threats', '1', 'toggle');
