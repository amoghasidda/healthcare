<?php $title = 'Login'; require 'includes/header.php';
$admin = isset($_GET['admin']); $doctor = isset($_GET['doctor']); $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['id']); $pw = $_POST['password'];
    if ($admin) {
        $r = rows(q($db, "SELECT * FROM admin WHERE username=?", 's', [$id]));
        if ($r && password_verify($pw, $r[0]['password'])) { session_regenerate_id(true); $_SESSION['aid'] = $r[0]['id']; flash('Welcome, admin!'); header('Location: admin.php'); exit; }
    } elseif ($doctor) {
        $r = rows(q($db, "SELECT * FROM doctors WHERE email=?", 's', [$id]));
        if ($r && $r[0]['password'] && password_verify($pw, $r[0]['password'])) { session_regenerate_id(true); $_SESSION['did'] = $r[0]['id']; $_SESSION['dname'] = $r[0]['name']; flash('Welcome, ' . $r[0]['name'] . '!'); header('Location: doctor.php'); exit; }
    } else {
        $r = rows(q($db, "SELECT * FROM users WHERE email=?", 's', [$id]));
        if ($r && password_verify($pw, $r[0]['password'])) { session_regenerate_id(true); $_SESSION['uid'] = $r[0]['id']; $_SESSION['uname'] = $r[0]['name']; flash('Login successful.'); header('Location: dashboard.php'); exit; }
    }
    $err = 'Invalid credentials.';
}
?>
<div class="row justify-content-center"><div class="col-md-5"><div class="card p-4">
<h3 class="mb-3"><?= $admin ? 'Admin Login' : ($doctor ? 'Doctor Login' : 'Patient Login') ?></h3>
<?php if ($err) echo "<div class='alert alert-danger py-2'>" . e($err) . "</div>"; ?>
<form method="post" class="vstack gap-3">
  <input name="id" class="form-control" placeholder="<?= $admin ? 'Username' : 'Email' ?>" required>
  <input type="password" name="password" class="form-control" placeholder="Password" required>
  <button class="btn btn-primary">Login</button>
</form>
<p class="small mt-3 mb-0"><?= ($admin || $doctor) ? "<a href='login.php'>Patient login</a>" : "New here? <a href='register.php'>Register</a>" ?></p>
</div></div></div>
<?php require 'includes/footer.php'; ?>
