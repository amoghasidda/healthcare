<?php $title = 'Home'; $full = true; require 'includes/header.php';
$feat = rows(q($db, "SELECT * FROM doctors ORDER BY experience DESC LIMIT 3"));
$specs = rows(q($db, "SELECT DISTINCT specialization FROM doctors ORDER BY specialization"));
$tips = rows(q($db, "SELECT * FROM health_articles ORDER BY created_at DESC LIMIT 3"));
$one = fn($sql) => (int)rows(q($db, $sql))[0]['c'];
$nDoc = $one("SELECT COUNT(*) c FROM doctors"); $nPat = $one("SELECT COUNT(*) c FROM users"); $nApp = $one("SELECT COUNT(*) c FROM appointments");
$services = [['fa-heart-pulse','Cardiology','Heart screening, ECG and preventive cardiac care.'],['fa-baby','Pediatrics','Vaccinations and growth care for children.'],['fa-bone','Orthopedics','Joint, spine and sports-injury treatment.'],['fa-spa','Dermatology','Skin, hair and cosmetic treatments.'],['fa-person-pregnant','Women\'s Health','Maternity, fertility and wellness care.'],['fa-flask-vial','Lab & Diagnostics','Blood tests and health packages.']];
$icons = ['Cardiologist'=>'fa-heart-pulse','Dermatologist'=>'fa-spa','Pediatrician'=>'fa-baby','Orthopedic'=>'fa-bone','Gynecologist'=>'fa-person-pregnant','General Physician'=>'fa-user-doctor'];
?>
<div class="topbar py-2"><div class="container d-flex flex-wrap justify-content-between gap-2">
  <span><i class="fa fa-ambulance"></i> Emergency: <a href="tel:108"><strong>108</strong></a> &nbsp;|&nbsp; <i class="fa fa-phone"></i> +91 98765 43210</span>
  <span><span class="live-dot"></span>Live &middot; <span id="clock"></span></span></div></div>

<section class="hero-live"><div class="container"><div class="row"><div class="col-lg-8">
  <span class="badge bg-success mb-3 px-3 py-2"><span class="live-dot"></span><?= $nDoc ?> doctors available for booking</span>
  <h1>Quality care for your <span class="typed" id="typed"></span></h1>
  <p class="lead mt-3">Find trusted specialists, book appointments in minutes and manage your health from one secure place.</p>
  <svg class="ecg" viewBox="0 0 420 60"><path d="M0 30 H110 L130 30 L145 8 L165 52 L182 30 H260 L275 14 L290 44 L305 30 H420"/></svg>
