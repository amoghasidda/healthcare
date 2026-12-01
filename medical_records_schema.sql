USE smartcare;
-- Run this once on an existing database. (database.sql already includes it for fresh installs.)
CREATE TABLE IF NOT EXISTS medical_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  doctor_id INT NULL,
  appointment_id INT NULL,
  diagnosis VARCHAR(150) NOT NULL,
  condition_name VARCHAR(100) NOT NULL,
  record_date DATE NOT NULL,
  consultation_summary TEXT NULL,
  follow_up TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  INDEX (user_id, record_date)
);
CREATE TABLE IF NOT EXISTS prescriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  doctor_id INT NULL,
  medical_record_id INT NULL,
  medicine VARCHAR(100) NOT NULL,
  dosage VARCHAR(100) NOT NULL,
  instructions VARCHAR(500) NULL,
  prescribed_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
  FOREIGN KEY (medical_record_id) REFERENCES medical_records(id) ON DELETE SET NULL,
  INDEX (user_id, prescribed_date)
);
CREATE TABLE IF NOT EXISTS lab_reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  doctor_id INT NULL,
  report_name VARCHAR(120) NOT NULL,
  report_date DATE NOT NULL,
  description VARCHAR(500) NULL,
  file_name VARCHAR(80) NULL,       -- stored (random) file name inside uploads/lab_reports/
  original_name VARCHAR(150) NULL,  -- name the doctor uploaded
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
  INDEX (user_id, report_date)
);
