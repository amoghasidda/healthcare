USE smartcare;
ALTER TABLE doctors ADD COLUMN email VARCHAR(120) UNIQUE, ADD COLUMN password VARCHAR(255);
-- Sample logins for the existing doctors (password: password)
UPDATE doctors SET email='ananya@smartcare.com' WHERE name='Dr. Ananya Rao';
UPDATE doctors SET email='rohit@smartcare.com'  WHERE name='Dr. Rohit Mehta';
UPDATE doctors SET email='sneha@smartcare.com'  WHERE name='Dr. Sneha Iyer';
UPDATE doctors SET email='arjun@smartcare.com'  WHERE name='Dr. Arjun Nair';
UPDATE doctors SET email='meera@smartcare.com'  WHERE name='Dr. Meera Kulkarni';
UPDATE doctors SET email='vikram@smartcare.com' WHERE name='Dr. Vikram Singh';
UPDATE doctors SET password='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE email IS NOT NULL;
