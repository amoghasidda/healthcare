<?php $title = 'Admin'; require 'includes/header.php'; require_once 'includes/mailer.php'; require_once 'includes/admin_helpers.php'; need_admin();
$aid = (int)$_SESSION['aid'];
$tabs = ['home' => ['Overview', 'fa-gauge'], 'doctors' => ['Doctors', 'fa-user-doctor'], 'patients' => ['Patients', 'fa-users'], 'appointments' => ['Appointments', 'fa-calendar-check'], 'articles' => ['Articles', 'fa-newspaper'], 'logs' => ['Activity Log', 'fa-clock-rotate-left'], 'admins' => ['Admins & Security', 'fa-shield-halved']];
$t = isset($tabs[$_GET['t'] ?? '']) ? $_GET['t'] : 'home';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    parse_str($_POST['ret'] ?? '', $rq); $dest = 'admin.php?' . http_build_query($rq);
    if (!csrf_ok()) { flash('Session expired. Please try again.', 'danger'); header("Location: $dest"); exit; }
    $a = $_POST['a'] ?? '';
    if ($a === 'doctor') {
        $id = (int)$_POST['id'];
        $f = [trim($_POST['name']), trim($_POST['specialization']), trim($_POST['location']), (int)$_POST['experience'], (float)$_POST['fee'], trim($_POST['photo']), trim($_POST['availability']), trim($_POST['bio'])];
        if ($f[0] === '' || $f[1] === '' || $f[2] === '') flash('Name, specialization and location are required.', 'danger');
        elseif (($em = trim($_POST['email'])) !== '' && (!filter_var($em, FILTER_VALIDATE_EMAIL) || rows(q($db, "SELECT id FROM doctors WHERE email=? AND id<>?", 'si', [$em, $id])))) flash('Doctor email is invalid or already used.', 'danger');
        else {
            if ($id) { q($db, "UPDATE doctors SET name=?,specialization=?,location=?,experience=?,fee=?,photo=?,availability=?,bio=? WHERE id=?", 'sssidsssi', [...$f, $id]); flash('Doctor updated.'); }
            else { $id = q($db, "INSERT INTO doctors(name,specialization,location,experience,fee,photo,availability,bio) VALUES(?,?,?,?,?,?,?,?)", 'sssidsss', $f)->insert_id; flash('Doctor added.'); }
            if ($em !== '') q($db, "UPDATE doctors SET email=? WHERE id=?", 'si', [$em, $id]);
            if (strlen($_POST['dpassword']) >= 6) q($db, "UPDATE doctors SET password=? WHERE id=?", 'si', [password_hash($_POST['dpassword'], PASSWORD_DEFAULT), $id]);
            admin_log($db, ($_POST['id'] ? 'Doctor updated' : 'Doctor added'), "#$id {$f[0]}"); $dest = 'admin.php?t=doctors';
        }
    } elseif ($a === 'appts') {
        $ok3 = ['Pending', 'Confirmed', 'Cancelled'];
        if (isset($_POST['save'])) {
            $id = (int)$_POST['save']; $s = $_POST['st'][$id] ?? '';
            if (in_array($s, $ok3)) { [$m, $ty] = set_status($db, $id, $s); flash($m, $ty); admin_log($db, 'Appointment status', "#$id set to $s"); }
        } elseif (isset($_POST['del_one'])) {
            $id = (int)$_POST['del_one']; q($db, "DELETE FROM appointments WHERE id=?", 'i', [$id]); flash('Appointment deleted.'); admin_log($db, 'Appointment deleted', "#$id");
        } elseif (isset($_POST['bulk'])) {
            $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))))), 0, 200); $op = $_POST['bulk_op'] ?? '';
            if (!$ids) flash('Select at least one appointment first.', 'warning');
            elseif (in_array($op, ['Confirmed', 'Cancelled'])) { foreach ($ids as $i) set_status($db, $i, $op); flash(count($ids) . " appointment(s) set to $op." . ($op === 'Confirmed' ? ' Patients are emailed when SMTP is set up.' : '')); admin_log($db, 'Bulk status', count($ids) . " appointments set to $op"); }
            elseif ($op === 'delete') { q($db, "DELETE FROM appointments WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")", str_repeat('i', count($ids)), $ids); flash(count($ids) . ' appointment(s) deleted.'); admin_log($db, 'Bulk delete', count($ids) . ' appointments'); }
            else flash('Choose a bulk action.', 'warning');
        }
    } elseif ($a === 'del' && in_array($_POST['tb'], ['doctors', 'users', 'health_articles'])) {
        $tb = $_POST['tb']; $col = ['doctors' => 'name', 'users' => 'name', 'health_articles' => 'title'][$tb]; $id = (int)$_POST['id'];
        $nm = rows(q($db, "SELECT $col n FROM $tb WHERE id=?", 'i', [$id]))[0]['n'] ?? '';
        q($db, "DELETE FROM $tb WHERE id=?", 'i', [$id]); flash('Record deleted.'); admin_log($db, "Deleted $tb", "#$id $nm");
    } elseif ($a === 'article' && trim($_POST['title']) !== '' && trim($_POST['content']) !== '') {
        q($db, "INSERT INTO health_articles(title,category,content) VALUES(?,?,?)", 'sss', [trim($_POST['title']), trim($_POST['category']) ?: 'General', trim($_POST['content'])]); flash('Article added.'); admin_log($db, 'Article added', trim($_POST['title']));
    } elseif ($a === 'pw_reset') {
        $id = (int)$_POST['id']; $pw = $_POST['new_password'] ?? '';
        if (strlen($pw) < 6) flash('New password must be at least 6 characters.', 'danger');
        else { q($db, "UPDATE users SET password=? WHERE id=?", 'si', [password_hash($pw, PASSWORD_DEFAULT), $id]); flash('Patient password reset.'); admin_log($db, 'Patient password reset', "patient #$id"); }
    } elseif ($a === 'admin_add') {
        $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $un)) flash('Username: 3-30 letters, numbers or underscore.', 'danger');
        elseif (strlen($pw) < 8) flash('Admin password must be at least 8 characters.', 'danger');
        elseif (rows(q($db, "SELECT id FROM admin WHERE username=?", 's', [$un]))) flash('That username already exists.', 'danger');
        else { q($db, "INSERT INTO admin(username,password) VALUES(?,?)", 'ss', [$un, password_hash($pw, PASSWORD_DEFAULT)]); flash("Admin '$un' created."); admin_log($db, 'Admin created', $un); }
    } elseif ($a === 'admin_pw') {
        $cur = rows(q($db, "SELECT password FROM admin WHERE id=?", 'i', [$aid]))[0]['password'] ?? ''; $np = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $cur)) flash('Current password is wrong.', 'danger');
        elseif (strlen($np) < 8 || $np !== ($_POST['confirm_password'] ?? '')) flash('New password must be 8+ characters and match the confirmation.', 'danger');
        else { q($db, "UPDATE admin SET password=? WHERE id=?", 'si', [password_hash($np, PASSWORD_DEFAULT), $aid]); flash('Your password was changed.'); admin_log($db, 'Own password changed'); }
    } elseif ($a === 'admin_del') {
        $id = (int)$_POST['id'];
        if ($id === $aid) flash('You cannot delete your own account.', 'danger');
        elseif (rows(q($db, "SELECT COUNT(*) c FROM admin"))[0]['c'] < 2) flash('At least one admin must remain.', 'danger');
        else { $nm = rows(q($db, "SELECT username FROM admin WHERE id=?", 'i', [$id]))[0]['username'] ?? ''; q($db, "DELETE FROM admin WHERE id=?", 'i', [$id]); flash('Admin removed.'); admin_log($db, 'Admin deleted', $nm); }
    }
    header("Location: $dest"); exit;
}
function hid() { return "<input type='hidden' name='csrf' value='" . e(csrf_token()) . "'><input type='hidden' name='ret' value='" . e($_SERVER['QUERY_STRING'] ?? '') . "'>"; }
function del($tb, $id) { return "<form method='post' class='d-inline' onsubmit=\"return confirm('Delete this record permanently?')\">" . hid() . "<input type='hidden' name='a' value='del'><input type='hidden' name='tb' value='$tb'><input type='hidden' name='id' value='$id'><button class='btn btn-sm btn-outline-danger' title='Delete'><i class='fa fa-trash'></i></button></form>"; }
function pager($total, $per, $page) {
    $pages = max(1, (int)ceil($total / $per)); if ($pages < 2) return '';
    $o = '<nav><ul class="pagination pagination-sm mb-0">';
    for ($i = 1; $i <= $pages; $i++) { if ($i != 1 && $i != $pages && abs($i - $page) > 2) { if (abs($i - $page) == 3) $o .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>'; continue; }
        $o .= '<li class="page-item ' . ($i == $page ? 'active' : '') . '"><a class="page-link" href="admin.php?' . e(http_build_query(array_merge($_GET, ['p' => $i]))) . '">' . $i . '</a></li>'; }
    return $o . '</ul></nav>';
}
function filter_bar($fields, $tab, $exportType = null) { // simple GET filter form
    $o = "<form method='get' class='row g-2 mb-3 align-items-end'><input type='hidden' name='t' value='$tab'>" . $fields . "<div class='col-auto'><button class='btn btn-primary btn-sm'>Filter</button> <a class='btn btn-outline-secondary btn-sm' href='admin.php?t=$tab'>Clear</a>";
    if ($exportType) $o .= " <a class='btn btn-outline-success btn-sm' href='admin_export.php?" . e(http_build_query(array_merge($_GET, ['type' => $exportType]))) . "'><i class='fa fa-file-csv'></i> Export CSV</a>";
    return $o . "</div></form>";
}
$per = 10; $page = max(1, (int)($_GET['p'] ?? 1)); $off = ($page - 1) * $per;
$one = fn($sql) => (float)(rows(q($db, $sql))[0]['c'] ?? 0);
$sq = trim(mb_substr($_GET['q'] ?? '', 0, 60));
?>
<h2 class="mb-3"><i class="fa fa-shield-halved text-primary"></i> Admin Dashboard</h2>
<ul class="nav nav-pills mb-4 flex-nowrap overflow-auto"><?php foreach ($tabs as $k => $v) echo "<li class='nav-item'><a class='nav-link text-nowrap " . ($t === $k ? 'active' : '') . "' href='admin.php?t=$k'><i class='fa {$v[1]}'></i> {$v[0]}</a></li>"; ?></ul>

<?php if ($t === 'home'):
  $stats = [['Doctors', (int)$one("SELECT COUNT(*) c FROM doctors"), 'fa-user-doctor'], ['Patients', (int)$one("SELECT COUNT(*) c FROM users"), 'fa-users'], ['Appointments', (int)$one("SELECT COUNT(*) c FROM appointments"), 'fa-calendar-check'], ['Pending', (int)$one("SELECT COUNT(*) c FROM appointments WHERE status='Pending'"), 'fa-hourglass-half'],
    ['Today', (int)$one("SELECT COUNT(*) c FROM appointments WHERE appt_date=CURDATE() AND status<>'Cancelled'"), 'fa-calendar-day'], ['New patients (30d)', (int)$one("SELECT COUNT(*) c FROM users WHERE created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"), 'fa-user-plus'], ['Confirmed', (int)$one("SELECT COUNT(*) c FROM appointments WHERE status='Confirmed'"), 'fa-circle-check'],
    ['Est. revenue', '&#8377;' . number_format($one("SELECT COALESCE(SUM(d.fee),0) c FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.status='Confirmed'")), 'fa-wallet']];
  $stale = (int)$one("SELECT COUNT(*) c FROM appointments WHERE status='Pending' AND appt_date<CURDATE()"); $pend = $stats[3][1];
  $sc = array_column(rows(q($db, "SELECT status, COUNT(*) c FROM appointments GROUP BY status")), 'c', 'status');
  $cd = array_column(rows(q($db, "SELECT appt_date d, COUNT(*) c FROM appointments WHERE status<>'Cancelled' AND appt_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) GROUP BY appt_date")), 'c', 'd');
  $lab = $val = []; for ($i = -6; $i <= 7; $i++) { $dt = date('Y-m-d', strtotime("$i day")); $lab[] = date('d M', strtotime($dt)); $val[] = (int)($cd[$dt] ?? 0); }
  $top = rows(q($db, "SELECT d.name, COUNT(a.id) c FROM doctors d LEFT JOIN appointments a ON a.doctor_id=d.id AND a.status<>'Cancelled' GROUP BY d.id, d.name ORDER BY c DESC LIMIT 5"));
  $recent = rows(q($db, "SELECT a.*, u.name uname, d.name dname FROM appointments a JOIN users u ON u.id=a.user_id JOIN doctors d ON d.id=a.doctor_id ORDER BY a.id DESC LIMIT 6"));
  $newp = rows(q($db, "SELECT name, email, created_at FROM users ORDER BY id DESC LIMIT 5")); ?>
<?php if ($pend): ?><div class="alert alert-warning py-2"><i class="fa fa-bell"></i> <strong><?= $pend ?></strong> appointment(s) are pending<?= $stale ? ", <strong>$stale</strong> of them already in the past" : '' ?>. <a href="admin.php?t=appointments&status=Pending" class="alert-link">Review now</a></div><?php endif; ?>
<div class="row g-3 mb-4"><?php foreach ($stats as $s): ?><div class="col-6 col-md-3"><div class="card stat p-3 text-center h-100"><i class="fa <?= $s[2] ?> mb-1"></i><h3 class="mb-0"><?= $s[1] ?></h3><small><?= $s[0] ?></small></div></div><?php endforeach; ?></div>
<div class="row g-4 mb-4">
  <div class="col-lg-4"><div class="card p-3 h-100"><h6>Appointments by status</h6><canvas id="cStatus" height="200"></canvas></div></div>
  <div class="col-lg-8"><div class="card p-3 h-100"><h6>Appointments: last 7 &amp; next 7 days</h6><canvas id="cDays" height="110"></canvas></div></div>
  <div class="col-lg-6"><div class="card p-3 h-100"><h6>Busiest doctors</h6><canvas id="cTop" height="130"></canvas></div></div>
  <div class="col-lg-6"><div class="card p-3 h-100"><h6>Recent appointments</h6><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
    <?php foreach ($recent as $r) echo "<tr><td>" . e($r['uname']) . "<br><small class='text-muted'>" . e($r['dname']) . "</small></td><td class='text-nowrap'>" . e($r['appt_date']) . "<br><small>" . e($r['appt_time']) . "</small></td><td>" . badge($r['status']) . "</td></tr>"; if (!$recent) echo "<tr><td class='text-muted'>No appointments yet.</td></tr>"; ?></tbody></table></div>
    <h6 class="mt-3">Newest patients</h6><?php foreach ($newp as $n) echo "<div class='small'><i class='fa fa-user text-primary'></i> " . e($n['name']) . " <span class='text-muted'>" . e($n['email']) . " &middot; " . e(substr($n['created_at'], 0, 10)) . "</span></div>"; if (!$newp) echo "<p class='small text-muted mb-0'>No patients yet.</p>"; ?></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('cStatus'), { type: 'doughnut', data: { labels: ['Pending', 'Confirmed', 'Cancelled'], datasets: [{ data: [<?= (int)($sc['Pending'] ?? 0) ?>, <?= (int)($sc['Confirmed'] ?? 0) ?>, <?= (int)($sc['Cancelled'] ?? 0) ?>], backgroundColor: ['#ffc107', '#198754', '#dc3545'] }] } });
