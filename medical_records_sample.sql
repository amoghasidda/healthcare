USE smartcare;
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
