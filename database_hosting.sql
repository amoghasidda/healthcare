-- SmartCare database for shared hosting (phpMyAdmin > select YOUR database > Import).
-- Free hosts do not allow CREATE DATABASE, so create the database in the hosting panel first.
DROP TABLE IF EXISTS admin_logs, doctor_leaves, lab_reports, prescriptions, medical_records, health_logs, appointments, health_articles, doctors, users, admin;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20), age INT, gender ENUM('Male','Female','Other') DEFAULT 'Male',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);
CREATE TABLE doctors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  specialization VARCHAR(80) NOT NULL,
  location VARCHAR(80) NOT NULL,
  experience INT DEFAULT 0,
  fee DECIMAL(8,2) DEFAULT 0,
  photo VARCHAR(255),
  availability VARCHAR(120),
  bio TEXT,
  email VARCHAR(120) UNIQUE,
  password VARCHAR(255)
);
CREATE TABLE appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  doctor_id INT NOT NULL,
  appt_date DATE NOT NULL,
  appt_time VARCHAR(5) NOT NULL,
  reason VARCHAR(255),
  status ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);
CREATE TABLE health_articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  category VARCHAR(50) NOT NULL,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE health_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  weight DECIMAL(5,1) NULL, height DECIMAL(5,1) NULL,
  systolic INT NULL, diastolic INT NULL, sugar DECIMAL(5,1) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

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

-- Time-off / leave dates that doctors set; patients cannot book those dates.
CREATE TABLE IF NOT EXISTS doctor_leaves (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  leave_date DATE NOT NULL,
  reason VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_leave_per_day (doctor_id, leave_date),
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- Activity log of everything admins do (add/edit/delete, status changes, password resets...)
CREATE TABLE IF NOT EXISTS admin_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NULL,
  admin_name VARCHAR(50) NOT NULL,
  action VARCHAR(60) NOT NULL,
  details VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (created_at)
);

