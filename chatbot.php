<?php
require 'includes/config.php';
header('Content-Type: application/json; charset=utf-8');
$m = strtolower(mb_substr(trim($_POST['message'] ?? ''), 0, 300));
$res = ['reply' => '', 'doctors' => [], 'links' => [], 'quick' => ['Book appointment', 'Find a doctor', 'Health tips', 'Contact']];
function has($m, $w) { foreach ($w as $x) if (strpos($m, $x) !== false) return true; return false; }
function out($r) { echo json_encode($r); exit; }
function docs($db, $spec = '', $loc = '', $name = '') {
    return rows(q($db, "SELECT id,name,specialization,location,fee FROM doctors WHERE specialization LIKE ? AND location LIKE ? AND name LIKE ? ORDER BY experience DESC LIMIT 3", 'sss', ["%$spec%", "%$loc%", "%$name%"]));
}
if ($m === '') { $res['reply'] = 'Please type a message.'; out($res); }

// 1. Emergencies first
if (has($m, ['chest pain', 'heart attack', 'cannot breathe', "can't breathe", 'difficulty breathing', 'unconscious', 'stroke', 'severe bleeding', 'overdose', 'suicide', 'kill myself'])) {
    $res['reply'] = "This may be an emergency. Please call 108 (ambulance) right now or go to the nearest hospital. If you are thinking of harming yourself, call Tele-MANAS at 14416 or reach out to someone you trust immediately. Please do not wait for an online appointment.";
    $res['quick'] = ['Contact']; out($res);
}
// 2. Greetings / thanks
if (preg_match('/\b(hi|hello|hey|namaste|good morning|good evening)\b/', $m)) { $res['reply'] = "Hello! I'm the SmartCare Assistant. I can help you find a doctor, book or cancel appointments, and answer basic health questions. I can't diagnose conditions, so please consult a doctor for medical advice. How can I help?"; out($res); }
if (has($m, ['thank', 'thanks', 'bye'])) { $res['reply'] = "You're welcome! Take care and stay healthy."; out($res); }

