USE nurse_inventory_db;

CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(50) NOT NULL,
  table_name VARCHAR(100) NOT NULL,
  record_id INT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_table_record (table_name, record_id),
  INDEX idx_audit_created_at (created_at)
);

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_no VARCHAR(50) NULL UNIQUE,
  surname VARCHAR(100) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  gender VARCHAR(20) NULL,
  section VARCHAR(120) NULL,
  office_assignment VARCHAR(150) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_employee_name (surname, first_name),
  INDEX idx_employee_section (section)
);

ALTER TABLE medicines ADD COLUMN IF NOT EXISTS batch_number VARCHAR(100) NULL;
ALTER TABLE medicines ADD COLUMN IF NOT EXISTS supplier VARCHAR(191) NULL;
ALTER TABLE medicines ADD COLUMN IF NOT EXISTS expiration_date DATE NULL;
ALTER TABLE medicine_stock_logs ADD COLUMN IF NOT EXISTS previous_stock INT NULL;
ALTER TABLE medicine_stock_logs ADD COLUMN IF NOT EXISTS new_stock INT NULL;
ALTER TABLE medicine_stock_logs ADD COLUMN IF NOT EXISTS reference_type VARCHAR(50) NULL;
ALTER TABLE medicine_stock_logs ADD COLUMN IF NOT EXISTS reference_id INT NULL;

INSERT IGNORE INTO employees (employee_no, surname, first_name, gender, section, office_assignment, created_by)
SELECT DISTINCT employee_no, surname, first_name, gender, section, office_assignment, created_by
FROM consultation_entries
WHERE employee_no IS NOT NULL AND employee_no <> '';
