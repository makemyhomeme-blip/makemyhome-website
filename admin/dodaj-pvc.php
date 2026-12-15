<?php
/**
 * Dopuna postojeceg PVC panela (SKU ES, "Ember Stone") u data/products.json:
 * dodaje opis + karakteristike (da radi kalkulator), prebacuje ga u kategoriju
 * 'pvc-paneli' i daje mu ime koje pokazuje da je reljef. Cijenu i sliku NE dira.
 * Dodaje i kategoriju 'pvc-paneli' u categories.json.
 * NE dira druge proizvode. Backup. ?dry=1 za pregled. Pristup: deploy token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');
$dry = isset($_GET['dry']);

$root = dirname(__DIR__);
$putP = $root . '/data/products.json';
$putC = $root . '/data/categories.json';

$P = json_decode(@file_get_contents($putP), true);
if (!is_array($P)) { die('GRESKA: ne mogu procitati products.json'); }
$wrapP = isset($P['products']);
$flat = $wrapP ? $P['products'] : $P;

// Opis: prави UTF-8, dvostruki navodnici za prave prelome reda (\r\n -> CRLF).
$opis = "PVC zidni panel sa izgledom prirodnog mermera i reljefnom, 3D teksturom koja se osjeti pod prstima — nije ravan kao obična folija, nego ima dubinu i hrapavost kao pravi kamen. Dezen Ember Stone: krem-sivi ton sa tamnim žilama i mineralnim mrljama daje luksuzan, mramorni zid.\r\n\r\nZa razliku od bambusa, PVC je 100% vodootporan i izuzetno lak za održavanje, pa je idealan za kupatila, kuhinjske zidove, tuš-kabine, recepcije i akcentne zidove.\r\n\r\nDimenzija 280×122 cm pokriva 3,42 m² po panelu — zid se prekrije za par ploča, bez fuga i bez majstora. Lijepi se ljepilom ili silikonom, siječe se testerom ili skalpelom.";

$polja = [
    'name'       => 'Ember Stone – PVC Reljef Panel',
    'category'   => 'pvc-paneli',
    'highlight'  => 'Mermerni izgled sa reljefnom 3D teksturom',
    'description'=> $opis,
    'features'   => [
        'Dimenzije: 280×122cm (3.42 m² po komadu)',
        'Materijal: PVC (nije bambus)',
        'Površina: reljefna 3D tekstura – efekat pravog kamena',
        'Dezen: Ember Stone – mermer/granit, krem-sivi sa tamnim žilama',
        'Vodootporan – idealan za kupatila i vlažne prostorije',
        'Otporan na vlagu i buđ',
        'Lako se čisti vlažnom krpom',
        'Montaža: lijepi se ljepilom/silikonom, siječe se testerom/skalpelom',
        'Bez podkonstrukcije – direktno na zid',
        'Šifra: ES',
    ],
    'idealFor'   => ['Kupatilo', 'Kuhinja', 'Tuš kabina', 'Recepcija', 'Dnevna soba', 'Akcentni zid'],
    'styleMatch' => ['Moderni', 'Luksuzni', 'Prirodni', 'Minimalistički'],
];

$found = -1;
foreach ($flat as $i => $p) {
    if (strtoupper(trim((string)($p['sku'] ?? ''))) === 'ES') { $found = $i; break; }
}

echo $dry ? "=== PREGLED (dry-run) ===\n" : "=== UPIS ===\n";
if ($found < 0) { echo "GRESKA: nema proizvoda sa SKU ES.\n"; exit; }
echo "Nadjen: ID " . ($flat[$found]['id'] ?? '?') . "  ime: " . ($flat[$found]['name'] ?? '') . "  kat: " . ($flat[$found]['category'] ?? '') . "\n";
echo "-> novo ime: " . $polja['name'] . "\n-> nova kat: " . $polja['category'] . "\n";
echo "-> opis duzina: " . mb_strlen($opis) . " znakova\n";
echo "-> cijena/slika (NE diram): " . ($flat[$found]['price'] ?? '') . " / " . ($flat[$found]['image'] ?? '') . "\n";

$C = json_decode(@file_get_contents($putC), true);
$wrapC = is_array($C) && isset($C['categories']);
$cats = $wrapC ? $C['categories'] : (is_array($C) ? $C : []);
$imaKat = false;
foreach ($cats as $c) if (($c['id'] ?? '') === 'pvc-paneli') $imaKat = true;
echo "Kategorija pvc-paneli: " . ($imaKat ? 'postoji' : 'dodajem') . "\n";

if ($dry) { echo "\n(dry-run gotov)\n"; exit; }

@copy($putP, $putP . '.bak-pvc-' . date('YmdHis'));
foreach ($polja as $k => $v) $flat[$found][$k] = $v;
if ($wrapP) $P['products'] = $flat; else $P = $flat;
$json = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
echo (@file_put_contents($putP . '.tmp', $json, LOCK_EX) !== false && @rename($putP . '.tmp', $putP))
    ? "products.json: UPISANO (opis: " . mb_strlen($opis) . " znakova)\n" : "products.json: GRESKA\n";

if (!$imaKat) {
    @copy($putC, $putC . '.bak-pvc-' . date('YmdHis'));
    $cats[] = ['id' => 'pvc-paneli', 'name' => 'PVC Paneli', 'icon' => 'fas fa-cubes',
               'description' => 'PVC paneli sa reljefnom teksturom i izgledom kamena', 'color' => '#9a8f80'];
    if ($wrapC) $C['categories'] = $cats; else $C = $cats;
    $jc = json_encode($C, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo (@file_put_contents($putC . '.tmp', $jc, LOCK_EX) !== false && @rename($putC . '.tmp', $putC))
        ? "categories.json: UPISANO\n" : "categories.json: GRESKA\n";
}
echo "\nGotovo.\n";
