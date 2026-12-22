<?php
/**
 * Jednokratno (id 147 POLIURETANSKI KAMEN BIJELI):
 * Vraca STARU glavnu sliku (snimak jednog komada / uzorak kamena, 720x900) koja je
 * nestala kad je showroom postao glavna. Cita je iz backupa
 * product-1781092888-422.jpg.bak-* (najstariji/720x900 = original), kopira je pod
 * novim imenom pu-bijeli-komad.jpg i (uz ?go=1) dodaje u galeriju proizvoda 147
 * odmah iza glavne. Backup products.json. Bez ?go samo stage + izvjestaj. Token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');
$go = isset($_GET['go']);

$root = dirname(__DIR__);
$dirImg = $root . '/images/products';
$noviRel = 'images/products/pu-bijeli-komad.jpg';
$noviAbs = $root . '/' . $noviRel;

/* --- nadji backup originalne glavne --- */
echo "=== backupovi product-1781092888-422.jpg ===\n";
$kand = glob($dirImg . '/product-1781092888-422.jpg.bak-*');
sort($kand); // najstariji prvi
$izbor = null;
foreach ($kand as $f) {
    $d = @getimagesize($f);
    $dim = $d ? "{$d[0]}x{$d[1]}" : '?';
    $sz = filesize($f);
    echo "  " . basename($f) . "  $dim  {$sz}b\n";
    // original uzorak = 720x900
    if ($izbor === null && $d && $d[0] == 720 && $d[1] == 900) $izbor = $f;
}
if ($izbor === null && $kand) {
    // fallback: najmanji fajl (najvjerovatnije original, prije nego sto je prepisan showroomom)
    usort($kand, fn($a,$b)=>filesize($a)-filesize($b));
    $izbor = $kand[0];
}
if ($izbor === null) { die("\nGRESKA: nema backupa originalne slike.\n"); }
echo "\nIzabran original: " . basename($izbor) . "\n";

/* --- stage: kopiraj pod novo ime --- */
if (!is_file($noviAbs)) {
    if (!@copy($izbor, $noviAbs)) { die("GRESKA: kopija nije uspjela\n"); }
    @chmod($noviAbs, 0644);
    echo "Kopirano u: $noviRel\n";
} else {
    echo "Vec postoji: $noviRel\n";
}
$dn = @getimagesize($noviAbs);
echo "Provjeri sliku: https://makemyhome.me/$noviRel  (" . ($dn ? "{$dn[0]}x{$dn[1]}" : '?') . ")\n";

/* --- products.json: dodaj u galeriju iza glavne --- */
echo "\n=== products.json (id 147) ===\n";
$putP = $root . '/data/products.json';
$P = json_decode(@file_get_contents($putP), true);
if (!is_array($P)) { die("GRESKA: products.json\n"); }
$wrap = isset($P['products']); $arr = $wrap ? $P['products'] : $P;
$i = -1; foreach ($arr as $k=>$p){ if ((int)($p['id']??0)===147){ $i=$k; break; } }
if ($i < 0) { die("GRESKA: nema id 147\n"); }

$gal = array_values($arr[$i]['gallery'] ?? []);
$vecIma = in_array($noviRel, $gal, true);
echo "  Glavna: " . ($arr[$i]['image'] ?? '') . "\n";
echo "  Galerija sada: " . count($gal) . " slika" . ($vecIma ? " (komad vec u galeriji)" : "") . "\n";

if (!$go) { die("\n[pregled] Dodajem u galeriju tek uz &go=1.\n"); }

if (!$vecIma) {
    array_unshift($gal, $noviRel); // na pocetak galerije (odmah iza glavne)
    $arr[$i]['gallery'] = $gal;
    if ($wrap) $P['products'] = $arr; else $P = $arr;
    $out = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($out === false) { die("GRESKA: json_encode\n"); }
    @copy($putP, $putP . '.bak-' . date('YmdHis'));
    $tmp = $putP . '.tmp-' . getmypid();
    if (file_put_contents($tmp,$out)===false || !rename($tmp,$putP)) { @unlink($tmp); die("GRESKA: upis\n"); }
    @chmod($putP, 0644);
    echo "  OK: komad dodat u galeriju (sada " . count($gal) . " slika)\n";
} else {
    echo "  Nista: vec je u galeriji\n";
}
echo "\nGotovo.\n";
