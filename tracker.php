<?php $title = 'Health Tracker'; require 'includes/header.php'; require_once 'includes/vitals.php'; need_login();
if (!table_exists($db, 'health_logs')) { echo missing_tables_notice('upgrade_health_tracker.sql'); require 'includes/footer.php'; exit; }
$uid = $_SESSION['uid'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['a'] ?? '';
    if ($a === 'del') { q($db, "DELETE FROM health_logs WHERE id=? AND user_id=?", 'ii', [(int)$_POST['id'], $uid]); flash('Reading deleted.', 'info'); }
    elseif ($a === 'add') {
        $n = fn($k) => (($_POST[$k] ?? '') !== '') ? (float)$_POST[$k] : null;
        $date = $_POST['log_date'] ?? ''; $w = $n('weight'); $h = $n('height'); $sy = $n('systolic'); $di = $n('diastolic'); $sg = $n('sugar'); $err = '';
        $ok = DateTime::createFromFormat('Y-m-d', $date);
        if (!$ok || $ok->format('Y-m-d') !== $date || $date > date('Y-m-d')) $err = 'Choose a valid date (not in the future).';
        elseif ($w === null && $sy === null && $sg === null) $err = 'Enter at least one reading.';
        elseif ($w !== null && ($w < 20 || $w > 300)) $err = 'Weight must be 20-300 kg.';
        elseif ($h !== null && ($h < 50 || $h > 250)) $err = 'Height must be 50-250 cm.';
        elseif (($sy === null) !== ($di === null)) $err = 'Enter both systolic and diastolic blood pressure.';
        elseif ($sy !== null && ($sy < 70 || $sy > 250 || $di < 40 || $di > 150 || $di >= $sy)) $err = 'Blood pressure values look wrong (e.g. 120 / 80).';
        elseif ($sg !== null && ($sg < 30 || $sg > 600)) $err = 'Sugar must be 30-600 mg/dL.';
        if ($err) flash($err, 'danger');
        else {
            if ($h === null && $w !== null) $h = latest_vitals($db, $uid)['height'];
            q($db, "INSERT INTO health_logs(user_id,log_date,weight,height,systolic,diastolic,sugar) VALUES(?,?,?,?,?,?,?)", 'isddiid', [$uid, $date, $w, $h, $sy === null ? null : (int)$sy, $di === null ? null : (int)$di, $sg]);
            flash('Reading saved.');
        }
    }
    header('Location: tracker.php'); exit;
}
$logs = rows(q($db, "SELECT * FROM health_logs WHERE user_id=? ORDER BY log_date ASC, id ASC", 'i', [$uid]));
$v = latest_vitals($db, $uid);
$bmi = bmi_val($v['weight'], $v['height']); $bi = bmi_info($bmi); $pi = bp_info($v['sys'], $v['dia']); $si = sugar_info($v['sugar']);
$score = health_score([$bi, $pi, $si]);
$sc = $score === null ? 'secondary' : ($score >= 80 ? 'success' : ($score >= 60 ? 'warning' : 'danger'));
$labels = $W = $B = $D = $S = [];
foreach ($logs as $l) { $labels[] = date('d M', strtotime($l['log_date'])); $W[] = $l['weight'] !== null ? (float)$l['weight'] : null; $B[] = $l['systolic'] !== null ? (int)$l['systolic'] : null; $D[] = $l['diastolic'] !== null ? (int)$l['diastolic'] : null; $S[] = $l['sugar'] !== null ? (float)$l['sugar'] : null; }
$msgs = [];
if ($bi && $bi[0] !== 'Normal') $msgs[] = "BMI is in the {$bi[0]} range: a balanced diet and regular activity help.";
if ($pi && $pi[0] !== 'Normal') $msgs[] = "Blood pressure reads {$pi[0]}: cut salt, manage stress and consider checking with a doctor.";
if ($si && $si[0] !== 'Normal') $msgs[] = "Sugar is {$si[0]}: limit sweets and refined carbs and consider a check-up.";
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><h2 class="mb-0"><i class="fa fa-chart-line text-primary"></i> My Health Tracker</h2><a href="dashboard.php" class="btn btn-outline-primary btn-sm">Back to Dashboard</a></div>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="card stat p-3 text-center h-100"><small>Health Score</small><h1 class="mb-0"><?= $score ?? '--' ?><small class="fs-6">/100</small></h1><small><?= $score === null ? 'Add a reading' : ($score >= 80 ? 'Looking great' : ($score >= 60 ? 'Room to improve' : 'Please consult a doctor')) ?></small></div></div>
  <?php foreach ([['BMI', $bmi, $bi, ''], ['Blood Pressure', $v['sys'] ? $v['sys'] . '/' . $v['dia'] : null, $pi, 'mmHg'], ['Fasting Sugar', $v['sugar'] !== null ? round($v['sugar']) : null, $si, 'mg/dL']] as $c): ?>
  <div class="col-6 col-md-3"><div class="card p-3 text-center h-100"><small class="text-muted"><?= $c[0] ?></small><h3 class="mb-1"><?= $c[1] ?? '--' ?> <small class="fs-6 text-muted"><?= $c[3] ?></small></h3><?= $c[2] ? "<span class='badge bg-{$c[2][1]}'>" . e($c[2][0]) . "</span>" : "<span class='badge bg-secondary'>No data</span>" ?></div></div>
  <?php endforeach; ?></div>