new Chart(document.getElementById('cDays'), { type: 'line', data: { labels: <?= json_encode($lab) ?>, datasets: [{ label: 'Appointments', data: <?= json_encode($val) ?>, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,.15)', fill: true, tension: .3 }] }, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
new Chart(document.getElementById('cTop'), { type: 'bar', data: { labels: <?= json_encode(array_column($top, 'name')) ?>, datasets: [{ data: <?= json_encode(array_map('intval', array_column($top, 'c'))) ?>, backgroundColor: '#198754', borderRadius: 6 }] }, options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } } });
</script>

<?php elseif ($t === 'doctors'):
  $edit = isset($_GET['edit']) ? (rows(q($db, "SELECT * FROM doctors WHERE id=?", 'i', [(int)$_GET['edit']]))[0] ?? null) : null;
  $e2 = $edit ?: ['id' => 0, 'name' => '', 'specialization' => '', 'location' => '', 'experience' => 0, 'fee' => 0, 'photo' => '', 'availability' => '', 'bio' => '', 'email' => '']; ?>
<div class="card p-3 mb-4"><h5><?= $edit ? 'Edit' : 'Add' ?> Doctor</h5>
<form method="post" class="row g-2"><?= hid() ?><input type="hidden" name="a" value="doctor"><input type="hidden" name="id" value="<?= $e2['id'] ?>">
  <div class="col-md-3"><input name="name" class="form-control" placeholder="Name" value="<?= e($e2['name']) ?>" required></div>
  <div class="col-md-3"><input name="specialization" class="form-control" placeholder="Specialization" value="<?= e($e2['specialization']) ?>" required></div>
  <div class="col-md-3"><input name="location" class="form-control" placeholder="Location" value="<?= e($e2['location']) ?>" required></div>
  <div class="col-md-1"><input type="number" name="experience" class="form-control" placeholder="Yrs" min="0" value="<?= e($e2['experience']) ?>"></div>
  <div class="col-md-2"><input type="number" name="fee" class="form-control" placeholder="Fee" min="0" step="1" value="<?= e($e2['fee']) ?>"></div>
  <div class="col-md-4"><input name="photo" class="form-control" placeholder="Photo URL" value="<?= e($e2['photo']) ?>"></div>
  <div class="col-md-4"><input name="availability" class="form-control" placeholder="Availability e.g. Mon-Fri 09:00-17:00" value="<?= e($e2['availability']) ?>"></div>
  <div class="col-md-4"><input name="bio" class="form-control" placeholder="Short bio" value="<?= e($e2['bio']) ?>"></div>
  <div class="col-md-6"><input type="email" name="email" class="form-control" placeholder="Doctor login email" value="<?= e($e2['email']) ?>"></div>
  <div class="col-md-6"><input type="password" name="dpassword" class="form-control" placeholder="<?= $edit ? 'New password (leave blank to keep)' : 'Doctor login password (6+ chars)' ?>" minlength="6"></div>
  <div class="col-12"><button class="btn btn-primary"><?= $edit ? 'Update' : 'Add' ?></button> <?php if ($edit) echo "<a href='admin.php?t=doctors' class='btn btn-light'>Cancel</a>"; ?></div></form></div>
<?php
  $w = ''; $ty = ''; $pa = [];
  if ($sq !== '') { $w = " WHERE (d.name LIKE ? OR d.specialization LIKE ? OR d.location LIKE ?)"; $ty = 'sss'; $pa = ["%$sq%", "%$sq%", "%$sq%"]; }
  $ord = ['name' => 'd.name', 'fee' => 'd.fee DESC', 'exp' => 'd.experience DESC', 'appts' => 'appts DESC'][$_GET['sort'] ?? ''] ?? 'd.id DESC';
  $total = (int)rows(q($db, "SELECT COUNT(*) c FROM doctors d $w", $ty, $pa))[0]['c'];
  $list = rows(q($db, "SELECT d.*, (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id=d.id) appts FROM doctors d $w ORDER BY $ord LIMIT $per OFFSET $off", $ty, $pa));
  echo filter_bar("<div class='col-md-4'><input name='q' class='form-control form-control-sm' placeholder='Search name, specialty, location' value='" . e($sq) . "'></div><div class='col-md-3'><select name='sort' class='form-select form-select-sm'><option value=''>Newest first</option>" . implode('', array_map(fn($k, $v) => "<option value='$k'" . (($_GET['sort'] ?? '') === $k ? ' selected' : '') . ">Sort: $v</option>", ['name', 'fee', 'exp', 'appts'], ['Name', 'Highest fee', 'Most experienced', 'Most appointments'])) . "</select></div>", 'doctors', 'doctors'); ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Specialization</th><th>Location</th><th>Exp</th><th>Fee</th><th>Appts</th><th>Login email</th><th></th></tr></thead><tbody>
<?php foreach ($list as $d) echo "<tr><td>" . e($d['name']) . "</td><td>" . e($d['specialization']) . "</td><td>" . e($d['location']) . "</td><td>" . (int)$d['experience'] . "</td><td>" . number_format($d['fee']) . "</td><td><span class='badge bg-primary'>" . (int)$d['appts'] . "</span></td><td class='small'>" . e($d['email']) . "</td><td class='text-nowrap'><a class='btn btn-sm btn-outline-primary' href='admin.php?t=doctors&edit={$d['id']}'><i class='fa fa-pen'></i></a> " . del('doctors', $d['id']) . "</td></tr>"; if (!$list) echo "<tr><td colspan='8' class='text-muted'>No doctors found.</td></tr>"; ?>
</tbody></table></div><div class="d-flex justify-content-between align-items-center"><small class="text-muted"><?= $total ?> doctor(s)</small><?= pager($total, $per, $page) ?></div>

<?php elseif ($t === 'patients'):
  $w = ''; $ty = ''; $pa = [];
  if ($sq !== '') { $w = " WHERE (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)"; $ty = 'sss'; $pa = ["%$sq%", "%$sq%", "%$sq%"]; }
  $total = (int)rows(q($db, "SELECT COUNT(*) c FROM users u $w", $ty, $pa))[0]['c'];
  $list = rows(q($db, "SELECT u.*, (SELECT COUNT(*) FROM appointments a WHERE a.user_id=u.id) appts FROM users u $w ORDER BY u.id DESC LIMIT $per OFFSET $off", $ty, $pa));
  echo filter_bar("<div class='col-md-5'><input name='q' class='form-control form-control-sm' placeholder='Search name, email or phone' value='" . e($sq) . "'></div>", 'patients', 'patients'); ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Age</th><th>Gender</th><th>Appts</th><th>Joined</th><th></th></tr></thead><tbody>
<?php foreach ($list as $u): ?><tr><td><?= e($u['name']) ?></td><td class="small"><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= (int)$u['age'] ?></td><td><?= e($u['gender']) ?></td><td><span class="badge bg-primary"><?= (int)$u['appts'] ?></span></td><td class="small"><?= e(substr($u['created_at'], 0, 10)) ?></td>
<td class="text-nowrap"><details class="d-inline"><summary class="btn btn-sm btn-outline-secondary" title="Reset password"><i class="fa fa-key"></i></summary><form method="post" class="d-flex gap-1 mt-1" style="position:absolute;background:#fff;padding:8px;border:1px solid #dee2e6;border-radius:8px;z-index:5"><?= hid() ?><input type="hidden" name="a" value="pw_reset"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="password" name="new_password" class="form-control form-control-sm" placeholder="New password" minlength="6" required><button class="btn btn-sm btn-primary">Set</button></form></details> <?= del('users', $u['id']) ?></td></tr>
<?php endforeach; if (!$list) echo "<tr><td colspan='8' class='text-muted'>No patients found.</td></tr>"; ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center"><small class="text-muted"><?= $total ?> patient(s). Deleting a patient also deletes their appointments, readings and records.</small><?= pager($total, $per, $page) ?></div>

<?php elseif ($t === 'appointments'):
  [$f, $ty, $pa] = appt_filter($_GET);
  $total = (int)rows(q($db, "SELECT COUNT(*) c FROM appointments a JOIN users u ON u.id=a.user_id JOIN doctors d ON d.id=a.doctor_id WHERE 1=1 $f", $ty, $pa))[0]['c'];
  $list = rows(q($db, "SELECT a.*, u.name uname, d.name dname FROM appointments a JOIN users u ON u.id=a.user_id JOIN doctors d ON d.id=a.doctor_id WHERE 1=1 $f ORDER BY a.appt_date DESC, a.appt_time DESC LIMIT $per OFFSET $off", $ty, $pa));
  $docs = rows(q($db, "SELECT id, name FROM doctors ORDER BY name")); $gs = $_GET['status'] ?? ''; $gd = (int)($_GET['doctor'] ?? 0);
  echo filter_bar("<div class='col-md-3'><input name='q' class='form-control form-control-sm' placeholder='Patient, doctor or reason' value='" . e($sq) . "'></div><div class='col-6 col-md-2'><select name='status' class='form-select form-select-sm'><option value=''>All status</option>" . implode('', array_map(fn($s) => "<option" . ($gs === $s ? ' selected' : '') . ">$s</option>", ['Pending', 'Confirmed', 'Cancelled'])) . "</select></div><div class='col-6 col-md-2'><select name='doctor' class='form-select form-select-sm'><option value=''>All doctors</option>" . implode('', array_map(fn($d) => "<option value='{$d['id']}'" . ($gd === (int)$d['id'] ? ' selected' : '') . ">" . e($d['name']) . "</option>", $docs)) . "</select></div><div class='col-6 col-md-2'><input type='date' name='from' class='form-control form-control-sm' value='" . e(okd($_GET['from'] ?? '')) . "' title='From'></div><div class='col-6 col-md-2'><input type='date' name='to' class='form-control form-control-sm' value='" . e(okd($_GET['to'] ?? '')) . "' title='To'></div>", 'appointments', 'appointments'); ?>
<form method="post"><?= hid() ?><input type="hidden" name="a" value="appts">
<div class="d-flex flex-wrap gap-2 align-items-center mb-2"><select name="bulk_op" class="form-select form-select-sm" style="width:auto"><option value="">Bulk action...</option><option value="Confirmed">Confirm selected</option><option value="Cancelled">Cancel selected</option><option value="delete">Delete selected</option></select><button name="bulk" value="1" class="btn btn-sm btn-primary" onclick="return confirm('Apply this action to all selected appointments?')">Apply</button><small class="text-muted"><?= $total ?> appointment(s)</small></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.rowchk').forEach(c=>c.checked=this.checked)"></th><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th><th style="min-width:210px"></th></tr></thead><tbody>
<?php foreach ($list as $a): ?><tr><td><input type="checkbox" class="form-check-input rowchk" name="ids[]" value="<?= $a['id'] ?>"></td><td><?= e($a['uname']) ?><br><small class="text-muted"><?= e($a['reason']) ?></small></td><td><?= e($a['dname']) ?></td><td class="text-nowrap"><?= e($a['appt_date']) ?></td><td><?= e($a['appt_time']) ?></td><td><?= badge($a['status']) ?></td>
<td><div class="d-flex gap-1"><select name="st[<?= $a['id'] ?>]" class="form-select form-select-sm"><?php foreach (['Pending', 'Confirmed', 'Cancelled'] as $s) echo "<option" . ($a['status'] === $s ? ' selected' : '') . ">$s</option>"; ?></select><button name="save" value="<?= $a['id'] ?>" class="btn btn-sm btn-primary">Save</button>
<a class="btn btn-sm btn-outline-success" href="message_patient.php?appt=<?= (int)$a['id'] ?>" title="Email / WhatsApp"><i class="fa fa-paper-plane"></i></a><button name="del_one" value="<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Delete this appointment?')"><i class="fa fa-trash"></i></button></div></td></tr>
<?php endforeach; if (!$list) echo "<tr><td colspan='7' class='text-muted'>No appointments match.</td></tr>"; ?></tbody></table></div></form>
<div class="d-flex justify-content-end"><?= pager($total, $per, $page) ?></div>

<?php elseif ($t === 'articles'): ?>
<div class="card p-3 mb-4"><h5>Add Article</h5><form method="post" class="row g-2"><?= hid() ?><input type="hidden" name="a" value="article">
  <div class="col-md-5"><input name="title" class="form-control" placeholder="Title" required></div><div class="col-md-3"><input name="category" class="form-control" placeholder="Category"></div>
  <div class="col-12"><textarea name="content" class="form-control" rows="2" placeholder="Content" required></textarea></div><div class="col-12"><button class="btn btn-primary">Add</button></div></form></div>
<table class="table"><tbody><?php foreach (rows(q($db, "SELECT * FROM health_articles ORDER BY id DESC")) as $a) echo "<tr><td>" . e($a['title']) . "</td><td>" . e($a['category']) . "</td><td class='text-end'>" . del('health_articles', $a['id']) . "</td></tr>"; ?></tbody></table>

<?php elseif ($t === 'logs'):
  $lr = $db->query("SHOW TABLES LIKE 'admin_logs'");
  if (!$lr || !$lr->num_rows) { require_once 'includes/vitals.php'; echo missing_tables_notice('upgrade_admin_features.sql'); }
  else {
    $w = ''; $ty = ''; $pa = [];
    if ($sq !== '') { $w = " WHERE (action LIKE ? OR details LIKE ? OR admin_name LIKE ?)"; $ty = 'sss'; $pa = ["%$sq%", "%$sq%", "%$sq%"]; }
    $total = (int)rows(q($db, "SELECT COUNT(*) c FROM admin_logs $w", $ty, $pa))[0]['c'];
    $list = rows(q($db, "SELECT * FROM admin_logs $w ORDER BY id DESC LIMIT 15 OFFSET " . (($page - 1) * 15), $ty, $pa));
    echo filter_bar("<div class='col-md-5'><input name='q' class='form-control form-control-sm' placeholder='Search action, details or admin' value='" . e($sq) . "'></div>", 'logs'); ?>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($list as $l) echo "<tr><td class='text-nowrap small'>" . e($l['created_at']) . "</td><td>" . e($l['admin_name']) . "</td><td><span class='badge bg-secondary'>" . e($l['action']) . "</span></td><td class='small'>" . e($l['details']) . "</td><td class='small text-muted'>" . e($l['ip']) . "</td></tr>"; if (!$list) echo "<tr><td colspan='5' class='text-muted'>No activity recorded yet.</td></tr>"; ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center"><small class="text-muted"><?= $total ?> entries</small><?= pager($total, 15, $page) ?></div>
<?php } ?>

<?php elseif ($t === 'admins'): $adm = rows(q($db, "SELECT id, username FROM admin ORDER BY id")); ?>
<div class="row g-4">
  <div class="col-lg-6"><div class="card p-3 mb-4"><h5><i class="fa fa-user-shield"></i> Admin Accounts</h5><table class="table align-middle mb-0"><tbody>
  <?php foreach ($adm as $x): ?><tr><td><?= e($x['username']) ?> <?= (int)$x['id'] === $aid ? '<span class="badge bg-success">you</span>' : '' ?></td><td class="text-end"><?php if ((int)$x['id'] !== $aid): ?><form method="post" class="d-inline" onsubmit="return confirm('Remove this admin?')"><?= hid() ?><input type="hidden" name="a" value="admin_del"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
  <div class="card p-3"><h5>Add New Admin</h5><form method="post" class="vstack gap-2"><?= hid() ?><input type="hidden" name="a" value="admin_add"><input name="username" class="form-control" placeholder="Username (letters, numbers, _)" pattern="[A-Za-z0-9_]{3,30}" required><input type="password" name="password" class="form-control" placeholder="Password (8+ characters)" minlength="8" required><button class="btn btn-primary">Create Admin</button></form></div></div>
  <div class="col-lg-6"><div class="card p-3"><h5><i class="fa fa-key"></i> Change My Password</h5><form method="post" class="vstack gap-2"><?= hid() ?><input type="hidden" name="a" value="admin_pw"><input type="password" name="current_password" class="form-control" placeholder="Current password" required><input type="password" name="new_password" class="form-control" placeholder="New password (8+ characters)" minlength="8" required><input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required><button class="btn btn-primary">Change Password</button></form></div></div>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
