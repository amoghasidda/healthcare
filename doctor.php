<?php $title = 'Doctor Panel'; require 'includes/header.php'; require_once 'includes/mailer.php'; require_once 'includes/vitals.php'; need_doctor();
$did = (int)$_SESSION['did'];
$hasLeaves = table_exists($db, 'doctor_leaves');
function okdate($d) { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return ($x && $x->format('Y-m-d') === $d) ? $d : ''; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['a'] ?? '';
    if ($a === 'status' && in_array($_POST['status'], ['Pending', 'Confirmed', 'Cancelled'])) {
        [$msg, $typ] = set_status($db, (int)$_POST['id'], $_POST['status'], $did);
        flash($msg, $typ);
    } elseif ($a === 'profile') {
        $fee = (float)$_POST['fee']; $exp = (int)$_POST['experience']; $pw = $_POST['password'];
        if ($fee < 0 || $exp < 0 || ($pw !== '' && strlen($pw) < 6)) flash('Check your inputs (password needs 6+ characters).', 'danger');
        else {
            q($db, "UPDATE doctors SET location=?,experience=?,fee=?,photo=?,availability=?,bio=? WHERE id=?", 'sidsssi', [trim($_POST['location']), $exp, $fee, trim($_POST['photo']), trim($_POST['availability']), trim($_POST['bio']), $did]);
            if ($pw !== '') q($db, "UPDATE doctors SET password=? WHERE id=?", 'si', [password_hash($pw, PASSWORD_DEFAULT), $did]);
            flash('Profile updated.');
        }
    } elseif ($a === 'leave_add' && $hasLeaves) {
        $ld = okdate($_POST['leave_date'] ?? '');
        if (!$ld || $ld < date('Y-m-d')) flash('Choose a valid date from today onwards.', 'danger');
        elseif (rows(q($db, "SELECT id FROM doctor_leaves WHERE doctor_id=? AND leave_date=?", 'is', [$did, $ld]))) flash('That day is already marked as time off.', 'warning');
        else {
            q($db, "INSERT INTO doctor_leaves(doctor_id,leave_date,reason) VALUES(?,?,?)", 'iss', [$did, $ld, mb_substr(trim($_POST['reason'] ?? ''), 0, 100) ?: null]);
            $n = rows(q($db, "SELECT COUNT(*) c FROM appointments WHERE doctor_id=? AND appt_date=? AND status<>'Cancelled'", 'is', [$did, $ld]))[0]['c'];
            flash($n ? "Time off added, but $n appointment(s) are already booked on that day. Please reschedule or cancel them." : 'Time off added. Patients can no longer book that day.', $n ? 'warning' : 'success');
        }
    } elseif ($a === 'leave_del' && $hasLeaves) {
        q($db, "DELETE FROM doctor_leaves WHERE id=? AND doctor_id=?", 'ii', [(int)$_POST['id'], $did]); flash('Time off removed.', 'info');
    }
    header('Location: doctor.php?f=' . urlencode($_POST['f'] ?? 'all')); exit;
}
$f = $_GET['f'] ?? 'all'; $qs = trim(mb_substr($_GET['q'] ?? '', 0, 60)); $fd = okdate($_GET['d'] ?? '');
$w = ['all' => '', 'today' => " AND a.appt_date=CURDATE()", 'upcoming' => " AND a.appt_date>=CURDATE() AND a.status<>'Cancelled'", 'pending' => " AND a.status='Pending'"][$f] ?? '';
$sql = "SELECT a.*, u.name pname, u.phone, u.age, u.gender, u.email FROM appointments a JOIN users u ON u.id=a.user_id WHERE a.doctor_id=? $w"; $ty = 'i'; $pa = [$did];
if ($qs !== '') { $sql .= " AND (u.name LIKE ? OR a.reason LIKE ?)"; $ty .= 'ss'; $pa[] = "%$qs%"; $pa[] = "%$qs%"; }
if ($fd) { $sql .= " AND a.appt_date=?"; $ty .= 's'; $pa[] = $fd; }
$appts = rows(q($db, $sql . " ORDER BY a.appt_date, a.appt_time", $ty, $pa));
$me = rows(q($db, "SELECT * FROM doctors WHERE id=?", 'i', [$did]))[0];
$st = rows(q($db, "SELECT SUM(appt_date=CURDATE() AND status<>'Cancelled') today, SUM(status='Pending') pending, SUM(YEARWEEK(appt_date,1)=YEARWEEK(CURDATE(),1) AND status<>'Cancelled') wk, SUM(appt_date>=CURDATE() AND status<>'Cancelled') upc, COUNT(DISTINCT CASE WHEN status<>'Cancelled' THEN user_id END) pts, SUM(status='Confirmed' AND YEAR(appt_date)=YEAR(CURDATE()) AND MONTH(appt_date)=MONTH(CURDATE())) cm FROM appointments WHERE doctor_id=?", 'i', [$did]))[0];
$stats = [['Today', (int)$st['today'], 'fa-calendar-day'], ['Pending', (int)$st['pending'], 'fa-hourglass-half'], ['This Week', (int)$st['wk'], 'fa-calendar-week'], ['Upcoming', (int)$st['upc'], 'fa-calendar-plus'], ['My Patients', (int)$st['pts'], 'fa-users'], ['Earnings (month)', '&#8377;' . number_format((int)$st['cm'] * $me['fee']), 'fa-wallet']];
$today = rows(q($db, "SELECT a.appt_time, a.reason, a.status, u.name pname FROM appointments a JOIN users u ON u.id=a.user_id WHERE a.doctor_id=? AND a.appt_date=CURDATE() AND a.status<>'Cancelled' ORDER BY a.appt_time", 'i', [$did]));
$cd = array_column(rows(q($db, "SELECT appt_date d, COUNT(*) c FROM appointments WHERE doctor_id=? AND status<>'Cancelled' AND appt_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) GROUP BY appt_date", 'i', [$did])), 'c', 'd');
$labels = $vals = [];
for ($i = -6; $i <= 7; $i++) { $dt = date('Y-m-d', strtotime("$i day")); $labels[] = date('d M', strtotime($dt)); $vals[] = (int)($cd[$dt] ?? 0); }
$leaves = $hasLeaves ? rows(q($db, "SELECT * FROM doctor_leaves WHERE doctor_id=? AND leave_date>=CURDATE() ORDER BY leave_date", 'i', [$did])) : [];
$qsx = ($qs !== '' ? '&q=' . urlencode($qs) : '') . ($fd ? '&d=' . $fd : '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div class="d-flex align-items-center gap-3"><img src="<?= e($me['photo']) ?>" class="rounded-circle" width="56" height="56" alt=""><div><h2 class="mb-0">Welcome, <?= e($me['name']) ?></h2><small class="text-muted"><?= e($me['specialization']) ?> &middot; <?= e($me['location']) ?></small></div></div>
  <div class="d-flex gap-2"><a href="doctor_patients.php" class="btn btn-outline-primary btn-sm"><i class="fa fa-users"></i> My Patients</a><a href="doctor_export.php?f=<?= e($f) ?>" class="btn btn-outline-success btn-sm"><i class="fa fa-file-csv"></i> Export CSV</a></div>
</div>
<div class="row g-3 mb-4"><?php foreach ($stats as $s): ?>
  <div class="col-6 col-md-4 col-xl-2"><div class="card stat p-3 text-center h-100"><i class="fa <?= $s[2] ?> mb-1"></i><h4 class="mb-0"><?= $s[1] ?></h4><small><?= $s[0] ?></small></div></div><?php endforeach; ?></div>

<div class="row g-4 mb-4">
  <div class="col-lg-5"><div class="card p-3 h-100"><h5><i class="fa fa-clock text-primary"></i> Today's Schedule <small class="text-muted fs-6"><?= date('d M') ?></small></h5>
  <?php foreach ($today as $t): ?><div class="d-flex align-items-center gap-3 py-2 border-bottom"><span class="badge bg-primary" style="min-width:58px"><?= e($t['appt_time']) ?></span><div class="flex-grow-1"><strong><?= e($t['pname']) ?></strong><br><small class="text-muted"><?= e($t['reason']) ?></small></div><?= badge($t['status']) ?></div><?php endforeach;
  if (!$today) echo "<p class='text-muted mt-3 mb-0'><i class='fa fa-mug-hot'></i> No appointments today. Enjoy the quiet day!</p>"; ?></div></div>
  <div class="col-lg-7"><div class="card p-3 h-100"><h5><i class="fa fa-chart-column text-success"></i> Appointments: last 7 &amp; next 7 days</h5><canvas id="cAppt" height="110"></canvas></div></div>
</div>

<div class="row g-4">
<div class="col-lg-8"><div class="card p-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2"><h5 class="mb-0">Patient Appointments</h5>
  <div class="btn-group btn-group-sm"><?php foreach (['all' => 'All', 'today' => 'Today', 'upcoming' => 'Upcoming', 'pending' => 'Pending'] as $k => $v) echo "<a class='btn btn-outline-primary " . ($f === $k ? 'active' : '') . "' href='doctor.php?f=$k$qsx'>$v</a>"; ?></div></div>
  <form method="get" class="row g-2 mb-2"><input type="hidden" name="f" value="<?= e($f) ?>">
    <div class="col-md-6"><div class="input-group input-group-sm"><span class="input-group-text"><i class="fa fa-search"></i></span><input name="q" class="form-control" placeholder="Search patient or reason" value="<?= e($qs) ?>"></div></div>
    <div class="col-6 col-md-3"><input type="date" name="d" class="form-control form-control-sm" value="<?= e($fd) ?>"></div>
    <div class="col-6 col-md-3 d-flex gap-1"><button class="btn btn-sm btn-primary flex-fill">Search</button><?php if ($qs !== '' || $fd) echo "<a class='btn btn-sm btn-outline-secondary' href='doctor.php?f=" . e($f) . "'>Clear</a>"; ?></div></form>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Patient</th><th>Date / Time</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($appts as $a): ?><tr>
    <td><strong><?= e($a['pname']) ?></strong><br><small class="text-muted"><?= (int)$a['age'] ?> yrs, <?= e($a['gender']) ?><br><i class="fa fa-phone"></i> <?= e($a['phone']) ?><br><?= e($a['email']) ?></small>
      <?php $v = latest_vitals($db, $a['user_id']); if ($v['weight'] || $v['sys'] || $v['sugar']): $bm = bmi_val($v['weight'], $v['height']); $bpi = bp_info($v['sys'], $v['dia']); ?>
      <div class="mt-2 small"><span class="badge bg-info text-dark"><i class="fa fa-heart-pulse"></i> Latest vitals (<?= e($v['date']) ?>)</span><br>
        <?php if ($bm) echo 'BMI ' . $bm . ' (' . e(bmi_info($bm)[0]) . ') &middot; '; if ($v['sys']) echo 'BP ' . $v['sys'] . '/' . $v['dia'] . ' (' . e($bpi[0]) . ') &middot; '; if ($v['sugar']) echo 'Sugar ' . round($v['sugar']); ?></div><?php endif; ?>
      <a class="btn btn-sm btn-outline-success mt-2" href="doctor_records.php?patient=<?= (int)$a['user_id'] ?>"><i class="fa fa-notes-medical"></i> Medical records</a>
      <a class="btn btn-sm btn-outline-primary mt-2" href="message_patient.php?appt=<?= (int)$a['id'] ?>"><i class="fa fa-paper-plane"></i> Email / WhatsApp</a></td>
    <td><?= e($a['appt_date']) ?><br><?= e($a['appt_time']) ?></td><td><?= e($a['reason']) ?></td><td><?= badge($a['status']) ?></td>
    <td><?php if ($a['status'] === 'Pending'): ?><form method="post" class="mb-1"><input type="hidden" name="a" value="status"><input type="hidden" name="f" value="<?= e($f) ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="status" value="Confirmed"><button class="btn btn-sm btn-success w-100"><i class="fa fa-check"></i> Accept &amp; email patient</button></form><?php endif; ?>
    <form method="post" class="d-inline-flex gap-1"><input type="hidden" name="a" value="status"><input type="hidden" name="f" value="<?= e($f) ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>">
      <select name="status" class="form-select form-select-sm"><?php foreach (['Pending', 'Confirmed', 'Cancelled'] as $s) echo "<option" . ($a['status'] === $s ? ' selected' : '') . ">$s</option>"; ?></select><button class="btn btn-sm btn-primary">Save</button></form></td></tr>
  <?php endforeach; if (!$appts) echo "<tr><td colspan='5' class='text-muted'>No appointments to show.</td></tr>"; ?>
  </tbody></table></div></div></div>
<div class="col-lg-4">
<div class="card p-3 mb-4"><h5><i class="fa fa-umbrella-beach text-warning"></i> Time Off</h5>
<?php if (!$hasLeaves): echo missing_tables_notice('upgrade_doctor_features.sql'); else: ?>
  <form method="post" class="vstack gap-2 mb-2"><input type="hidden" name="a" value="leave_add"><input type="hidden" name="f" value="<?= e($f) ?>">
    <input type="date" name="leave_date" class="form-control" min="<?= date('Y-m-d') ?>" required><input name="reason" class="form-control" maxlength="100" placeholder="Reason (optional)"><button class="btn btn-warning">Mark day off</button></form>
  <p class="small text-muted">Patients cannot book you on these days.</p>
  <?php foreach ($leaves as $l): ?><form method="post" class="d-flex justify-content-between align-items-center small py-1 border-top"><input type="hidden" name="a" value="leave_del"><input type="hidden" name="f" value="<?= e($f) ?>"><input type="hidden" name="id" value="<?= $l['id'] ?>"><span><i class="fa fa-calendar-xmark text-warning"></i> <?= e(date('d M Y', strtotime($l['leave_date']))) ?> <span class="text-muted"><?= e($l['reason']) ?></span></span><button class="btn btn-sm btn-outline-danger" title="Remove"><i class="fa fa-xmark"></i></button></form><?php endforeach; ?>
<?php endif; ?></div>
<div class="card p-3"><h5>My Profile</h5>
<form method="post" class="vstack gap-2"><input type="hidden" name="a" value="profile"><input type="hidden" name="f" value="<?= e($f) ?>">
  <input class="form-control" value="<?= e($me['email']) ?>" disabled>
  <input name="location" class="form-control" value="<?= e($me['location']) ?>" required>
  <input type="number" name="experience" class="form-control" min="0" value="<?= (int)$me['experience'] ?>" placeholder="Experience (years)">
  <input type="number" name="fee" class="form-control" min="0" value="<?= e($me['fee']) ?>" placeholder="Consultation fee">
  <input name="availability" class="form-control" value="<?= e($me['availability']) ?>" placeholder="Availability">
  <input name="photo" class="form-control" value="<?= e($me['photo']) ?>" placeholder="Photo URL">
  <textarea name="bio" class="form-control" rows="2" placeholder="Bio"><?= e($me['bio']) ?></textarea>
  <input type="password" name="password" class="form-control" placeholder="New password (optional)" minlength="6">
  <button class="btn btn-primary">Update Profile</button>
</form></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('cAppt'), { type: 'bar', data: { labels: <?= json_encode($labels) ?>, datasets: [{ label: 'Appointments', data: <?= json_encode($vals) ?>, backgroundColor: <?= json_encode(array_map(fn($i) => $i >= 6 ? 'rgba(25,135,84,.75)' : 'rgba(13,110,253,.7)', range(0, 13))) ?>, borderRadius: 6 }] }, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
</script>
<?php require 'includes/footer.php'; ?>
