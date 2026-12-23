<?php
/**
 * Jednokratno (id 147 POLIURETANSKI KAMEN BIJELI):
 * Vraca GLAVNU (prvu) sliku na originalni izgled = snimak jednog komada
 * (pu-bijeli-komad.jpg, kakav je bio prije). Showroom (pu-bijeli-glavna.jpg)
 * premjesta u galeriju da ne nestane. Mijenja samo products.json (slike vec
 * postoje na serveru). Backup. ?go=1 upisuje; bez njega samo pregled. Token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');
$go = isset($_GET['go']);

$root = dirname(__DIR__);
$komad    = 'images/products/pu-bijeli-komad.jpg';   // originalna glavna (komad) -> nova GLAVNA
$showroom = 'images/products/pu-bijeli-glavna.jpg';   // showroom -> u galeriju

// provjeri da oba fajla postoje
foreach ([$komad, $showroom] as $rel) {
    if (!is_file($root . '/' . $rel)) { die("GRESKA: nema fajla $rel na serveru\n"); }
}

$putP = $root . '/data/products.json';
$P = json_decode(@file_get_contents($putP), true);
if (!is_array($P)) { die("GRESKA: products.json\n"); }
$wrap = isset($P['products']); $arr = $wrap ? $P['products'] : $P;
$i = -1; foreach ($arr as $k=>$p){ if ((int)($p['id']??0)===147){ $i=$k; break; } }
if ($i < 0) { die("GRESKA: nema id 147\n"); }

$staraGlavna = (string)($arr[$i]['image'] ?? '');
$gal = array_values($arr[$i]['gallery'] ?? []);
echo "PRIJE:\n  glavna: $staraGlavna\n  galerija (" . count($gal) . "): \n";
foreach ($gal as $g) echo "    - $g\n";

// nova galerija: izbaci komad (ide u glavnu) i showroom (da ne bude duplikat),
// pa showroom stavi na pocetak galerije
$novaGal = array_values(array_filter($gal, fn($g)=> $g!==$komad && $g!==$showroom));
array_unshift($novaGal, $showroom);

$arr[$i]['image']   = $komad;
$arr[$i]['gallery'] = $novaGal;

echo "\nPOSLIJE:\n  glavna: $komad\n  galerija (" . count($novaGal) . "): \n";
foreach ($novaGal as $g) echo "    - $g\n";

if (!$go) { die("\n[pregled] Upisujem tek uz &go=1.\n"); }

if ($wrap) $P['products']=$arr; else $P=$arr;
$out = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
if ($out === false) { die("GRESKA: json_encode\n"); }
@copy($putP, $putP . '.bak-' . date('YmdHis'));
$tmp = $putP . '.tmp-' . getmypid();
if (file_put_contents($tmp,$out)===false || !rename($tmp,$putP)) { @unlink($tmp); die("GRESKA: upis\n"); }
@chmod($putP, 0644);
echo "\nOK: glavna vracena na komad, showroom u galeriji.\nGotovo.\n";
