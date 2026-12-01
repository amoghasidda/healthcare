<?php $title = 'My Patients'; require 'includes/header.php'; need_doctor();
$did = (int)$_SESSION['did']; $qs = trim(mb_substr($_GET['q'] ?? '', 0, 60));
$sql = "SELECT u.id, u.name, u.age, u.gender, u.phone, u.email, COUNT(a.id) visits,
  MAX(CASE WHEN a.appt_date < CURDATE() THEN a.appt_date END) last_visit,
  MIN(CASE WHEN a.appt_date >= CURDATE() THEN a.appt_date END) next_visit, MAX(a.id) last_appt
  FROM users u JOIN appointments a ON a.user_id=u.id WHERE a.doctor_id=? AND a.status<>'Cancelled'";
$ty = 'i'; $pa = [$did];
if ($qs !== '') { $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)"; $ty .= 'sss'; $pa = [$did, "%$qs%", "%$qs%", "%$qs%"]; }
$list = rows(q($db, $sql . " GROUP BY u.id, u.name, u.age, u.gender, u.phone, u.email ORDER BY MAX(a.appt_date) DESC", $ty, $pa));
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2"><h2 class="mb-0"><i class="fa fa-users text-primary"></i> My Patients <span class="badge bg-light text-dark fs-6"><?= count($list) ?></span></h2><a href="doctor.php" class="btn btn-outline-primary btn-sm">Back to Panel</a></div>
<form method="get" class="mb-3"><div class="input-group" style="max-width:460px"><span class="input-group-text"><i class="fa fa-search"></i></span><input name="q" class="form-control" placeholder="Search name, email or phone" value="<?= e($qs) ?>"><button class="btn btn-primary">Search</button></div></form>
<div class="row g-3">
<?php foreach ($list as $p): ?><div class="col-md-6 col-xl-4"><div class="card p-3 h-100">
  <div class="d-flex align-items-center gap-3 mb-2"><div class="step-no m-0" style="width:46px;height:46px;font-size:1.1rem"><?= e(mb_strtoupper(mb_substr($p['name'], 0, 1))) ?></div>
  <div><h6 class="mb-0"><?= e($p['name']) ?></h6><small class="text-muted"><?= (int)$p['age'] ?> yrs, <?= e($p['gender']) ?></small></div><span class="badge bg-primary ms-auto"><?= (int)$p['visits'] ?> visit<?= $p['visits'] == 1 ? '' : 's' ?></span></div>
  <small><i class="fa fa-phone text-primary"></i> <?= e($p['phone']) ?><br><i class="fa fa-envelope text-primary"></i> <?= e($p['email']) ?></small>
  <div class="small mt-2"><span class="text-muted">Last visit:</span> <?= $p['last_visit'] ? e(date('d M Y', strtotime($p['last_visit']))) : '-' ?><br><span class="text-muted">Next visit:</span> <?= $p['next_visit'] ? '<strong class="text-success">' . e(date('d M Y', strtotime($p['next_visit']))) . '</strong>' : '-' ?></div>
  <div class="d-flex gap-2 mt-3"><a class="btn btn-sm btn-outline-success flex-fill" href="doctor_records.php?patient=<?= (int)$p['id'] ?>"><i class="fa fa-notes-medical"></i> Records</a><a class="btn btn-sm btn-outline-primary flex-fill" href="message_patient.php?appt=<?= (int)$p['last_appt'] ?>"><i class="fa fa-paper-plane"></i> Message</a></div>
</div></div><?php endforeach; if (!$list) echo "<div class='col-12'><div class='card p-4 text-center text-muted'><i class='fa fa-users fa-2x mb-2 opacity-50'></i>" . ($qs !== '' ? 'No patients match your search.' : 'No patients yet. Patients appear here after they book with you.') . "</div></div>"; ?>
</div>
<?php require 'includes/footer.php'; ?>
