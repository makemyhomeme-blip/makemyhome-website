<?php
/**
 * Dopuna postojeceg PVC panela (SKU ES, "Ember Stone") u data/products.json:
 * dodaje opis + karakteristike (da radi kalkulator), prebacuje ga u kategoriju
 * 'pvc-paneli' i daje mu ime koje pokazuje da je reljef. Cijenu i sliku NE dira
 * (vlasnik ih je vec postavio). Dodaje i kategoriju 'pvc-paneli' u categories.json.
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

// Dekoder \uXXXX -> pravi znak
$decode = function ($v) use (&$decode) {
    if (is_string($v)) return json_decode('"' . str_replace('"', '\"', $v) . '"');
    if (is_array($v)) return array_map($decode, $v);
    return $v;
};

$opis = $decode("PVC zidni panel sa izgledom prirodnog mermera i reljefnom, 3D teksturom koja se osjeti pod prstima — nije ravan kao obicna folija, nego ima dubinu i hrapavost kao pravi kamen. Dezen Ember Stone: krem-sivi ton sa tamnim zilama i mineralnim mrljama daje luksuzan, mramorni zid.\r\n\r\nZa razliku od bambusa, PVC je 100% vodootporan i izuzetno lak za odrzavanje, pa je idealan za kupatila, kuhinjske zidove, tus-kabine, recepcije i akcentne zidove.\r\n\r\nDimenzija 280×122 cm pokriva 3,42 m² po panelu — zid se prekrije za par ploca, bez fuga i bez majstora. Lijepi se ljepilom ili silikonom, sijece se testerom ili skalpelom.");

$polja = $decode([
    'name'       => 'Ember Stone – PVC Reljef Panel',
    'category'   => 'pvc-paneli',
    'highlight'  => 'Mermerni izgled sa reljefnom 3D teksturom',
    'description'=> '__OPIS__',
    'features'   => [
        'Dimenzije: 280×122cm (3.42 m² po komadu)',
        'Materijal: PVC (nije bambus)',
        'Povrsina: reljefna 3D tekstura – efekat pravog kamena',
        'Dezen: Ember Stone – mermer/granit, krem-sivi sa tamnim zilama',
        'Vodootporan – idealan za kupatila i vlazne prostorije',
        'Otporan na vlagu i budj',
        'Lako se cisti vlaznom krpom',
        'Montaza: lijepi se ljepilom/silikonom, sijece se testerom/skalpelom',
        'Bez podkonstrukcije – direktno na zid',
        'Sifra: ES',
    ],
    'idealFor'   => ['Kupatilo', 'Kuhinja', 'Tus kabina', 'Recepcija', 'Dnevna soba', 'Akcentni zid'],
    'styleMatch' => ['Moderni', 'Luksuzni', 'Prirodni', 'Minimalisticki'],
]);
$polja['description'] = $opis;

// Nadji proizvod po SKU ES
$found = -1;
foreach ($flat as $i => $p) {
    if (strtoupper(trim((string)($p['sku'] ?? ''))) === 'ES') { $found = $i; break; }
}

echo $dry ? "=== PREGLED (dry-run) ===\n" : "=== UPIS ===\n";
if ($found < 0) { echo "GRESKA: nema proizvoda sa SKU ES.\n"; exit; }
echo "Nadjen: ID " . ($flat[$found]['id'] ?? '?') . "  trenutno ime: " . ($flat[$found]['name'] ?? '') . "  kat: " . ($flat[$found]['category'] ?? '') . "\n";
echo "-> novo ime: " . $polja['name'] . "\n";
echo "-> nova kat: " . $polja['category'] . "\n";
echo "-> cijena (NE diram): " . ($flat[$found]['price'] ?? '') . "  slika (NE diram): " . ($flat[$found]['image'] ?? '') . "\n";
echo "-> kalkulator feature: " . $polja['features'][0] . "\n";

// Kategorija pvc-paneli
$C = json_decode(@file_get_contents($putC), true);
$wrapC = is_array($C) && isset($C['categories']);
$cats = $wrapC ? $C['categories'] : (is_array($C) ? $C : []);
$imaKat = false;
foreach ($cats as $c) if (($c['id'] ?? '') === 'pvc-paneli') $imaKat = true;
echo "Kategorija pvc-paneli: " . ($imaKat ? 'postoji' : 'dodajem') . "\n";

if ($dry) { echo "\n(dry-run gotov)\n"; exit; }

// Upis proizvoda
@copy($putP, $putP . '.bak-pvc-' . date('YmdHis'));
foreach ($polja as $k => $v) $flat[$found][$k] = $v;
if ($wrapP) $P['products'] = $flat; else $P = $flat;
$json = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
echo (@file_put_contents($putP . '.tmp', $json, LOCK_EX) !== false && @rename($putP . '.tmp', $putP))
    ? "products.json: UPISANO\n" : "products.json: GRESKA\n";

// Upis kategorije
if (!$imaKat) {
    @copy($putC, $putC . '.bak-pvc-' . date('YmdHis'));
    $cats[] = $decode([
        'id' => 'pvc-paneli', 'name' => 'PVC Paneli', 'icon' => 'fas fa-cubes',
        'description' => 'PVC paneli sa reljefnom teksturom i izgledom kamena', 'color' => '#9a8f80',
    ]);
    if ($wrapC) $C['categories'] = $cats; else $C = $cats;
    $jc = json_encode($C, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo (@file_put_contents($putC . '.tmp', $jc, LOCK_EX) !== false && @rename($putC . '.tmp', $putC))
        ? "categories.json: UPISANO\n" : "categories.json: GRESKA\n";
}
echo "\nGotovo.\n";
