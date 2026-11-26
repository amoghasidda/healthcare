CREATE DATABASE IF NOT EXISTS smartcare CHARACTER SET utf8mb4;
USE smartcare;
DROP TABLE IF EXISTS appointments, health_articles, doctors, users, admin;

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