// 3. Symptom / specialty -> doctor suggestions
$map = [
 'Cardiologist' => [['heart', 'blood pressure', 'bp', 'palpitation', 'cholesterol', 'cardio'], 'Avoid heavy exertion, cut down on salt and keep track of your blood pressure.'],
 'Dermatologist' => [['skin', 'rash', 'acne', 'pimple', 'itch', 'hair', 'allergy', 'dermat'], 'Avoid scratching, keep the area clean and moisturised, and avoid trying new products.'],
 'Pediatrician' => [['child', 'baby', 'infant', 'kid', 'vaccin', 'toddler', 'pediatric'], 'Keep your child hydrated and follow their vaccination schedule.'],
 'Orthopedic' => [['bone', 'joint', 'knee', 'back pain', 'fracture', 'spine', 'shoulder', 'neck pain', 'ortho'], 'Rest the area, avoid heavy lifting and use a cold pack for swelling.'],
 'Gynecologist' => [['pregnan', 'period', 'menstrual', 'gynec', 'pcod', 'maternity'], 'Note your cycle dates and symptoms to share with your doctor.'],
 'General Physician' => [['fever', 'cold', 'cough', 'headache', 'flu', 'stomach', 'vomit', 'diarrhea', 'fatigue', 'tired', 'sore throat', 'body ache', 'weakness', 'dizz', 'physician', 'checkup'], 'Rest, drink plenty of fluids, and see a doctor if symptoms last more than 3 days or you have a high fever.'],
];
foreach ($map as $spec => [$kw, $tip]) if (has($m, $kw)) {
    $list = docs($db, $spec);
    if (!$list) { $list = docs($db, 'General'); $extra = "No $spec is listed right now, so a General Physician can help first. "; } else $extra = '';
    $res['reply'] = "{$extra}That sounds like something a $spec can help with. $tip " . ($list ? "Here are doctors you can book:" : "Please browse our doctors list.") . " (I can't diagnose, so please consult a doctor.)";
    $res['doctors'] = $list; $res['links'] = [['label' => "All $spec doctors", 'url' => 'doctors.php?spec=' . urlencode($spec)]]; out($res);
}
// 4. Location or doctor name
foreach (rows(q($db, "SELECT DISTINCT location FROM doctors")) as $l) if (strpos($m, strtolower($l['location'])) !== false) {
    $res['reply'] = "Doctors available in {$l['location']}:"; $res['doctors'] = docs($db, '', $l['location']); out($res);
}
foreach (rows(q($db, "SELECT id,name,specialization,location,fee FROM doctors")) as $d) {
    $parts = explode(' ', strtolower(str_replace('Dr. ', '', $d['name'])));
    if (strpos($m, implode(' ', $parts)) !== false || (strlen(end($parts)) > 3 && strpos($m, end($parts)) !== false)) { $res['reply'] = "Here is {$d['name']}:"; $res['doctors'] = [$d]; out($res); }
}
// 5. Website help
if (has($m, ['cancel'])) { $res['reply'] = "To cancel: login, open your Dashboard, and press Cancel next to the appointment."; $res['links'] = [['label' => 'Go to Dashboard', 'url' => 'dashboard.php']]; out($res); }
if (has($m, ['book', 'appointment', 'schedule'])) { $res['reply'] = "Booking is easy: 1) Login or register, 2) open Doctors and choose one, 3) pick a date and time, 4) confirm. Slots run 9:00-12:00 and 14:00-17:00, and the doctor will confirm your request."; $res['links'] = [['label' => 'Find Doctors', 'url' => 'doctors.php'], ['label' => 'Register', 'url' => 'register.php']]; out($res); }
if (has($m, ['login', 'log in', 'register', 'sign up', 'account', 'password'])) { $res['reply'] = "Patients can register for free and login. Doctors login from the Doctor link in the menu."; $res['links'] = [['label' => 'Patient Login', 'url' => 'login.php'], ['label' => 'Register', 'url' => 'register.php'], ['label' => 'Doctor Login', 'url' => 'login.php?doctor=1']]; out($res); }
if (has($m, ['fee', 'price', 'cost', 'charge'])) { $r = rows(q($db, "SELECT MIN(fee) a, MAX(fee) b FROM doctors"))[0]; $res['reply'] = "Consultation fees range from Rs. " . number_format($r['a']) . " to Rs. " . number_format($r['b']) . " depending on the doctor. Each doctor's fee is shown on their card."; $res['links'] = [['label' => 'Sort by lowest fee', 'url' => 'doctors.php?sort=fee']]; out($res); }
if (has($m, ['time', 'timing', 'available', 'hours', 'open'])) { $res['reply'] = "Each doctor's weekly availability is shown on their card. Online booking slots are 9:00-12:00 and 14:00-17:00."; $res['links'] = [['label' => 'View Doctors', 'url' => 'doctors.php']]; out($res); }
if (has($m, ['contact', 'phone', 'call', 'email', 'address', 'location', 'ambulance'])) { $res['reply'] = "Phone: +91 98765 43210. Email: care@smartcare.com. Address: MG Road, Bengaluru. Emergency ambulance: 108."; out($res); }
if (has($m, ['tip', 'health', 'article', 'diet', 'exercise', 'wellness', 'prevent'])) {
    $a = rows(q($db, "SELECT title FROM health_articles ORDER BY created_at DESC LIMIT 3"));
    $res['reply'] = "Quick tips: walk 30 minutes daily, sleep 7-8 hours, drink enough water, eat fruit and vegetables, and get a yearly checkup." . ($a ? " Latest articles: " . implode('; ', array_column($a, 'title')) . "." : '');
    $res['links'] = [['label' => 'Read Health Articles', 'url' => 'articles.php']]; out($res);
}
if (has($m, ['find', 'doctor', 'specialist', 'search'])) { $res['reply'] = "Tell me your symptom (e.g. 'skin rash', 'knee pain') or a city, and I'll suggest doctors. You can also search yourself."; $res['links'] = [['label' => 'Browse Doctors', 'url' => 'doctors.php']]; out($res); }
if (has($m, ['who are you', 'what can you', 'help'])) { $res['reply'] = "I'm the SmartCare Assistant. Ask me about symptoms (to find the right specialist), doctors in your city, fees, booking, cancelling, or health tips."; out($res); }

$res['reply'] = "Sorry, I didn't quite get that. Try describing a symptom, a city, or ask about booking, fees or contact details.";
out($res);
