<?php
// Streams a lab report PDF ONLY to the patient who owns it, or the doctor who issued it.
require 'includes/config.php';
if (empty($_SESSION['uid']) && empty($_SESSION['did'])) { flash('Please login to download reports.', 'warning'); header('Location: login.php'); exit; }
$id = (int)($_GET['id'] ?? 0);
$r = rows(q($db, "SELECT * FROM lab_reports WHERE id=?", 'i', [$id]));
$r = $r[0] ?? null;
$ownsIt = $r && !empty($_SESSION['uid']) && (int)$_SESSION['uid'] === (int)$r['user_id'];
$issuedIt = $r && !empty($_SESSION['did']) && $r['doctor_id'] !== null && (int)$_SESSION['did'] === (int)$r['doctor_id'];
$path = $r && $r['file_name'] ? __DIR__ . '/uploads/lab_reports/' . basename($r['file_name']) : '';
if (!($ownsIt || $issuedIt) || !$path || !is_file($path)) { http_response_code(404); exit('Report not found.'); } // same answer for "not yours" and "missing"
$name = trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', $r['report_name']), '_') ?: 'report';
while (ob_get_level()) ob_end_clean();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $name . '_' . $r['report_date'] . '.pdf"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
