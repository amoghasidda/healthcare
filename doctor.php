<?php $title = 'Doctor Panel'; require 'includes/header.php'; need_doctor();
$did = $_SESSION['did'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['a'] ?? '';
    if ($a === 'status' && in_array($_POST['status'], ['Pending', 'Confirmed', 'Cancelled'])) {
        q($db, "UPDATE appointments SET status=? WHERE id=? AND doctor_id=?", 'sii', [$_POST['status'], (int)$_POST['id'], $did]);
        flash('Appointment updated.');
    } elseif ($a === 'profile') {
        $fee = (float)$_POST['fee']; $exp = (int)$_POST['experience']; $pw = $_POST['password'];
        if ($fee < 0 || $exp < 0 || ($pw !== '' && strlen($pw) < 6)) flash('Check your inputs (password needs 6+ characters).', 'danger');
        else {
            q($db, "UPDATE doctors SET location=?,experience=?,fee=?,photo=?,availability=?,bio=? WHERE id=?", 'sidsssi', [trim($_POST['location']), $exp, $fee, trim($_POST['photo']), trim($_POST['availability']), trim($_POST['bio']), $did]);
            if ($pw !== '') q($db, "UPDATE doctors SET password=? WHERE id=?", 'si', [password_hash($pw, PASSWORD_DEFAULT), $did]);
            flash('Profile updated.');
        }
    }
    header('Location: doctor.php?f=' . urlencode($_POST['f'] ?? 'all')); exit;
}
$f = $_GET['f'] ?? 'all';
$w = ['all' => '', 'today' => " AND a.appt_date=CURDATE()", 'upcoming' => " AND a.appt_date>=CURDATE() AND a.status<>'Cancelled'", 'pending' => " AND a.status='Pending'"][$f] ?? '';
$appts = rows(q($db, "SELECT a.*, u.name pname, u.phone, u.age, u.gender, u.email FROM appointments a JOIN users u ON u.id=a.user_id WHERE a.doctor_id=? $w ORDER BY a.appt_date, a.appt_time", 'i', [$did]));
$me = rows(q($db, "SELECT * FROM doctors WHERE id=?", 'i', [$did]))[0];
$cnt = fn($w2 = '') => rows(q($db, "SELECT COUNT(*) c FROM appointments WHERE doctor_id=? $w2", 'i', [$did]))[0]['c'];
?>
<h2 class="mb-3">Welcome, <?= e($me['name']) ?></h2>
<div class="row g-3 mb-4"><?php foreach ([['Total Appointments', $cnt()], ['Pending', $cnt("AND status='Pending'")], ['Today', $cnt("AND appt_date=CURDATE() AND status<>'Cancelled'")]] as $s): ?>
  <div class="col-4"><div class="card stat p-3 text-center"><h2 class="mb-0"><?= $s[1] ?></h2><small><?= $s[0] ?></small></div></div><?php endforeach; ?></div>
<div class="row g-4">
<div class="col-lg-8"><div class="card p-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-2"><h5 class="mb-0">Patient Appointments</h5>
  <div class="btn-group btn-group-sm"><?php foreach (['all' => 'All', 'today' => 'Today', 'upcoming' => 'Upcoming', 'pending' => 'Pending'] as $k => $v) echo "<a class='btn btn-outline-primary " . ($f === $k ? 'active' : '') . "' href='doctor.php?f=$k'>$v</a>"; ?></div></div>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Patient</th><th>Date / Time</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($appts as $a): ?><tr>
    <td><strong><?= e($a['pname']) ?></strong><br><small class="text-muted"><?= (int)$a['age'] ?> yrs, <?= e($a['gender']) ?><br><i class="fa fa-phone"></i> <?= e($a['phone']) ?><br><?= e($a['email']) ?></small></td>
    <td><?= e($a['appt_date']) ?><br><?= e($a['appt_time']) ?></td><td><?= e($a['reason']) ?></td><td><?= badge($a['status']) ?></td>
    <td><form method="post" class="d-inline-flex gap-1"><input type="hidden" name="a" value="status"><input type="hidden" name="f" value="<?= e($f) ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>">
      <select name="status" class="form-select form-select-sm"><?php foreach (['Pending', 'Confirmed', 'Cancelled'] as $s) echo "<option" . ($a['status'] === $s ? ' selected' : '') . ">$s</option>"; ?></select><button class="btn btn-sm btn-primary">Save</button></form></td></tr>
  <?php endforeach; if (!$appts) echo "<tr><td colspan='5' class='text-muted'>No appointments to show.</td></tr>"; ?>
  </tbody></table></div></div></div>
<div class="col-lg-4"><div class="card p-3"><h5>My Profile</h5>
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
<?php require 'includes/footer.php'; ?>