</div></div>
<form action="doctors.php" method="get" class="search-card row g-2">
  <div class="col-md-3"><input name="q" class="form-control form-control-lg" placeholder="Doctor name"></div>
  <div class="col-md-3"><select name="spec" class="form-select form-select-lg"><option value="">Any specialization</option><?php foreach ($specs as $s): ?><option><?= e($s['specialization']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input name="loc" class="form-control form-control-lg" placeholder="Location"></div>
  <div class="col-md-3 d-grid"><button class="btn btn-primary btn-lg"><i class="fa fa-search"></i> Find Doctors</button></div>
</form></div></section>

<div class="container stats-wrap"><div class="row g-3">
<?php foreach ([[$nDoc, 'Expert Doctors', 'fa-user-doctor'], [$nPat, 'Registered Patients', 'fa-users'], [$nApp, 'Appointments Booked', 'fa-calendar-check'], [24, 'Hours Support', 'fa-headset']] as $s): ?>
  <div class="col-6 col-md-3"><div class="stat-box reveal"><i class="fa <?= $s[2] ?> text-primary mb-1"></i><h2><span class="count" data-to="<?= $s[0] ?>">0</span>+</h2><small class="text-muted"><?= $s[1] ?></small></div></div>
<?php endforeach; ?></div></div>

<div class="container">
<section class="text-center my-5 reveal"><h3 class="mb-3">Browse by Specialty</h3>
<?php foreach ($specs as $s) echo "<a class='chip' href='doctors.php?spec=" . urlencode($s['specialization']) . "'><i class='fa " . ($icons[$s['specialization']] ?? 'fa-stethoscope') . "'></i> " . e($s['specialization']) . "</a>"; ?></section>

<section class="my-5"><h3 class="text-center mb-4 reveal">Our Medical Services</h3><div class="row g-4">
<?php foreach ($services as $s): ?><div class="col-md-4 reveal"><div class="card service p-4 h-100"><i class="fa <?= $s[0] ?> mb-2"></i><h5><?= $s[1] ?></h5><p class="text-muted mb-0"><?= $s[2] ?></p></div></div><?php endforeach; ?></div></section>

<section class="my-5"><div class="d-flex justify-content-between align-items-center mb-4 reveal"><h3 class="mb-0">Featured Doctors</h3><a href="doctors.php" class="btn btn-outline-primary btn-sm">View all</a></div>
<div class="row g-4 reveal"><?php foreach ($feat as $d) echo doc_card($d); ?></div></section>

<section class="my-5"><h3 class="text-center mb-4 reveal">How It Works</h3><div class="row g-4 text-center">
<?php foreach ([['Search','Find a doctor by name, specialty or city.'],['Book','Pick a date and time that suits you.'],['Get Care','Visit your doctor and track everything online.']] as $i => $s): ?>
  <div class="col-md-4 reveal"><div class="step-no"><?= $i + 1 ?></div><h5><?= $s[0] ?></h5><p class="text-muted"><?= $s[1] ?></p></div><?php endforeach; ?></div></section>

<section class="row align-items-center g-4 my-5" id="about">
  <div class="col-md-6 reveal"><img class="why-img" alt="Hospital" src="https://images.unsplash.com/photo-1579684385127-1ef15d508118?auto=format&fit=crop&w=900&q=70" onerror="this.style.background='linear-gradient(135deg,#0d6efd,#198754)'"></div>
  <div class="col-md-6 reveal"><h3>Why Choose SmartCare?</h3><p class="text-muted">We connect patients and doctors on one simple platform, so care is faster, clearer and more personal.</p>
  <ul class="list-unstyled"><?php foreach (['Verified, experienced specialists', 'Instant online booking and easy cancellation', 'Secure accounts with hashed passwords', 'Doctors manage your appointments in real time'] as $x) echo "<li class='mb-2'><i class='fa fa-circle-check text-success'></i> $x</li>"; ?></ul>
  <p class="mb-1"><i class="fa fa-envelope text-primary"></i> care@smartcare.com</p><p class="mb-0"><i class="fa fa-location-dot text-primary"></i> MG Road, Bengaluru</p></div></section>

<section class="my-5 reveal"><div class="testi"><h3 class="text-center mb-3">What Patients Say</h3>
<div id="tcar" class="carousel slide" data-bs-ride="carousel"><div class="carousel-inner text-center">
<?php foreach ([['Booking took under two minutes and the doctor confirmed right away.', 'Priya S.'], ['I love seeing all my appointments in one dashboard.', 'Rahul M.'], ['Friendly doctors and a very smooth experience.', 'Anita K.']] as $i => $t): ?>
  <div class="carousel-item <?= $i ? '' : 'active' ?>"><div class="text-warning mb-2"><?= str_repeat('<i class="fa fa-star"></i>', 5) ?></div><p class="fs-5 mx-auto" style="max-width:640px">&ldquo;<?= $t[0] ?>&rdquo;</p><strong>&mdash; <?= $t[1] ?></strong></div><?php endforeach; ?></div></div></div></section>

<?php if ($tips): ?><section class="my-5"><div class="d-flex justify-content-between align-items-center mb-4 reveal"><h3 class="mb-0">Latest Health Tips</h3><a href="articles.php" class="btn btn-outline-success btn-sm">More articles</a></div><div class="row g-4">
<?php foreach ($tips as $a): ?><div class="col-md-4 reveal"><div class="card p-3 h-100"><span class="badge bg-success align-self-start"><?= e($a['category']) ?></span><h6 class="mt-2"><?= e($a['title']) ?></h6><p class="small text-muted mb-0"><?= e(mb_strimwidth($a['content'], 0, 110, '...')) ?></p></div></div><?php endforeach; ?></div></section><?php endif; ?>

<section class="cta text-center my-5 reveal"><h3>Ready to take care of your health?</h3><p>Create a free account and book your first appointment today.</p>
<a href="register.php" class="btn btn-light btn-lg me-2">Get Started</a><a href="doctors.php" class="btn btn-outline-light btn-lg">Find a Doctor</a></section>
</div>
<a href="tel:108" class="float-call" title="Emergency 108"><i class="fa fa-phone"></i></a>

<script>
// live clock
const clock=document.getElementById('clock');
(function t(){clock.textContent=new Date().toLocaleString([], {weekday:'short',day:'numeric',month:'short',hour:'2-digit',minute:'2-digit',second:'2-digit'});setTimeout(t,1000)})();
// typing effect
const words=['heart','family','skin','future','wellbeing'];let wi=0,ci=0,del=false;const el=document.getElementById('typed');
(function type(){const w=words[wi];el.textContent=w.slice(0,ci);if(!del&&ci===w.length){del=true;return setTimeout(type,1400)}
if(del&&ci===0){del=false;wi=(wi+1)%words.length}ci+=del?-1:1;setTimeout(type,del?60:110)})();
// scroll reveal + counters
const io=new IntersectionObserver(es=>es.forEach(x=>{if(!x.isIntersecting)return;x.target.classList.add('show');
 x.target.querySelectorAll('.count').forEach(c=>{const to=+c.dataset.to;let n=0;const step=Math.max(1,Math.ceil(to/60));const i=setInterval(()=>{n=Math.min(to,n+step);c.textContent=n;if(n>=to)clearInterval(i)},25)});io.unobserve(x.target)}),{threshold:.15});
document.querySelectorAll('.reveal').forEach(r=>io.observe(r));
</script>
<?php require 'includes/footer.php'; ?>
