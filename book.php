<?php $title = 'Book Appointment'; require 'includes/header.php'; need_login();
$id = (int)($_GET['doctor'] ?? $_POST['doctor'] ?? 0);
$r = rows(q($db, "SELECT * FROM doctors WHERE id=?", 'i', [$id]));
if (!$r) { flash('Doctor not found.', 'danger'); header('Location: doctors.php'); exit; }
$d = $r[0]; $slots = ['09:00','10:00','11:00','12:00','14:00','15:00','16:00','17:00']; $err = '';
$lt = $db->query("SHOW TABLES LIKE 'doctor_leaves'");
$leaves = ($lt && $lt->num_rows) ? array_column(rows(q($db, "SELECT leave_date FROM doctor_leaves WHERE doctor_id=? AND leave_date>=CURDATE() ORDER BY leave_date LIMIT 10", 'i', [$id])), 'leave_date') : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'] ?? ''; $time = $_POST['time'] ?? ''; $reason = trim($_POST['reason'] ?? '');
    $ok = DateTime::createFromFormat('Y-m-d', $date);
    if (!$ok || $ok->format('Y-m-d') !== $date || $date < date('Y-m-d')) $err = 'Choose a valid future date.';
    elseif (in_array($date, $leaves)) $err = 'The doctor is on leave on that date. Please choose another day.';
    elseif (!in_array($time, $slots)) $err = 'Choose a time slot.';
    elseif (strlen($reason) < 3) $err = 'Please enter a reason for the visit.';
    elseif (rows(q($db, "SELECT id FROM appointments WHERE doctor_id=? AND appt_date=? AND appt_time=? AND status<>'Cancelled'", 'iss', [$id, $date, $time]))) $err = 'That slot is already booked. Pick another.';
    if (!$err) {
        q($db, "INSERT INTO appointments(user_id,doctor_id,appt_date,appt_time,reason) VALUES(?,?,?,?,?)", 'iisss', [$_SESSION['uid'], $id, $date, $time, $reason]);
        flash("Appointment requested with {$d['name']} on $date at $time. Status: Pending."); header('Location: dashboard.php'); exit;
    }
}
?>
<div class="row justify-content-center"><div class="col-md-7"><div class="card p-4">
<div class="d-flex align-items-center gap-3 mb-3"><img src="<?= e($d['photo']) ?>" class="rounded-circle" width="72" height="72" alt="">
<div><h4 class="mb-0"><?= e($d['name']) ?></h4><span class="text-muted"><?= e($d['specialization']) ?> &middot; &#8377;<?= number_format($d['fee']) ?></span><br><small><i class="fa fa-clock"></i> <?= e($d['availability']) ?></small></div></div>
<?php if ($leaves) echo "<div class='alert alert-warning py-2 small'><i class='fa fa-umbrella-beach'></i> Not available on: " . e(implode(', ', array_map(fn($x) => date('d M', strtotime($x)), $leaves))) . "</div>"; ?>
<?php if ($err) echo "<div class='alert alert-danger py-2'>" . e($err) . "</div>"; ?>
<form method="post" class="vstack gap-3"><input type="hidden" name="doctor" value="<?= $id ?>">
  <div><label class="form-label">Date</label><input type="date" name="date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['date'] ?? '') ?>" required></div>
  <div><label class="form-label">Time</label><select name="time" class="form-select" required><?php foreach ($slots as $s) echo "<option>$s</option>"; ?></select></div>
  <div><label class="form-label">Reason for visit</label><textarea name="reason" class="form-control" rows="2" maxlength="255" required><?= e($_POST['reason'] ?? '') ?></textarea></div>
  <button class="btn btn-primary">Confirm Booking</button>
</form></div></div></div>
<?php require 'includes/footer.php'; ?>
