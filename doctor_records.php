<?php $title = 'Patient Records'; require 'includes/header.php'; require_once 'includes/records_helpers.php'; need_doctor();
if (!records_tables_ready($db)) { echo missing_tables_notice('medical_records_schema.sql'); require 'includes/footer.php'; exit; }
$did = (int)$_SESSION['did'];
$pid = (int)($_GET['patient'] ?? $_POST['patient'] ?? 0);
// A doctor may only manage records of a patient who has a (non-cancelled) appointment with them
$pt = rows(q($db, "SELECT u.id, u.name, u.age, u.gender FROM users u WHERE u.id=? AND EXISTS (SELECT 1 FROM appointments a WHERE a.user_id=u.id AND a.doctor_id=? AND a.status<>'Cancelled')", 'ii', [$pid, $did]));
if (!$pt) { flash('You can only manage records of patients who have an appointment with you.', 'danger'); header('Location: doctor.php'); exit; }
$pt = $pt[0];
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$appts = rows(q($db, "SELECT id, appt_date, appt_time FROM appointments WHERE user_id=? AND doctor_id=? AND status<>'Cancelled' ORDER BY appt_date DESC", 'ii', [$pid, $did]));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['a'] ?? ''; $err = ''; $today = date('Y-m-d');
    $len = fn($k, $max) => mb_substr(trim($_POST[$k] ?? ''), 0, $max);
    $date = vdate($_POST['date'] ?? '');
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) $err = 'Session expired. Please try again.';
    elseif (!$date || $date > $today) $err = 'Choose a valid date (not in the future).';
    elseif ($a === 'record') {
        $dx = $len('diagnosis', 150); $cond = $len('condition_name', 100); $apt = (int)($_POST['appointment_id'] ?? 0);
        if (strlen($dx) < 2 || strlen($cond) < 2) $err = 'Diagnosis and condition are required.';
        elseif ($apt && !in_array($apt, array_column($appts, 'id'))) $err = 'Invalid appointment selected.';
        else { q($db, "INSERT INTO medical_records(user_id,doctor_id,appointment_id,diagnosis,condition_name,record_date,consultation_summary,follow_up) VALUES(?,?,?,?,?,?,?,?)", 'iiisssss', [$pid, $did, $apt ?: null, $dx, $cond, $date, $len('summary', 2000) ?: null, $len('follow_up', 1000) ?: null]); }
    } elseif ($a === 'rx') {
        $med = $len('medicine', 100); $dose = $len('dosage', 100);
        if (strlen($med) < 2 || strlen($dose) < 1) $err = 'Medicine name and dosage are required.';
        else q($db, "INSERT INTO prescriptions(user_id,doctor_id,medicine,dosage,instructions,prescribed_date) VALUES(?,?,?,?,?,?)", 'iissss', [$pid, $did, $med, $dose, $len('instructions', 500) ?: null, $date]);
    } elseif ($a === 'lab') {
        $name = $len('report_name', 120); $f = $_FILES['report'] ?? null;
        if (strlen($name) < 2) $err = 'Report name is required.';
        elseif (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) $err = 'Please choose a PDF file.';
        elseif (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE]) || $f['size'] > 5 * 1024 * 1024) $err = 'File is too large (max 5 MB; also check upload_max_filesize in php.ini).';
        elseif ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $err = 'Upload failed. Please try again.';
        else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : 'application/pdf';
            $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 5);
            if ($ext !== 'pdf' || $mime !== 'application/pdf' || $head !== '%PDF-') $err = 'Only valid PDF files are allowed.';
            else {
                $dir = __DIR__ . '/uploads/lab_reports'; if (!is_dir($dir)) mkdir($dir, 0775, true);
                $stored = bin2hex(random_bytes(16)) . '.pdf'; // random name: the uploaded name is never used on disk
                if (!move_uploaded_file($f['tmp_name'], "$dir/$stored")) $err = 'Could not save the file. Check folder permissions on uploads/lab_reports.';
                else q($db, "INSERT INTO lab_reports(user_id,doctor_id,report_name,report_date,description,file_name,original_name) VALUES(?,?,?,?,?,?,?)", 'iisssss', [$pid, $did, $name, $date, $len('description', 500) ?: null, $stored, mb_substr(basename($f['name']), 0, 150)]);
            }
        }
    } else $err = 'Unknown action.';
    if ($err) flash($err, 'danger'); else flash('Saved successfully. The patient can now see it in their Medical Records.');
    header('Location: doctor_records.php?patient=' . $pid); exit;
}
$recent = rows(q($db, "SELECT diagnosis, condition_name, record_date FROM medical_records WHERE user_id=? AND doctor_id=? ORDER BY record_date DESC, id DESC LIMIT 5", 'ii', [$pid, $did]));
$rxs = rows(q($db, "SELECT medicine, dosage, prescribed_date FROM prescriptions WHERE user_id=? AND doctor_id=? ORDER BY prescribed_date DESC, id DESC LIMIT 5", 'ii', [$pid, $did]));
$labs = rows(q($db, "SELECT id, report_name, report_date, file_name FROM lab_reports WHERE user_id=? AND doctor_id=? ORDER BY report_date DESC, id DESC LIMIT 5", 'ii', [$pid, $did]));
$tk = e($_SESSION['csrf']); $td = date('Y-m-d');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><div><h2 class="mb-0"><i class="fa fa-notes-medical text-primary"></i> Records for <?= e($pt['name']) ?></h2><small class="text-muted"><?= (int)$pt['age'] ?> yrs, <?= e($pt['gender']) ?></small></div><a href="doctor.php" class="btn btn-outline-primary btn-sm">Back to Panel</a></div>
<div class="row g-4">
<div class="col-lg-7">
  <div class="card p-3 mb-4"><h5><i class="fa fa-file-medical text-primary"></i> Add Diagnosis &amp; Consultation Notes</h5>
  <form method="post" class="row g-2"><input type="hidden" name="a" value="record"><input type="hidden" name="patient" value="<?= $pid ?>"><input type="hidden" name="csrf" value="<?= $tk ?>">
    <div class="col-md-6"><input name="diagnosis" class="form-control" placeholder="Diagnosis" maxlength="150" required></div>
    <div class="col-md-6"><input name="condition_name" class="form-control" placeholder="Condition (e.g. Cardiovascular)" maxlength="100" required></div>
    <div class="col-md-6"><input type="date" name="date" class="form-control" value="<?= $td ?>" max="<?= $td ?>" required></div>
    <div class="col-md-6"><select name="appointment_id" class="form-select"><option value="0">Link to appointment (optional)</option><?php foreach ($appts as $x) echo "<option value='{$x['id']}'>" . e($x['appt_date'] . ' ' . $x['appt_time']) . "</option>"; ?></select></div>
    <div class="col-12"><textarea name="summary" class="form-control" rows="2" maxlength="2000" placeholder="Consultation summary"></textarea></div>
    <div class="col-12"><textarea name="follow_up" class="form-control" rows="2" maxlength="1000" placeholder="Follow-up instructions"></textarea></div>
    <div class="col-12"><button class="btn btn-primary">Save Record</button></div></form></div>

  <div class="card p-3 mb-4"><h5><i class="fa fa-pills text-success"></i> Add Prescription</h5>
  <form method="post" class="row g-2"><input type="hidden" name="a" value="rx"><input type="hidden" name="patient" value="<?= $pid ?>"><input type="hidden" name="csrf" value="<?= $tk ?>">
    <div class="col-md-4"><input name="medicine" class="form-control" placeholder="Medicine" maxlength="100" required></div>
    <div class="col-md-4"><input name="dosage" class="form-control" placeholder="Dosage (e.g. 500 mg twice daily)" maxlength="100" required></div>
    <div class="col-md-4"><input type="date" name="date" class="form-control" value="<?= $td ?>" max="<?= $td ?>" required></div>
    <div class="col-12"><input name="instructions" class="form-control" placeholder="Instructions (e.g. after food)" maxlength="500"></div>
    <div class="col-12"><button class="btn btn-success">Save Prescription</button></div></form></div>

  <div class="card p-3"><h5><i class="fa fa-flask-vial text-info"></i> Upload Lab Report (PDF)</h5>
  <form method="post" enctype="multipart/form-data" class="row g-2"><input type="hidden" name="a" value="lab"><input type="hidden" name="patient" value="<?= $pid ?>"><input type="hidden" name="csrf" value="<?= $tk ?>">
    <div class="col-md-8"><input name="report_name" class="form-control" placeholder="Report name (e.g. Blood Sugar Test)" maxlength="120" required></div>
    <div class="col-md-4"><input type="date" name="date" class="form-control" value="<?= $td ?>" max="<?= $td ?>" required></div>
    <div class="col-12"><input name="description" class="form-control" placeholder="Short description" maxlength="500"></div>
    <div class="col-12"><input type="file" name="report" class="form-control" accept="application/pdf,.pdf" required><small class="text-muted">PDF only, max 5 MB.</small></div>
    <div class="col-12"><button class="btn btn-info text-white">Upload Report</button></div></form></div>
