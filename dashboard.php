<?php $title = 'Dashboard'; require 'includes/header.php'; need_login();
$uid = $_SESSION['uid'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['a'] ?? '') === 'cancel') {
        q($db, "UPDATE appointments SET status='Cancelled' WHERE id=? AND user_id=? AND status<>'Cancelled'", 'ii', [(int)$_POST['id'], $uid]);
        flash('Appointment cancelled.', 'info');
    } elseif (($_POST['a'] ?? '') === 'profile') {
        $name = trim($_POST['name']); $phone = trim($_POST['phone']); $age = (int)$_POST['age']; $g = $_POST['gender']; $pw = $_POST['password'];
        if (strlen($name) < 2 || !preg_match('/^[0-9]{10}$/', $phone) || $age < 1 || $age > 120 || !in_array($g, ['Male', 'Female', 'Other']) || ($pw !== '' && strlen($pw) < 6)) flash('Please check your profile inputs (phone 10 digits, password 6+ chars).', 'danger');
        else {
            q($db, "UPDATE users SET name=?,phone=?,age=?,gender=? WHERE id=?", 'ssisi', [$name, $phone, $age, $g, $uid]);
            if ($pw !== '') q($db, "UPDATE users SET password=? WHERE id=?", 'si', [password_hash($pw, PASSWORD_DEFAULT), $uid]);
            $_SESSION['uname'] = $name; flash('Profile updated.');
        }
    }
    header('Location: dashboard.php'); exit;
}
$u = rows(q($db, "SELECT * FROM users WHERE id=?", 'i', [$uid]))[0];
$appts = rows(q($db, "SELECT a.*, d.name dname, d.specialization FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.user_id=? ORDER BY a.appt_date DESC, a.appt_time DESC", 'i', [$uid]));
$notes = array_filter($appts, fn($a) => $a['status'] !== 'Cancelled' && $a['appt_date'] >= date('Y-m-d'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><h2 class="mb-0">Welcome, <?= e($u['name']) ?></h2><span class="d-flex gap-2"><a href="medical_records.php" class="btn btn-primary"><i class="fa fa-folder-open"></i> Medical Records</a><a href="tracker.php" class="btn btn-success"><i class="fa fa-chart-line"></i> Health Tracker</a></span></div>
<div class="row g-4">
<div class="col-lg-8">
  <?php if ($notes): ?><div class="alert alert-info"><i class="fa fa-bell"></i> <strong>Notifications</strong><ul class="mb-0">
    <?php foreach ($notes as $n) echo "<li>" . e($n['dname']) . " on " . e($n['appt_date']) . " at " . e($n['appt_time']) . " &mdash; " . e($n['status']) . "</li>"; ?></ul></div><?php endif; ?>
  <div class="card p-3"><h5>Appointment History</h5><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($appts as $a): ?><tr><td><?= e($a['dname']) ?><br><small class="text-muted"><?= e($a['specialization']) ?></small></td><td><?= e($a['appt_date']) ?></td><td><?= e($a['appt_time']) ?></td><td><?= e($a['reason']) ?></td><td><?= badge($a['status']) ?></td>
      <td><?php if ($a['status'] !== 'Cancelled'): ?><form method="post" onsubmit="return confirm('Cancel this appointment?')"><input type="hidden" name="a" value="cancel"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-sm btn-outline-danger">Cancel</button></form><?php endif; ?></td></tr>
    <?php endforeach; if (!$appts) echo "<tr><td colspan='6' class='text-muted'>No appointments yet. <a href='doctors.php'>Find a doctor</a></td></tr>"; ?>
    </tbody></table></div></div>
</div>
<div class="col-lg-4"><div class="card p-3"><h5>My Profile</h5>
<form method="post" class="vstack gap-2"><input type="hidden" name="a" value="profile">
  <input class="form-control" value="<?= e($u['email']) ?>" disabled>
  <input name="name" class="form-control" value="<?= e($u['name']) ?>" required>
  <input name="phone" class="form-control" value="<?= e($u['phone']) ?>" pattern="[0-9]{10}" required>
  <input type="number" name="age" class="form-control" value="<?= e($u['age']) ?>" min="1" max="120" required>
  <select name="gender" class="form-select"><?php foreach (['Male','Female','Other'] as $g) echo "<option" . ($u['gender'] === $g ? ' selected' : '') . ">$g</option>"; ?></select>
  <input type="password" name="password" class="form-control" placeholder="New password (optional)" minlength="6">
  <button class="btn btn-primary">Update Profile</button>
</form></div></div>
</div>
<?php require 'includes/footer.php'; ?>
