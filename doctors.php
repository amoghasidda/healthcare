<?php $title = 'Doctors'; require 'includes/header.php';
$name = trim($_GET['q'] ?? ''); $spec = trim($_GET['spec'] ?? ''); $loc = trim($_GET['loc'] ?? ''); $sort = $_GET['sort'] ?? 'name';
$order = ['name' => 'name', 'fee' => 'fee ASC', 'exp' => 'experience DESC'][$sort] ?? 'name';
$like = fn($v) => "%$v%";
$list = rows(q($db, "SELECT * FROM doctors WHERE name LIKE ? AND specialization LIKE ? AND location LIKE ? ORDER BY $order", 'sss', [$like($name), $like($spec), $like($loc)]));
$specs = rows(q($db, "SELECT DISTINCT specialization FROM doctors ORDER BY specialization"));
?>
<h2 class="mb-3">Find a Doctor</h2>
<form method="get" class="row g-2 mb-4">
  <div class="col-md-3"><input name="q" value="<?= e($name) ?>" class="form-control" placeholder="Doctor name"></div>
  <div class="col-md-3"><select name="spec" class="form-select"><option value="">Any specialization</option>
    <?php foreach ($specs as $s): ?><option <?= $spec === $s['specialization'] ? 'selected' : '' ?>><?= e($s['specialization']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input name="loc" value="<?= e($loc) ?>" class="form-control" placeholder="Location"></div>
  <div class="col-md-2"><select name="sort" class="form-select"><option value="name">Sort: Name</option><option value="fee" <?= $sort === 'fee' ? 'selected' : '' ?>>Lowest fee</option><option value="exp" <?= $sort === 'exp' ? 'selected' : '' ?>>Most experienced</option></select></div>
  <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
</form>
<div class="row g-4"><?php if ($list) foreach ($list as $d) echo doc_card($d); else echo "<p class='text-muted'>No doctors match your search.</p>"; ?></div>
<?php require 'includes/footer.php'; ?>