</div>
<div class="col-lg-5"><div class="card p-3"><h5>Added by you</h5>
  <h6 class="text-muted small text-uppercase mt-2">Diagnoses</h6><?php foreach ($recent as $r) echo "<div class='small mb-1'><strong>" . e($r['diagnosis']) . "</strong> <span class='text-muted'>" . e($r['record_date']) . "</span></div>"; if (!$recent) echo "<p class='small text-muted'>None yet.</p>"; ?>
  <h6 class="text-muted small text-uppercase mt-3">Prescriptions</h6><?php foreach ($rxs as $r) echo "<div class='small mb-1'><strong>" . e($r['medicine']) . "</strong>, " . e($r['dosage']) . " <span class='text-muted'>" . e($r['prescribed_date']) . "</span></div>"; if (!$rxs) echo "<p class='small text-muted'>None yet.</p>"; ?>
  <h6 class="text-muted small text-uppercase mt-3">Lab reports</h6><?php foreach ($labs as $r) echo "<div class='small mb-1'><strong>" . e($r['report_name']) . "</strong> <span class='text-muted'>" . e($r['report_date']) . "</span> " . ($r['file_name'] ? "<a href='download_report.php?id=" . (int)$r['id'] . "'><i class='fa fa-download'></i></a>" : '') . "</div>"; if (!$labs) echo "<p class='small text-muted'>None yet.</p>"; ?>
</div></div></div>
<?php require 'includes/footer.php'; ?>
