<?php
/**
 * Jednokratno DODAVANJE PVC reljefnog panela u data/products.json + kategorije.
 *
 * Radi na SERVERU nad ZIVIM products.json i categories.json (izvor istine).
 * DODAJE proizvod po sifri ES ako ne postoji, i kategoriju 'pvc-paneli' ako ne
 * postoji. NE dira postojece. Pravi backup. ?dry=1 za pregled bez upisa.
 * Pristup: samo deploy token.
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
$flat = isset($P['products']) ? $P['products'] : $P;

// Postoji li vec sifra ES?
$imaES = false;
$maxId = 0;
foreach ($flat as $p) {
    if (strtoupper(trim((string)($p['sku'] ?? ''))) === 'ES') $imaES = true;
    $maxId = max($maxId, (int)($p['id'] ?? 0));
}

$opis = "PVC zidni panel sa izgledom prirodnog mermera i reljefnom, 3D teksturom koja se osjeti pod prstima — nije ravan kao obicna folija, nego ima dubinu i hrapavost kao pravi kamen. Krem-sivi ton sa tamnim zilama i mineralnim mrljama daje luksuzan, mramorni zid.\r\n\r\nZa razliku od bambusa, PVC je 100% vodootporan i izuzetno lak za odrzavanje, pa je idealan za kupatila, kuhinjske zidove, tus-kabine, recepcije i akcentne zidove.\r\n\r\nDimenzija 280×122 cm pokriva 3,42 m² po panelu — zid se prekrije za par ploca, bez fuga i bez majstora. Lijepi se ljepilom ili silikonom, sijece se testerom ili skalpelom.";

$novi = [
    'id'         => $maxId + 1,
    'name'       => 'PVC 3D Reljef Panel – Alpine',
    'category'   => 'pvc-paneli',
    'price'      => '',          // vlasnik upisuje (ili se posalje kasnije)
    'unit'       => 'kom',
    'highlight'  => 'Mermerni izgled sa reljefnom 3D teksturom',
    'description'=> $opis,
    'features'   => [
        'Dimenzije: 280×122cm (3.42 m² po komadu)',
        'Materijal: PVC (nije bambus)',
        'Povrsina: reljefna 3D tekstura – efekat pravog kamena',
        'Dezen: mermer/granit – krem-sivi sa tamnim zilama',
        'Vodootporan – idealan za kupatila i vlazne prostorije',
        'Otporan na vlagu i budj',
        'Lako se cisti vlaznom krpom',
        'Montaza: lijepi se ljepilom/silikonom, sijece se testerom/skalpelom',
        'Bez podkonstrukcije – direktno na zid',
        'Sifra: ES',
    ],
    'idealFor'   => ['Kupatilo', 'Kuhinja', 'Tus kabina', 'Recepcija', 'Dnevna soba', 'Akcentni zid'],
    'styleMatch' => ['Moderni', 'Luksuzni', 'Prirodni', 'Minimalisticki'],
    'image'      => 'images/products/pvc-reljef-alpine-es.jpg',
    'badge'      => null,
    'inStock'    => true,
    'featured'   => false,
    'sku'        => 'ES',
    'discount'   => 0,
    'gallery'    => ['images/products/pvc-reljef-alpine-es-2.jpg'],
];
// Pretvori \uXXXX escape iz PHP single-quote stringova u prave znakove.
$decode = function ($v) use (&$decode) {
    if (is_string($v)) return json_decode('"' . str_replace('"', '\"', $v) . '"');
    if (is_array($v)) return array_map($decode, $v);
    return $v;
};
$novi = $decode($novi);
$opis = $novi['description'];

// ---- Kategorija 'pvc-paneli' u categories.json ----
$C = json_decode(@file_get_contents($putC), true);
$catWrap = is_array($C) && isset($C['categories']);
$cats = $catWrap ? $C['categories'] : (is_array($C) ? $C : []);
$imaKat = false;
foreach ($cats as $c) { if (($c['id'] ?? '') === 'pvc-paneli') $imaKat = true; }
$novaKat = [
    'id'          => 'pvc-paneli',
    'name'        => 'PVC Paneli',
    'icon'        => 'fas fa-cubes',
    'description' => 'PVC paneli sa reljefnom teksturom i izgledom kamena',
    'color'       => '#9a8f80',
];

echo $dry ? "=== PREGLED (dry-run, NISTA se ne upisuje) ===\n" : "=== UPIS ===\n";
echo "Proizvod ES vec postoji: " . ($imaES ? 'DA (preskacem)' : 'NE -> dodajem ID ' . ($maxId + 1)) . "\n";
echo "Kategorija pvc-paneli postoji: " . ($imaKat ? 'DA (preskacem)' : 'NE -> dodajem') . "\n";
echo "Naziv: " . $novi['name'] . "\n";
echo "Kalkulator (dim feature): " . $novi['features'][0] . "\n";

if ($dry) { echo "\n(dry-run gotov)\n"; exit; }

// Upis proizvoda
if (!$imaES) {
    @copy($putP, $putP . '.bak-pvc-' . date('YmdHis'));
    $flat[] = $novi;
    if (isset($P['products'])) $P['products'] = $flat; else $P = $flat;
    $json = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if (@file_put_contents($putP . '.tmp', $json, LOCK_EX) !== false && @rename($putP . '.tmp', $putP)) {
        echo "products.json: UPISANO\n";
    } else { echo "products.json: GRESKA PRI UPISU\n"; }
}
// Upis kategorije
if (!$imaKat) {
    @copy($putC, $putC . '.bak-pvc-' . date('YmdHis'));
    $cats[] = $novaKat;
    if ($catWrap) $C['categories'] = $cats; else $C = $cats;
    $jsonC = json_encode($C, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if (@file_put_contents($putC . '.tmp', $jsonC, LOCK_EX) !== false && @rename($putC . '.tmp', $putC)) {
        echo "categories.json: UPISANO\n";
    } else { echo "categories.json: GRESKA PRI UPISU\n"; }
}
echo "\nGotovo. Pokreni sitemap regeneraciju preko sync-a ako treba.\n";
