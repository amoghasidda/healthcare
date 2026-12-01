<?php $title = 'Message Patient'; require 'includes/header.php'; require_once 'includes/mailer.php';
$isDoc = !empty($_SESSION['did']); $isAdmin = !empty($_SESSION['aid']);
if (!$isDoc && !$isAdmin) { flash('Please login first.', 'warning'); header('Location: login.php?doctor=1'); exit; }
$back = $isDoc ? 'doctor.php' : 'admin.php?t=appointments';
$id = (int)($_GET['appt'] ?? $_POST['appt'] ?? 0);
$sql = "SELECT a.*, u.name pname, u.email pemail, u.phone pphone, d.name dname FROM appointments a JOIN users u ON u.id=a.user_id JOIN doctors d ON d.id=a.doctor_id WHERE a.id=?";
// a doctor can only message patients of their own appointments; admin can message any
$r = $isDoc ? rows(q($db, $sql . " AND a.doctor_id=?", 'ii', [$id, (int)$_SESSION['did']])) : rows(q($db, $sql, 'i', [$id]));
if (!$r) { flash('Appointment not found.', 'danger'); header('Location: ' . $back); exit; }
$a = $r[0];
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = mb_substr(trim($_POST['subject'] ?? ''), 0, 120); $msg = mb_substr(trim($_POST['message'] ?? ''), 0, 1000);
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) flash('Session expired. Please try again.', 'danger');
    elseif (strlen($subject) < 3 || strlen($msg) < 5) flash('Enter a subject and a message.', 'danger');
    else {
        $html = "<div style='font-family:Segoe UI,Arial,sans-serif;max-width:520px;margin:auto;border:1px solid #e2eaf3;border-radius:12px;overflow:hidden'><div style='background:linear-gradient(90deg,#0d6efd,#198754);color:#fff;padding:16px'><h2 style='margin:0'>SmartCare</h2></div><div style='padding:20px;color:#243b53'><p>" . nl2br(htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')) . "</p><p style='font-size:12px;color:#889'>Sent by " . htmlspecialchars($a['dname']) . " via SmartCare.</p></div></div>";
        if (send_mail($a['pemail'], $a['pname'], $subject, $html)) flash('Email sent to ' . $a['pemail'] . '.');
        else flash('Email could not be sent: ' . ($GLOBALS['mail_error'] ?? 'unknown error') . ' (see logs/mail.log)', 'warning');
    }
    header('Location: message_patient.php?appt=' . $id); exit;
}
$digits = preg_replace('/\D/', '', (string)$a['pphone']);
if (strlen($digits) === 10) $digits = WHATSAPP_COUNTRY_CODE . $digits;
$date = date('d M Y', strtotime($a['appt_date']));
$tpl = [
  'reminder' => ['Appointment reminder', "Hello {$a['pname']}, this is a reminder of your appointment with {$a['dname']} on $date at {$a['appt_time']}. Please arrive 10 minutes early. - SmartCare"],
  'reschedule' => ['Appointment reschedule', "Hello {$a['pname']}, {$a['dname']} needs to reschedule your appointment on $date at {$a['appt_time']}. Please log in to SmartCare to book a new slot. Sorry for the inconvenience."],
  'followup' => ['Follow-up from your doctor', "Hello {$a['pname']}, this is a follow-up from {$a['dname']}. How are you feeling? Please book a follow-up visit if your symptoms continue."],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><h2 class="mb-0"><i class="fa fa-paper-plane text-primary"></i> Message <?= e($a['pname']) ?></h2><a href="<?= e($back) ?>" class="btn btn-outline-primary btn-sm">Back</a></div>
<div class="row g-4"><div class="col-lg-8"><div class="card p-3">
<p class="small text-muted mb-3">Appointment: <?= e($a['dname']) ?> &middot; <?= e($date) ?> <?= e($a['appt_time']) ?> &middot; <?= badge($a['status']) ?></p>
<form method="post" class="vstack gap-3"><input type="hidden" name="appt" value="<?= $id ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
  <div><label class="form-label">Quick template</label><select id="tpl" class="form-select"><option value="">Write my own</option><option value="reminder">Appointment reminder</option><option value="reschedule">Reschedule request</option><option value="followup">Follow-up check</option></select></div>
  <div><label class="form-label">Email subject</label><input name="subject" id="subject" class="form-control" maxlength="120" required></div>
  <div><label class="form-label">Message</label><textarea name="message" id="message" class="form-control" rows="5" maxlength="1000" required></textarea></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary"><i class="fa fa-envelope"></i> Send Email</button>
  <?php if ($digits): ?><a id="wa" class="btn btn-success" target="_blank" rel="noopener" href="#"><i class="fa-brands fa-whatsapp"></i> Open WhatsApp</a><?php endif; ?></div>
</form></div></div>
<div class="col-lg-4"><div class="card p-3"><h6>Patient contact</h6><p class="mb-1"><i class="fa fa-envelope text-primary"></i> <?= e($a['pemail']) ?></p><p class="mb-2"><i class="fa fa-phone text-primary"></i> <?= e($a['pphone']) ?></p>
<p class="small text-muted mb-0">Email is sent by SmartCare. WhatsApp opens in your own WhatsApp with the message ready; press Send there.</p></div></div></div>
<script>
const T = <?= json_encode($tpl) ?>, PH = <?= json_encode($digits) ?>;
const sub = document.getElementById('subject'), msg = document.getElementById('message'), wa = document.getElementById('wa');
function upd() { if (wa) wa.href = 'https://wa.me/' + PH + '?text=' + encodeURIComponent(msg.value); }
document.getElementById('tpl').onchange = e => { const t = T[e.target.value]; if (t) { sub.value = t[0]; msg.value = t[1]; upd(); } };
msg.oninput = upd; upd();
</script>
<?php require 'includes/footer.php'; ?>
