<?php $title = 'Medical Records'; require 'includes/header.php'; require_once 'includes/records_helpers.php'; need_login();
if (!records_tables_ready($db)) { echo missing_tables_notice('medical_records_schema.sql'); require 'includes/footer.php'; exit; }
$uid = (int)$_SESSION['uid']; // the patient is ALWAYS taken from the login session, never from the URL
$tabs = ['history' => ['Medical History', 'fa-file-medical'], 'rx' => ['Prescriptions', 'fa-pills'], 'labs' => ['Lab Reports', 'fa-flask-vial'], 'appts' => ['Appointments', 'fa-calendar-check'], 'notes' => ['Doctor Notes', 'fa-user-doctor']];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'history';
$search = trim(mb_substr($_GET['q'] ?? '', 0, 60)); $from = vdate($_GET['from'] ?? ''); $to = vdate($_GET['to'] ?? '');
if ($from && $to && $from > $to) [$from, $to] = [$to, $from];
$filtered = $search !== '' || $from || $to;

function fetch_filtered($db, $uid, $base, $dateCol, $cols, $order, $search, $from, $to, $extra = '') {
    [$f, $t, $p] = build_filter($dateCol, $cols, $search, $from, $to);
    return rows(q($db, "$base $extra $f ORDER BY $order", 'i' . $t, array_merge([$uid], $p)));
}
$hist = fetch_filtered($db, $uid, "SELECT m.*, d.name dname, d.specialization FROM medical_records m LEFT JOIN doctors d ON d.id=m.doctor_id WHERE m.user_id=?", 'm.record_date', ['m.diagnosis', 'm.condition_name', 'd.name'], 'm.record_date DESC, m.id DESC', $search, $from, $to);
$notes = fetch_filtered($db, $uid, "SELECT m.*, d.name dname, d.specialization FROM medical_records m LEFT JOIN doctors d ON d.id=m.doctor_id WHERE m.user_id=?", 'm.record_date', ['m.consultation_summary', 'm.follow_up', 'm.diagnosis', 'd.name'], 'm.record_date DESC, m.id DESC', $search, $from, $to, " AND (COALESCE(m.consultation_summary,'')<>'' OR COALESCE(m.follow_up,'')<>'')");
$rx = fetch_filtered($db, $uid, "SELECT p.*, d.name dname FROM prescriptions p LEFT JOIN doctors d ON d.id=p.doctor_id WHERE p.user_id=?", 'p.prescribed_date', ['p.medicine', 'p.dosage', 'p.instructions', 'd.name'], 'p.prescribed_date DESC, p.id DESC', $search, $from, $to);
$labs = fetch_filtered($db, $uid, "SELECT l.*, d.name dname FROM lab_reports l LEFT JOIN doctors d ON d.id=l.doctor_id WHERE l.user_id=?", 'l.report_date', ['l.report_name', 'l.description', 'd.name'], 'l.report_date DESC, l.id DESC', $search, $from, $to);
$appts = fetch_filtered($db, $uid, "SELECT a.*, d.name dname, d.specialization FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.user_id=?", 'a.appt_date', ['d.name', 'd.specialization', 'a.reason', 'a.status'], 'a.appt_date DESC, a.appt_time DESC', $search, $from, $to);
$today = date('Y-m-d');
$upcoming = array_reverse(array_values(array_filter($appts, fn($a) => $a['appt_date'] >= $today && $a['status'] !== 'Cancelled')));
$previous = array_values(array_filter($appts, fn($a) => !($a['appt_date'] >= $today && $a['status'] !== 'Cancelled')));
$tot = rows(q($db, "SELECT (SELECT COUNT(*) FROM medical_records WHERE user_id=?) a, (SELECT COUNT(*) FROM prescriptions WHERE user_id=?) b, (SELECT COUNT(*) FROM lab_reports WHERE user_id=?) c, (SELECT COUNT(*) FROM appointments WHERE user_id=? AND appt_date>=CURDATE() AND status<>'Cancelled') d", 'iiii', [$uid, $uid, $uid, $uid]))[0];
$counts = ['history' => count($hist), 'rx' => count($rx), 'labs' => count($labs), 'appts' => count($appts), 'notes' => count($notes)];
$noRecords = !$tot['a'] && !$tot['b'] && !$tot['c'];
function empty_state($icon, $msg, $filtered) {
    return "<div class='text-center text-muted py-5'><i class='fa $icon fa-3x mb-3 opacity-50'></i><p class='mb-0'>" . ($filtered ? 'No results match your search or dates. Try clearing the filters.' : e($msg)) . "</p></div>";
}
?>
<style>
.timeline{position:relative;padding-left:28px}.timeline::before{content:"";position:absolute;left:9px;top:6px;bottom:6px;width:3px;background:linear-gradient(#0d6efd,#198754);border-radius:3px}
.tl-item{position:relative;margin-bottom:1rem}.tl-dot{position:absolute;left:-26px;top:18px;width:15px;height:15px;border-radius:50%;background:#fff;border:3px solid #0d6efd}
.rec-stat i{font-size:1.6rem}
</style>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <h2 class="mb-0"><i class="fa fa-folder-open text-primary"></i> My Medical Records</h2>
  <div><a href="dashboard.php" class="btn btn-outline-primary btn-sm">Dashboard</a> <a href="tracker.php" class="btn btn-outline-success btn-sm">Health Tracker</a></div>
</div>

<div class="row g-3 mb-4">
<?php foreach ([['Diagnoses', $tot['a'], 'fa-file-medical', 'text-primary'], ['Prescriptions', $tot['b'], 'fa-pills', 'text-success'], ['Lab Reports', $tot['c'], 'fa-flask-vial', 'text-info'], ['Upcoming Visits', $tot['d'], 'fa-calendar-check', 'text-warning']] as $s): ?>
  <div class="col-6 col-md-3"><div class="card rec-stat p-3 d-flex flex-row align-items-center gap-3"><i class="fa <?= $s[2] ?> <?= $s[3] ?>"></i><div><h4 class="mb-0"><?= (int)$s[1] ?></h4><small class="text-muted"><?= $s[0] ?></small></div></div></div>
<?php endforeach; ?></div>

<?php if ($noRecords): ?>
<div class="alert alert-info"><i class="fa fa-circle-info"></i> <strong>No medical records yet.</strong> Records, prescriptions and lab reports appear here after your doctor adds them following a consultation. <a href="doctors.php" class="alert-link">Book an appointment</a></div>
<?php endif; ?>

<form method="get" class="card p-3 mb-4"><input type="hidden" name="tab" id="tabInput" value="<?= e($tab) ?>">
  <div class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label small mb-1">Search</label><div class="input-group"><span class="input-group-text"><i class="fa fa-search"></i></span><input name="q" class="form-control" maxlength="60" placeholder="Diagnosis, medicine, doctor..." value="<?= e($search) ?>"></div></div>
    <div class="col-6 col-md-3"><label class="form-label small mb-1">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-6 col-md-3"><label class="form-label small mb-1">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-md-2 d-grid d-md-flex gap-2"><button class="btn btn-primary flex-fill">Filter</button><?php if ($filtered): ?><a href="medical_records.php?tab=<?= e($tab) ?>" class="btn btn-outline-secondary">Clear</a><?php endif; ?></div>
  </div></form>

<ul class="nav nav-pills mb-3 flex-nowrap overflow-auto" role="tablist">
<?php foreach ($tabs as $k => $v): ?><li class="nav-item"><button type="button" class="nav-link text-nowrap <?= $tab === $k ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#t-<?= $k ?>" data-tab="<?= $k ?>"><i class="fa <?= $v[1] ?>"></i> <?= $v[0] ?> <span class="badge bg-light text-dark"><?= $counts[$k] ?></span></button></li><?php endforeach; ?></ul>

<div class="tab-content">
<!-- Medical history -->
<div class="tab-pane fade <?= $tab === 'history' ? 'show active' : '' ?>" id="t-history">
<?php if (!$hist): echo empty_state('fa-file-medical', 'No medical history recorded yet.', $filtered); else: ?><div class="timeline">
<?php foreach ($hist as $h): ?><div class="tl-item"><span class="tl-dot"></span><div class="card p-3">
  <div class="d-flex flex-wrap justify-content-between"><h6 class="mb-1"><?= e($h['diagnosis']) ?></h6><small class="text-muted"><i class="fa fa-calendar"></i> <?= e(date('d M Y', strtotime($h['record_date']))) ?></small></div>
  <div><span class="badge bg-primary"><?= e($h['condition_name']) ?></span></div>
  <small class="text-muted mt-2"><i class="fa fa-user-doctor"></i> <?= dname($h) ?><?= !empty($h['specialization']) ? ' &middot; ' . e($h['specialization']) : '' ?></small></div></div>
<?php endforeach; ?></div><?php endif; ?></div>

<!-- Prescriptions -->
<div class="tab-pane fade <?= $tab === 'rx' ? 'show active' : '' ?>" id="t-rx"><div class="card p-3">
<?php if (!$rx): echo empty_state('fa-pills', 'No prescriptions yet.', $filtered); else: ?><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>Medicine</th><th>Dosage</th><th>Instructions</th><th>Prescribed</th><th>Doctor</th></tr></thead><tbody>
<?php foreach ($rx as $r): ?><tr><td><strong><i class="fa fa-capsules text-success"></i> <?= e($r['medicine']) ?></strong></td><td><?= e($r['dosage']) ?></td><td><?= e($r['instructions']) ?></td><td class="text-nowrap"><?= e(date('d M Y', strtotime($r['prescribed_date']))) ?></td><td><?= dname($r) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div></div>

<!-- Lab reports -->
<div class="tab-pane fade <?= $tab === 'labs' ? 'show active' : '' ?>" id="t-labs">
<?php if (!$labs): echo empty_state('fa-flask-vial', 'No lab reports yet.', $filtered); else: ?><div class="row g-3">
<?php foreach ($labs as $l): ?><div class="col-md-6"><div class="card p-3 h-100">
  <div class="d-flex justify-content-between"><h6 class="mb-1"><i class="fa fa-file-pdf text-danger"></i> <?= e($l['report_name']) ?></h6><small class="text-muted text-nowrap"><?= e(date('d M Y', strtotime($l['report_date']))) ?></small></div>
  <p class="small text-muted mb-2"><?= e($l['description']) ?></p>
  <div class="d-flex justify-content-between align-items-center mt-auto"><small><i class="fa fa-user-doctor"></i> <?= dname($l) ?></small>
  <?php if (!empty($l['file_name'])): ?><a class="btn btn-sm btn-primary" href="download_report.php?id=<?= (int)$l['id'] ?>"><i class="fa fa-download"></i> Download Report</a><?php else: ?><span class="badge bg-secondary">PDF not available</span><?php endif; ?></div>
</div></div><?php endforeach; ?></div><?php endif; ?></div>

<!-- Appointments -->
<div class="tab-pane fade <?= $tab === 'appts' ? 'show active' : '' ?>" id="t-appts">
<?php if (!$appts): echo '<div class="card p-3">' . empty_state('fa-calendar-check', 'No appointments yet.', $filtered) . '</div>'; else:
foreach ([['Upcoming Appointments', $upcoming, 'fa-calendar-plus text-success'], ['Previous Appointments', $previous, 'fa-clock-rotate-left text-secondary']] as $g): ?>
<div class="card p-3 mb-3"><h6><i class="fa <?= $g[2] ?>"></i> <?= $g[0] ?> <span class="badge bg-light text-dark"><?= count($g[1]) ?></span></h6>
<?php if (!$g[1]): echo "<p class='text-muted small mb-0'>Nothing to show.</p>"; else: ?><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th></tr></thead><tbody>
<?php foreach ($g[1] as $a): ?><tr><td><?= e($a['dname']) ?><br><small class="text-muted"><?= e($a['specialization']) ?></small></td><td class="text-nowrap"><?= e(date('d M Y', strtotime($a['appt_date']))) ?></td><td><?= e($a['appt_time']) ?></td><td><?= e($a['reason']) ?></td><td><?= badge($a['status']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<?php endforeach; endif; ?></div>

<!-- Doctor notes -->
<div class="tab-pane fade <?= $tab === 'notes' ? 'show active' : '' ?>" id="t-notes">
<?php if (!$notes): echo empty_state('fa-user-doctor', 'No doctor notes yet.', $filtered); else: ?><div class="timeline">
<?php foreach ($notes as $n): ?><div class="tl-item"><span class="tl-dot"></span><div class="card p-3">
  <div class="d-flex flex-wrap justify-content-between"><h6 class="mb-1"><?= dname($n) ?> <small class="text-muted">&middot; <?= e($n['diagnosis']) ?></small></h6><small class="text-muted"><?= e(date('d M Y', strtotime($n['record_date']))) ?></small></div>
  <?php if (!empty($n['consultation_summary'])): ?><p class="mb-2"><strong class="small text-uppercase text-primary">Consultation summary</strong><br><?= nl2br(e($n['consultation_summary'])) ?></p><?php endif; ?>
  <?php if (!empty($n['follow_up'])): ?><div class="alert alert-success py-2 mb-0"><strong class="small text-uppercase"><i class="fa fa-arrow-rotate-right"></i> Follow-up</strong><br><?= nl2br(e($n['follow_up'])) ?></div><?php endif; ?>
</div></div><?php endforeach; ?></div><?php endif; ?></div>
</div>
<script>document.querySelectorAll('[data-bs-toggle="pill"]').forEach(b => b.addEventListener('shown.bs.tab', e => { document.getElementById('tabInput').value = e.target.dataset.tab; }));</script>
<?php require 'includes/footer.php'; ?>
