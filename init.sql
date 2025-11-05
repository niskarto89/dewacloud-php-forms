-- init.sql: schema + seed admin
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') DEFAULT 'admin',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS forms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  slug VARCHAR(120) UNIQUE NOT NULL,
  created_by INT,
  open_at DATETIME NULL,
  close_at DATETIME NULL,
  theme_color VARCHAR(20) NULL,
  max_responses INT NULL,
  theme_preset VARCHAR(20) NULL,
  timezone_str VARCHAR(64) NULL,
  notified_quota TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS form_fields (
  id INT AUTO_INCREMENT PRIMARY KEY,
  form_id INT NOT NULL,
  label VARCHAR(200) NOT NULL,
  field_type ENUM('text','number','textarea','radio','checkbox','date','file','email') NOT NULL,
  pattern VARCHAR(255) NULL,
  min_value DOUBLE NULL,
  max_value DOUBLE NULL,
  min_length INT NULL,
  max_length INT NULL,
  unique_per_email TINYINT(1) DEFAULT 0,
  options TEXT NULL, -- JSON-encoded for radio/checkbox
  required TINYINT(1) DEFAULT 0,
  position INT DEFAULT 0,
  FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS responses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  form_id INT NOT NULL,
  user_ip VARCHAR(64),
  submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS response_details (
  id INT AUTO_INCREMENT PRIMARY KEY,
  response_id INT NOT NULL,
  field_id INT NOT NULL,
  answer TEXT,
  FOREIGN KEY (response_id) REFERENCES responses(id) ON DELETE CASCADE,
  FOREIGN KEY (field_id) REFERENCES form_fields(id) ON DELETE CASCADE
);

-- seed admin: email admin@example.com / password admin123
INSERT INTO users (email, password_hash, role) VALUES
('admin@example.com', '$2y$10$9e8M7i2rH0h7awcDqLzFQee7cRr3l7c3vX3mWFS7d8aI3D1vA2mji', 'admin')
ON DUPLICATE KEY UPDATE email=email;
