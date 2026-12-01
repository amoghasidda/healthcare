<?php
// Admin-only CSV downloads: patients, doctors, appointments (respects the appointment filters). Passwords are never exported.
require 'includes/config.php'; require_once 'includes/admin_helpers.php'; need_admin();
$type = $_GET['type'] ?? '';
if ($type === 'patients') { $head = ['ID', 'Name', 'Email', 'Phone', 'Age', 'Gender', 'Joined']; $data = rows(q($db, "SELECT id,name,email,phone,age,gender,created_at FROM users ORDER BY id"));
} elseif ($type === 'doctors') { $head = ['ID', 'Name', 'Specialization', 'Location', 'Experience', 'Fee', 'Login email', 'Availability']; $data = rows(q($db, "SELECT id,name,specialization,location,experience,fee,email,availability FROM doctors ORDER BY id"));
} elseif ($type === 'appointments') {
    [$f, $t, $p] = appt_filter($_GET); $head = ['ID', 'Date', 'Time', 'Patient', 'Patient email', 'Doctor', 'Reason', 'Status'];
    $data = rows(q($db, "SELECT a.id,a.appt_date,a.appt_time,u.name AS patient,u.email AS patient_email,d.name AS doctor,a.reason,a.status FROM appointments a JOIN users u ON u.id=a.user_id JOIN doctors d ON d.id=a.doctor_id WHERE 1=1 $f ORDER BY a.appt_date DESC, a.appt_time DESC", $t, $p));
} else { http_response_code(400); exit('Unknown export type.'); }
admin_log($db, 'Exported CSV', $type . ' (' . count($data) . ' rows)');
while (ob_get_level()) ob_end_clean();
header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $type . '_' . date('Y-m-d') . '.csv"');
$o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, $head);
foreach ($data as $r) fputcsv($o, array_map('csv_safe', array_values($r)));
fclose($o);
