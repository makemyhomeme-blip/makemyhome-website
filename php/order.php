<?php
/**
 * Make My Home - Handler NARUDŽBE (checkout).
 *
 * Ranije je narudžba išla direktno na formsubmit.co (treći servis) i NIGDJE se
 * nije čuvala — ako bi taj servis zakazao (ili nije aktiviran), narudžba bi
 * nestala bez traga. Sada narudžba:
 *   1) se SAČUVA lokalno (data/inquiries.json) — vidi se u adminu, ne gubi se,
 *   2) se pošalje na mejl preko servera (domen ima SPF/DMARC, pa prolazi),
 *   3) vodi kupca na /hvala.html (kao i prije).
 * Ako i mejl i upis padnu, kupac dobije broj telefona umjesto lažne potvrde.
 */
$ret = '/hvala.html';

// Mamac za robote: ako je popunjeno, tiho ga "primi" i vrati na hvala, ali ne radi ništa.
if (trim($_POST['_honey'] ?? '') !== '') { header('Location: ' . $ret); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /korpa.html'); exit; }

$ime     = trim($_POST['Ime'] ?? '');
$prezime = trim($_POST['Prezime'] ?? '');
$telefon = trim($_POST['Telefon'] ?? '');
$email   = trim($_POST['Email'] ?? '');
$adresa  = trim($_POST['Adresa'] ?? '');
$grad    = trim($_POST['Grad'] ?? '');
$posta   = trim($_POST['Postanski_broj'] ?? '');
$order   = trim($_POST['Narudzba'] ?? '');
$ukupno  = trim($_POST['Ukupno'] ?? '');
$placanje= trim($_POST['Nacin_placanja'] ?? ($_POST['_pay'] ?? ''));

// Minimalna provjera — ako fali osnovno, nazad u korpu
if ($ime === '' || $telefon === '' || $adresa === '' || $grad === '' || $order === '') {
    header('Location: /checkout.html?greska=1'); exit;
}

// Sanitizacija za prikaz/mejl
$S = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$punoIme = trim($ime . ' ' . $prezime);

$to = 'makemyhome.me@gmail.com';
$subject = 'NOVA NARUDŽBA – ' . $punoIme . ($ukupno ? " ({$ukupno})" : '');

$body  = "NOVA NARUDŽBA SA SAJTA\n";
$body .= "======================\n\n";
$body .= "Kupac:    {$punoIme}\n";
$body .= "Telefon:  {$telefon}\n";
$body .= "Email:    " . ($email ?: 'nije ostavljen') . "\n";
$body .= "Adresa:   {$adresa}, {$grad}" . ($posta ? " {$posta}" : '') . "\n";
$body .= "Plaćanje: " . ($placanje ?: 'nije navedeno') . "\n\n";
$body .= "NARUDŽBA:\n{$order}\n\n";
$body .= "UKUPNO:   " . ($ukupno ?: '-') . "\n";
$body .= "\n---\nPrimljeno: " . date('d.m.Y H:i') . "\n";
$body .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A');

$headers  = "From: noreply@makemyhome.me\r\n";
if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) $headers .= "Reply-To: {$email}\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

$sent = @mail($to, $subject, $body, $headers);

// --- Lokalni backup: upiši u data/inquiries.json (admin to prikazuje) ---
$upisano = false;
$logDir = __DIR__ . '/../data/';
if (is_dir($logDir)) {
    $logFile = $logDir . 'inquiries.json';
    $arr = [];
    if (file_exists($logFile)) $arr = json_decode(@file_get_contents($logFile), true) ?: [];
    $arr[] = [
        'date'    => date('Y-m-d H:i:s'),
        'name'    => $punoIme,
        'email'   => $email,
        'phone'   => $telefon,
        'product' => '🛒 NARUDŽBA' . ($ukupno ? " — {$ukupno}" : ''),
        'message' => "NARUDŽBA:\n{$order}\n\nUKUPNO: {$ukupno}\nPlaćanje: {$placanje}\nAdresa: {$adresa}, {$grad} {$posta}",
        'type'    => 'order',
        'read'    => false,
        'mail'    => (bool) $sent,
    ];
    if (count($arr) > 500) $arr = array_slice($arr, -500);
    $tmp = $logFile . '.tmp';
    if (file_put_contents($tmp, json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false) {
        $upisano = @rename($tmp, $logFile);
    }
}

// Ako je bar jedno prošlo → kupac ide na hvala.html (korpa se tamo prazni)
if ($sent || $upisano) { header('Location: ' . $ret); exit; }

// Oba pala — ne laži kupca, daj broj telefona
header('Content-Type: text/html; charset=UTF-8');
echo '<!doctype html><meta charset="utf-8"><div style="font-family:system-ui;max-width:520px;margin:60px auto;padding:24px;text-align:center;">'
   . '<h2>Narudžba trenutno ne može da se pošalje</h2>'
   . '<p>Izvinjavamo se. Pozovite nas na <a href="tel:+38269105222"><b>069 105 222</b></a> ili pišite na '
   . '<a href="https://wa.me/38269105222">WhatsApp</a> — završićemo narudžbu odmah.</p>'
   . '<p><a href="/korpa.html">&larr; Nazad na korpu</a></p></div>';
