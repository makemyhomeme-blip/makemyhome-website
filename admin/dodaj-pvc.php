<?php
/**
 * Dopuna teksta proizvoda u data/products.json (jednokratno, po SKU).
 * Trenutno: Caffe Oak (SKU MW318, bambus-drveni) — dodaje opis, karakteristike,
 * idealFor, styleMatch, highlight (kalkulator radi iz dimenzije u karakteristikama).
 * Cijenu, kategoriju, sliku i popust NE dira. Backup. ?dry=1 za pregled. Token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');
$dry = isset($_GET['dry']);

$root = dirname(__DIR__);
$putP = $root . '/data/products.json';
$P = json_decode(@file_get_contents($putP), true);
if (!is_array($P)) { die('GRESKA: products.json'); }
$wrapP = isset($P['products']);
$flat = $wrapP ? $P['products'] : $P;

$CILJ_SKU = 'MW318';

$opis = "Caffe Oak je topla kafeno-smeđa hrastova nijansa sa izraženom, prirodnom drvenom šarom — onakvom kakvu ima pravi hrast, sa jasnim godovima i mekim prelazima tonova.\r\n\r\nTamniji, kafeni podton daje zidu toplinu i karakter, a da ne zatvara prostor. Odlično se slaže sa svijetlim namještajem, bijelom stolarijom i zlatnim ili mesinganim detaljima — tada izgleda skupo i dovršeno.\r\n\r\nNajviše ga stavljamo u dnevne sobe, spavaće (iza kreveta) i na TV zidove, ali jednako dobro radi u kafićima, restoranima, recepcijama i hotelskim sobama gdje se traži topao, prirodan izgled.\r\n\r\n280×122 cm po panelu, pokriva 3,42 m². Za zid 3×2,6 m treba 3 panela. Lijepi se silikonom, siječe se skalpelom — bez podkonstrukcije i bez majstora.";

$polja = [
    'highlight'  => 'Topla kafeno-smeđa hrastova nijansa',
    'description'=> $opis,
    'features'   => [
        'Dimenzije: 280×122cm (3.42 m² po komadu)',
        'Debljina: 5mm',
        'Boja: topla kafeno-smeđa – hrastovi tonovi',
        'Šara: izražene drvene linije – karakteristična hrastova tekstura',
        'Površinska UV zaštita – ne blijedi na suncu',
        'Montaža: lijepi se silikonom, siječe se skalpelom',
        'Pogodan za zidove i plafone – dnevne sobe, spavaće sobe, kafići, restorani, hoteli, uredi',
        'Vodootporan – ne nabrekne i ne deformiše se od vode',
        'Otporan na buđ i vlagu – idealan za kupatila i vlažne prostorije',
        'Vatrootporan (klasa B1) – usporava širenje plamena',
        'Otporan na prljavštinu – lako se čisti vlažnom krpom',
        'Šifra: MW318',
    ],
    'idealFor'   => ['Dnevna soba', 'Spavaća soba', 'Hodnik', 'Restoran', 'Recepcija', 'Trpezarija', 'Apartman', 'Hotel'],
    'styleMatch' => ['Prirodni', 'Moderni', 'Skandinavski', 'Rustikalni'],
];

$found = -1;
foreach ($flat as $i => $p) {
    if (strtoupper(trim((string)($p['sku'] ?? ''))) === $CILJ_SKU) { $found = $i; break; }
}

echo $dry ? "=== PREGLED (dry-run) ===\n" : "=== UPIS ===\n";
if ($found < 0) { echo "GRESKA: nema proizvoda sa SKU $CILJ_SKU.\n"; exit; }
echo "Nadjen: ID " . ($flat[$found]['id'] ?? '?') . "  ime: " . ($flat[$found]['name'] ?? '') . "  kat: " . ($flat[$found]['category'] ?? '') . "\n";
echo "Cijena/slika/popust (NE diram): " . ($flat[$found]['price'] ?? '') . " / " . ($flat[$found]['image'] ?? '') . " / " . ($flat[$found]['discount'] ?? 0) . "%\n";
echo "Opis: " . mb_strlen($opis) . " znakova | karakteristika: " . count($polja['features']) . " | kalkulator: " . $polja['features'][0] . "\n";

if ($dry) { echo "\n(dry-run gotov)\n"; exit; }

@copy($putP, $putP . '.bak-caffe-' . date('YmdHis'));
foreach ($polja as $k => $v) $flat[$found][$k] = $v;
if ($wrapP) $P['products'] = $flat; else $P = $flat;
$json = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
echo (@file_put_contents($putP . '.tmp', $json, LOCK_EX) !== false && @rename($putP . '.tmp', $putP))
    ? "products.json: UPISANO\n" : "products.json: GRESKA\n";
echo "\nGotovo.\n";
