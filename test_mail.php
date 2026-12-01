<?php
// Local email tester: open http://localhost/smartcare/test_mail.php
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) die('Local use only.');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'includes/mail_config.php';
require 'vendor/phpmailer/Exception.php'; require 'vendor/phpmailer/PHPMailer.php'; require 'vendor/phpmailer/SMTP.php';
$to = trim($_GET['to'] ?? '');
echo "<body style='font-family:sans-serif;max-width:800px;margin:20px auto'><h2>SmartCare email test</h2>";
echo "<ul><li>SMTP_USER: " . (SMTP_USER ?: "<b style='color:red'>EMPTY - fill it in includes/mail_config.php</b>") . "</li>";
echo "<li>SMTP_PASS: " . (SMTP_PASS ? 'set (' . strlen(SMTP_PASS) . ' characters)' . (SMTP_HOST === 'smtp.gmail.com' && strlen(SMTP_PASS) !== 16 ? " <b style='color:red'>Gmail app passwords are exactly 16 letters, no spaces</b>" : '') : "<b style='color:red'>EMPTY</b>") . "</li>";
echo "<li>OpenSSL extension: " . (extension_loaded('openssl') ? 'on' : "<b style='color:red'>OFF - enable extension=openssl in php.ini and restart Apache</b>") . "</li></ul>";
echo "<form>Send test to: <input name='to' size='30' value='" . htmlspecialchars($to) . "' placeholder='your@email.com'> <button>Send test email</button></form><hr>";
if ($to) {
    try {
        $m = new PHPMailer(true);
        $m->SMTPDebug = 2; $m->Debugoutput = 'html';
        $m->isSMTP(); $m->Host = SMTP_HOST; $m->SMTPAuth = true; $m->Username = SMTP_USER; $m->Password = SMTP_PASS;
        $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; $m->Port = SMTP_PORT; $m->Timeout = 15;
        if (MAIL_RELAX_SSL) $m->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        $m->setFrom(MAIL_FROM, MAIL_FROM_NAME); $m->addAddress($to);
        $m->Subject = 'SmartCare test email'; $m->Body = 'If you can read this, email notifications work.';
        $m->send(); echo "<h3 style='color:green'>SUCCESS - email sent. Check the inbox and Spam folder.</h3>";
    } catch (Exception $e) { echo "<h3 style='color:red'>FAILED: " . htmlspecialchars($e->getMessage()) . "</h3>"; }
}
echo "</body>";