<?php foreach ($msgs as $m) echo "<div class='alert alert-warning py-2'><i class='fa fa-lightbulb'></i> " . e($m) . "</div>"; ?>
<?php if ($pi && $pi[1] === 'danger' && $v['sys'] > 180) echo "<div class='alert alert-danger'><strong>Very high blood pressure.</strong> Please seek medical help urgently (emergency: 108).</div>"; ?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card p-3"><h5>Add a Reading</h5>
  <form method="post" class="vstack gap-2"><input type="hidden" name="a" value="add">
    <input type="date" name="log_date" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
    <div class="row g-2"><div class="col-6"><input type="number" step="0.1" name="weight" class="form-control" placeholder="Weight (kg)"></div><div class="col-6"><input type="number" step="0.1" name="height" class="form-control" placeholder="Height (cm)" value="<?= e($v['height']) ?>"></div></div>
    <div class="row g-2"><div class="col-6"><input type="number" name="systolic" class="form-control" placeholder="BP upper (120)"></div><div class="col-6"><input type="number" name="diastolic" class="form-control" placeholder="BP lower (80)"></div></div>
    <input type="number" step="0.1" name="sugar" class="form-control" placeholder="Fasting sugar (mg/dL)">
    <button class="btn btn-primary">Save Reading</button></form>
  <p class="small text-muted mt-3 mb-0"><i class="fa fa-lock"></i> Doctors you have booked appointments with can see your latest readings. This is general guidance, not a diagnosis.</p></div></div>
  <div class="col-lg-8"><div class="card p-3"><h6>Weight (kg)</h6><canvas id="cW" height="90"></canvas></div>
  <div class="row g-4 mt-0"><div class="col-md-6"><div class="card p-3"><h6>Blood Pressure</h6><canvas id="cB" height="140"></canvas></div></div><div class="col-md-6"><div class="card p-3"><h6>Fasting Sugar (mg/dL)</h6><canvas id="cS" height="140"></canvas></div></div></div></div>
</div>
<div class="card p-3 mt-4"><h5>History</h5><div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Date</th><th>Weight</th><th>BMI</th><th>BP</th><th>Sugar</th><th></th></tr></thead><tbody>
<?php foreach (array_reverse($logs) as $l): $b2 = bmi_val($l['weight'], $l['height']); ?><tr><td><?= e($l['log_date']) ?></td><td><?= $l['weight'] !== null ? e($l['weight']) . ' kg' : '-' ?></td><td><?= $b2 ?? '-' ?></td><td><?= $l['systolic'] !== null ? (int)$l['systolic'] . '/' . (int)$l['diastolic'] : '-' ?></td><td><?= $l['sugar'] !== null ? round($l['sugar']) : '-' ?></td>
<td><form method="post" onsubmit="return confirm('Delete this reading?')"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?= $l['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button></form></td></tr>
<?php endforeach; if (!$logs) echo "<tr><td colspan='6' class='text-muted'>No readings yet. Add your first one!</td></tr>"; ?></tbody></table></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const L = <?= json_encode($labels) ?>;
function mk(id, sets) { new Chart(document.getElementById(id), { type: 'line', data: { labels: L, datasets: sets }, options: { spanGaps: true, plugins: { legend: { display: sets.length > 1 } } } }); }
mk('cW', [{ label: 'Weight', data: <?= json_encode($W) ?>, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,.15)', fill: true, tension: .3 }]);
mk('cB', [{ label: 'Upper', data: <?= json_encode($B) ?>, borderColor: '#dc3545', tension: .3 }, { label: 'Lower', data: <?= json_encode($D) ?>, borderColor: '#198754', tension: .3 }]);
mk('cS', [{ label: 'Sugar', data: <?= json_encode($S) ?>, borderColor: '#fd7e14', backgroundColor: 'rgba(253,126,20,.15)', fill: true, tension: .3 }]);
</script>
<?php require 'includes/footer.php'; ?>
