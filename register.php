<?php $title = 'Register'; require 'includes/header.php';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']); $email = trim($_POST['email']); $phone = trim($_POST['phone']);
    $age = (int)$_POST['age']; $gender = $_POST['gender']; $pw = $_POST['password'];
    if (strlen($name) < 2) $err[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.';
    if (!preg_match('/^[0-9]{10}$/', $phone)) $err[] = 'Phone must be 10 digits.';
    if ($age < 1 || $age > 120) $err[] = 'Enter a valid age.';
    if (!in_array($gender, ['Male', 'Female', 'Other'])) $err[] = 'Select gender.';
    if (strlen($pw) < 6) $err[] = 'Password must be at least 6 characters.';
    if ($pw !== $_POST['confirm']) $err[] = 'Passwords do not match.';
    if (!$err && rows(q($db, "SELECT id FROM users WHERE email=?", 's', [$email]))) $err[] = 'Email is already registered.';
    if (!$err) {
        q($db, "INSERT INTO users(name,email,password,phone,age,gender) VALUES(?,?,?,?,?,?)", 'ssssis', [$name, $email, password_hash($pw, PASSWORD_DEFAULT), $phone, $age, $gender]);
        flash('Registration successful! Please login.'); header('Location: login.php'); exit;
    }
}
?>
<div class="row justify-content-center"><div class="col-md-6"><div class="card p-4">
<h3 class="mb-3">Patient Registration</h3>
<?php foreach ($err as $x) echo "<div class='alert alert-danger py-2'>" . e($x) . "</div>"; ?>
<form method="post" class="row g-3">
  <div class="col-12"><input name="name" class="form-control" placeholder="Full name" value="<?= e($_POST['name'] ?? '') ?>" required></div>
  <div class="col-md-6"><input type="email" name="email" class="form-control" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
  <div class="col-md-6"><input name="phone" class="form-control" placeholder="Phone (10 digits)" pattern="[0-9]{10}" value="<?= e($_POST['phone'] ?? '') ?>" required></div>
  <div class="col-md-6"><input type="number" name="age" class="form-control" placeholder="Age" min="1" max="120" value="<?= e($_POST['age'] ?? '') ?>" required></div>
  <div class="col-md-6"><select name="gender" class="form-select"><option>Male</option><option>Female</option><option>Other</option></select></div>
  <div class="col-md-6"><input type="password" name="password" class="form-control" placeholder="Password" minlength="6" required></div>
  <div class="col-md-6"><input type="password" name="confirm" class="form-control" placeholder="Confirm password" required></div>
  <div class="col-12 d-grid"><button class="btn btn-primary">Create Account</button></div>
</form><p class="small mt-3 mb-0">Already registered? <a href="login.php">Login</a></p>
</div></div></div>
<?php require 'includes/footer.php'; ?>
