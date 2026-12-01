<?php
// Downloads the logged-in doctor's own appointments as a CSV (opens in Excel)
require 'includes/config.php'; need_doctor();
$did = (int)$_SESSION['did']; $f = $_GET['f'] ?? 'all';
$w = ['all' => '', 'today' => " AND a.appt_date=CURDATE()", 'upcoming' => " AND a.appt_date>=CURDATE() AND a.status<>'Cancelled'", 'pending' => " AND a.status='Pending'"][$f] ?? '';
$data = rows(q($db, "SELECT a.appt_date, a.appt_time, u.name, u.age, u.gender, u.phone, u.email, a.reason, a.status FROM appointments a JOIN users u ON u.id=a.user_id WHERE a.doctor_id=? $w ORDER BY a.appt_date, a.appt_time", 'i', [$did]));
$safe = fn($v) => (is_string($v) && $v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v; // stops spreadsheet formula injection
while (ob_get_level()) ob_end_clean();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="appointments_' . date('Y-m-d') . '.csv"');
$o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8
fputcsv($o, ['Date', 'Time', 'Patient', 'Age', 'Gender', 'Phone', 'Email', 'Reason', 'Status']);
foreach ($data as $r) fputcsv($o, array_map($safe, array_values($r)));
fclose($o);
