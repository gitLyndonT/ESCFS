-- ESCFS Blocked Items Table
CREATE TABLE IF NOT EXISTS blocked_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_type ENUM('URL', 'FILE') NOT NULL,
    item_value VARCHAR(255) NOT NULL,
    reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Initial basic blocks for testing
INSERT INTO blocked_items (item_type, item_value, reason) VALUES 
('URL', 'scandal-site.com', 'Prohibited content'),
('URL', 'malware-hub.net', 'Security risk'),
('FILE', 'calc.exe', 'Policy enforcement test');
