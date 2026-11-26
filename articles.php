<?php $title = 'Health Info'; require 'includes/header.php';
$cat = trim($_GET['cat'] ?? '');
$list = rows(q($db, "SELECT * FROM health_articles WHERE category LIKE ? ORDER BY created_at DESC", 's', ["%$cat%"]));
$cats = rows(q($db, "SELECT DISTINCT category FROM health_articles"));
$tips = ['Get a general checkup once a year.', 'Wash your hands often and keep vaccinations current.', 'Eat plenty of vegetables, fruit and whole grains.', 'Exercise at least 150 minutes a week.', 'Sleep 7-8 hours every night.'];
$faq = [['How do I book an appointment?', 'Register, login, open Doctors, choose a doctor and pick a date and time.'], ['Can I cancel a booking?', 'Yes. Open your dashboard and press Cancel next to the appointment.'], ['What does Pending mean?', 'The clinic has received your request and will confirm it soon.'], ['Is my data safe?', 'Passwords are hashed and all database queries use prepared statements.']];
?>
<h2 class="mb-3">Health Information</h2>
<div class="mb-3"><a href="articles.php" class="btn btn-sm btn-outline-primary">All</a>
<?php foreach ($cats as $c) echo " <a class='btn btn-sm btn-outline-success' href='articles.php?cat=" . urlencode($c['category']) . "'>" . e($c['category']) . "</a>"; ?></div>
<div class="row g-4 mb-5"><?php foreach ($list as $a): ?>
  <div class="col-md-6"><div class="card p-3 h-100"><span class="badge bg-success align-self-start"><?= e($a['category']) ?></span><h5 class="mt-2"><?= e($a['title']) ?></h5><p class="mb-0"><?= e($a['content']) ?></p></div></div>
<?php endforeach; if (!$list) echo "<p class='text-muted'>No articles found.</p>"; ?></div>
<h4>Preventive Healthcare Tips</h4>
<ul class="mb-5"><?php foreach ($tips as $t) echo "<li>" . e($t) . "</li>"; ?></ul>
<h4>Frequently Asked Questions</h4>
<div class="accordion" id="faq"><?php foreach ($faq as $i => $f): ?>
  <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#f<?= $i ?>"><?= e($f[0]) ?></button></h2>
  <div id="f<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body"><?= e($f[1]) ?></div></div></div>
<?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
