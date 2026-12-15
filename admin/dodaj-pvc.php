<?php
/**
 * Vraca proizvod SKU ES ("Ember Stone") u kategoriju 'bambus-mermerni'
 * (opis, karakteristike, ime i kalkulator ostaju) i UKLANJA kategoriju
 * 'pvc-paneli' iz categories.json. Cijenu i sliku NE dira.
 * Backup. ?dry=1 za pregled. Pristup: deploy token.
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

$found = -1;
foreach ($flat as $i => $p) {
    if (strtoupper(trim((string)($p['sku'] ?? ''))) === 'ES') { $found = $i; break; }
}

echo $dry ? "=== PREGLED (dry-run) ===\n" : "=== UPIS ===\n";
if ($found < 0) { echo "GRESKA: nema proizvoda sa SKU ES.\n"; exit; }
echo "Nadjen: ID " . ($flat[$found]['id'] ?? '?') . "  ime: " . ($flat[$found]['name'] ?? '') . "\n";
echo "Kategorija sada: " . ($flat[$found]['category'] ?? '') . "  ->  bambus-mermerni\n";
echo "Opis/karakteristike/cijena/slika: NE diram\n";

// Ima li jos pvc-paneli u categories.json?
$C = json_decode(@file_get_contents($putC), true);
$wrapC = is_array($C) && isset($C['categories']);
$cats = $wrapC ? $C['categories'] : (is_array($C) ? $C : []);
$imaKat = false;
foreach ($cats as $c) if (($c['id'] ?? '') === 'pvc-paneli') $imaKat = true;
echo "Kategorija pvc-paneli u bazi: " . ($imaKat ? 'postoji -> brisem' : 'vec je nema') . "\n";

if ($dry) { echo "\n(dry-run gotov)\n"; exit; }

// Vrati kategoriju proizvoda
@copy($putP, $putP . '.bak-pvc-' . date('YmdHis'));
$flat[$found]['category'] = 'bambus-mermerni';
if ($wrapP) $P['products'] = $flat; else $P = $flat;
$json = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
echo (@file_put_contents($putP . '.tmp', $json, LOCK_EX) !== false && @rename($putP . '.tmp', $putP))
    ? "products.json: UPISANO (kategorija -> bambus-mermerni)\n" : "products.json: GRESKA\n";

// Ukloni pvc-paneli iz categories.json
if ($imaKat) {
    @copy($putC, $putC . '.bak-pvc-' . date('YmdHis'));
    $cats = array_values(array_filter($cats, fn($c) => ($c['id'] ?? '') !== 'pvc-paneli'));
    if ($wrapC) $C['categories'] = $cats; else $C = $cats;
    $jc = json_encode($C, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo (@file_put_contents($putC . '.tmp', $jc, LOCK_EX) !== false && @rename($putC . '.tmp', $putC))
        ? "categories.json: pvc-paneli UKLONJENA\n" : "categories.json: GRESKA\n";
}
echo "\nGotovo.\n";
