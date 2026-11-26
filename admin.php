<?php $title = 'Admin'; require 'includes/header.php'; need_admin();
$t = $_GET['t'] ?? 'home';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['a'] ?? ''; $back = $_POST['back'] ?? 'home';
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
        }
    } elseif ($a === 'status' && in_array($_POST['status'], ['Pending', 'Confirmed', 'Cancelled'])) {
        q($db, "UPDATE appointments SET status=? WHERE id=?", 'si', [$_POST['status'], (int)$_POST['id']]); flash('Status updated.');
    } elseif ($a === 'article' && trim($_POST['title']) !== '' && trim($_POST['content']) !== '') {
        q($db, "INSERT INTO health_articles(title,category,content) VALUES(?,?,?)", 'sss', [trim($_POST['title']), trim($_POST['category']) ?: 'General', trim($_POST['content'])]); flash('Article added.');
    } elseif ($a === 'del' && in_array($_POST['tb'], ['doctors', 'users', 'appointments', 'health_articles'])) {
        q($db, "DELETE FROM {$_POST['tb']} WHERE id=?", 'i', [(int)$_POST['id']]); flash('Record deleted.');
    }
    header('Location: admin.php?t=' . urlencode($back)); exit;
}
function del($tb, $id, $back) { return "<form method='post' class='d-inline' onsubmit=\"return confirm('Delete this record?')\"><input type='hidden' name='a' value='del'><input type='hidden' name='tb' value='$tb'><input type='hidden' name='id' value='$id'><input type='hidden' name='back' value='$back'><button class='btn btn-sm btn-outline-danger'><i class='fa fa-trash'></i></button></form>"; }
$cnt = fn($tb, $w = '') => rows(q($db, "SELECT COUNT(*) c FROM $tb $w"))[0]['c'];
?>
<h2 class="mb-3">Admin Dashboard</h2>
<ul class="nav nav-pills mb-4"><?php foreach (['home' => 'Overview', 'doctors' => 'Doctors', 'patients' => 'Patients', 'appointments' => 'Appointments', 'articles' => 'Articles'] as $k => $v) echo "<li class='nav-item'><a class='nav-link " . ($t === $k ? 'active' : '') . "' href='admin.php?t=$k'>$v</a></li>"; ?></ul>

<?php if ($t === 'home'): ?>
<div class="row g-3"><?php foreach ([['Doctors', $cnt('doctors'), 'fa-user-doctor'], ['Patients', $cnt('users'), 'fa-users'], ['Appointments', $cnt('appointments'), 'fa-calendar-check'], ['Pending', $cnt('appointments', "WHERE status='Pending'"), 'fa-hourglass-half']] as $s): ?>
  <div class="col-6 col-md-3"><div class="card stat p-3 text-center"><i class="fa <?= $s[2] ?> fa-lg"></i><h2 class="mb-0"><?= $s[1] ?></h2><small><?= $s[0] ?></small></div></div><?php endforeach; ?></div>

<?php elseif ($t === 'doctors'):
  $edit = isset($_GET['edit']) ? (rows(q($db, "SELECT * FROM doctors WHERE id=?", 'i', [(int)$_GET['edit']]))[0] ?? null) : null;
  $e2 = $edit ?: ['id' => 0, 'name' => '', 'specialization' => '', 'location' => '', 'experience' => 0, 'fee' => 0, 'photo' => '', 'availability' => '', 'bio' => '', 'email' => '']; ?>
<div class="card p-3 mb-4"><h5><?= $edit ? 'Edit' : 'Add' ?> Doctor</h5>
<form method="post" class="row g-2"><input type="hidden" name="a" value="doctor"><input type="hidden" name="back" value="doctors"><input type="hidden" name="id" value="<?= $e2['id'] ?>">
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
  <div class="col-12"><button class="btn btn-primary"><?= $edit ? 'Update' : 'Add' ?></button> <?php if ($edit) echo "<a href='admin.php?t=doctors' class='btn btn-light'>Cancel</a>"; ?></div>
</form></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Specialization</th><th>Location</th><th>Exp</th><th>Fee</th><th>Login email</th><th></th></tr></thead><tbody>
<?php foreach (rows(q($db, "SELECT * FROM doctors ORDER BY id DESC")) as $d) echo "<tr><td>" . e($d['name']) . "</td><td>" . e($d['specialization']) . "</td><td>" . e($d['location']) . "</td><td>" . (int)$d['experience'] . "</td><td>" . number_format($d['fee']) . "</td><td>" . e($d['email']) . "</td><td><a class='btn btn-sm btn-outline-primary' href='admin.php?t=doctors&edit={$d['id']}'><i class='fa fa-pen'></i></a> " . del('doctors', $d['id'], 'doctors') . "</td></tr>"; ?>
</tbody></table></div>

<?php elseif ($t === 'patients'): ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Age</th><th>Gender</th><th>Joined</th><th></th></tr></thead><tbody>
<?php foreach (rows(q($db, "SELECT * FROM users ORDER BY id DESC")) as $u) echo "<tr><td>" . e($u['name']) . "</td><td>" . e($u['email']) . "</td><td>" . e($u['phone']) . "</td><td>" . (int)$u['age'] . "</td><td>" . e($u['gender']) . "</td><td>" . e(substr($u['created_at'], 0, 10)) . "</td><td>" . del('users', $u['id'], 'patients') . "</td></tr>"; ?>
</tbody></table></div>

<?php elseif ($t === 'appointments'): ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach (rows(q($db, "SELECT a.*, u.name uname, d.name dname FROM appointments a JOIN users u ON u.id=a.user_id JOIN doctors d ON d.id=a.doctor_id ORDER BY a.appt_date DESC")) as $a): ?>
<tr><td><?= e($a['uname']) ?></td><td><?= e($a['dname']) ?></td><td><?= e($a['appt_date']) ?></td><td><?= e($a['appt_time']) ?></td><td><?= badge($a['status']) ?></td>
<td><form method="post" class="d-inline-flex gap-1"><input type="hidden" name="a" value="status"><input type="hidden" name="back" value="appointments"><input type="hidden" name="id" value="<?= $a['id'] ?>">
<select name="status" class="form-select form-select-sm"><?php foreach (['Pending', 'Confirmed', 'Cancelled'] as $s) echo "<option" . ($a['status'] === $s ? ' selected' : '') . ">$s</option>"; ?></select><button class="btn btn-sm btn-primary">Save</button></form> <?= del('appointments', $a['id'], 'appointments') ?></td></tr>
<?php endforeach; ?></tbody></table></div>

<?php elseif ($t === 'articles'): ?>
<div class="card p-3 mb-4"><h5>Add Article</h5><form method="post" class="row g-2"><input type="hidden" name="a" value="article"><input type="hidden" name="back" value="articles">
  <div class="col-md-5"><input name="title" class="form-control" placeholder="Title" required></div>
  <div class="col-md-3"><input name="category" class="form-control" placeholder="Category"></div>
  <div class="col-12"><textarea name="content" class="form-control" rows="2" placeholder="Content" required></textarea></div>
  <div class="col-12"><button class="btn btn-primary">Add</button></div></form></div>
<table class="table"><tbody><?php foreach (rows(q($db, "SELECT * FROM health_articles ORDER BY id DESC")) as $a) echo "<tr><td>" . e($a['title']) . "</td><td>" . e($a['category']) . "</td><td class='text-end'>" . del('health_articles', $a['id'], 'articles') . "</td></tr>"; ?></tbody></table>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