-- Sample data. Password for admin and patient is: password
INSERT INTO admin (username,password) VALUES ('admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO users (name,email,password,phone,age,gender) VALUES
('Test Patient','patient@smartcare.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','9876543210',28,'Male');
-- Doctor logins: ananya@smartcare.com, rohit@..., sneha@..., arjun@..., meera@..., vikram@... (password: password)
INSERT INTO doctors (name,specialization,location,experience,fee,photo,availability,bio,email,password) VALUES
('Dr. Ananya Rao','Cardiologist','Bengaluru',14,800,'https://ui-avatars.com/api/?name=Ananya+Rao&background=0d6efd&color=fff&size=200','Mon-Fri 09:00-17:00','Heart specialist focused on preventive cardiology.','ananya@smartcare.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Dr. Rohit Mehta','Dermatologist','Mumbai',9,600,'https://ui-avatars.com/api/?name=Rohit+Mehta&background=198754&color=fff&size=200','Mon-Sat 10:00-16:00','Skin, hair and cosmetic dermatology.','rohit@smartcare.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Dr. Sneha Iyer','Pediatrician','Chennai',11,500,'https://ui-avatars.com/api/?name=Sneha+Iyer&background=0dcaf0&color=fff&size=200','Mon-Fri 09:00-14:00','Child health and vaccination expert.','sneha@smartcare.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Dr. Arjun Nair','Orthopedic','Bengaluru',16,900,'https://ui-avatars.com/api/?name=Arjun+Nair&background=0d6efd&color=fff&size=200','Tue-Sat 11:00-17:00','Joint replacement and sports injuries.','arjun@smartcare.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Dr. Meera Kulkarni','Gynecologist','Pune',12,700,'https://ui-avatars.com/api/?name=Meera+Kulkarni&background=198754&color=fff&size=200','Mon-Fri 10:00-16:00','Women''s health and maternity care.','meera@smartcare.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Dr. Vikram Singh','General Physician','Delhi',7,400,'https://ui-avatars.com/api/?name=Vikram+Singh&background=0dcaf0&color=fff&size=200','Mon-Sun 09:00-17:00','Primary care for everyday health concerns.','vikram@smartcare.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO appointments (user_id,doctor_id,appt_date,appt_time,reason,status) VALUES
(1,1,DATE_ADD(CURDATE(),INTERVAL 3 DAY),'10:00','Routine heart check-up','Confirmed'),
(1,6,DATE_ADD(CURDATE(),INTERVAL 5 DAY),'11:00','Seasonal fever','Pending');
INSERT INTO health_articles (title,category,content) VALUES
('5 Habits for a Healthy Heart','Prevention','Walk 30 minutes daily, cut down on salt and processed food, sleep 7-8 hours, avoid smoking and get your blood pressure checked regularly.'),
('Staying Hydrated All Day','Wellness','Most adults need 2-3 litres of water a day. Carry a bottle, sip regularly and eat water-rich fruits like watermelon and oranges.'),
('Why Vaccinations Matter','Prevention','Vaccines protect you and the people around you. Keep your schedule up to date and ask your doctor about annual flu shots.'),
('Managing Stress Naturally','Wellness','Short breaks, deep breathing, regular exercise and talking to someone you trust can reduce everyday stress.');
INSERT INTO health_logs (user_id,log_date,weight,height,systolic,diastolic,sugar) VALUES
(1,DATE_SUB(CURDATE(),INTERVAL 35 DAY),78.5,175,128,84,108),
(1,DATE_SUB(CURDATE(),INTERVAL 28 DAY),77.9,175,126,82,104),
(1,DATE_SUB(CURDATE(),INTERVAL 21 DAY),77.2,175,124,80,101),
(1,DATE_SUB(CURDATE(),INTERVAL 14 DAY),76.4,175,122,80,98),
(1,DATE_SUB(CURDATE(),INTERVAL 7 DAY),75.8,175,120,78,95),
(1,CURDATE(),75.1,175,118,76,92);
-- Sample data for the test patient (user id 1) and sample doctors (ids 1, 3, 6)
INSERT INTO medical_records (user_id,doctor_id,diagnosis,condition_name,record_date,consultation_summary,follow_up) VALUES
(1,1,'Mild hypertension','Cardiovascular',DATE_SUB(CURDATE(),INTERVAL 60 DAY),'Blood pressure slightly elevated at 138/88. Advised lifestyle changes and home BP monitoring.','Review in 4 weeks. Reduce salt, walk 30 minutes daily.'),
(1,6,'Seasonal viral fever','Infection',DATE_SUB(CURDATE(),INTERVAL 20 DAY),'Fever and body ache for 2 days. No signs of complications.','Rest and fluids. Return if fever lasts more than 3 days.'),
(1,3,'Vitamin D deficiency','Nutrition',DATE_SUB(CURDATE(),INTERVAL 10 DAY),NULL,NULL);
INSERT INTO prescriptions (user_id,doctor_id,medical_record_id,medicine,dosage,instructions,prescribed_date) VALUES
(1,1,1,'Amlodipine','5 mg once daily','Take in the morning after breakfast.',DATE_SUB(CURDATE(),INTERVAL 60 DAY)),
(1,6,2,'Paracetamol','500 mg, up to 3 times daily','Take after food. Maximum 3 tablets a day.',DATE_SUB(CURDATE(),INTERVAL 20 DAY)),
(1,3,3,'Cholecalciferol','60,000 IU weekly','Take once a week for 8 weeks with milk.',DATE_SUB(CURDATE(),INTERVAL 10 DAY));
INSERT INTO lab_reports (user_id,doctor_id,report_name,report_date,description,file_name,original_name) VALUES
(1,6,'Complete Blood Count (CBC)',DATE_SUB(CURDATE(),INTERVAL 19 DAY),'Routine blood test. All values within normal range.','sample_cbc_report.pdf','cbc_report.pdf'),
(1,3,'Vitamin D Level',DATE_SUB(CURDATE(),INTERVAL 10 DAY),'Result pending PDF upload.',NULL,NULL);
