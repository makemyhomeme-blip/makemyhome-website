<?php
/**
 * Jednokratno (id 147 POLIURETANSKI KAMEN BIJELI):
 *  1) povlaci novu glavnu sliku (showroom, uspravno) sa GitHub raw-a -> server,
 *     pod NOVIM imenom (pu-bijeli-glavna.jpg) da razbije browser-kes stare putanje;
 *  2) u products.json: postavlja image na novu sliku i uklanja zarotiranu kopiju
 *     iz galerije (gallery-147-1797681321-485.jpg). Backup i products.json i slike.
 * products.json NIJE u sync-listi, pa ga mijenjamo ovdje. ?dry=1 za pregled. Token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');
$dry = isset($_GET['dry']);

$root = dirname(__DIR__);
$rawBase = 'https://raw.githubusercontent.com/makemyhomeme-blip/makemyhome-website/'
         . 'claude/build-product-website-6CvHG/';

$novaSlika   = 'images/products/pu-bijeli-glavna.jpg';         // nova glavna
$izbaciIzGal = 'images/products/gallery-147-1797681321-485.jpg'; // zarotirana kopija (ukloni)

function povuci($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 60, 'header' => "User-Agent: mmh-img-sync\r\n"]]);
    $d = @file_get_contents($url, false, $ctx);
    if (($d === false || strlen($d) < 1000) && function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>true,
            CURLOPT_TIMEOUT=>60, CURLOPT_USERAGENT=>'mmh-img-sync']);
        $d = curl_exec($ch); curl_close($ch);
    }
    return $d;
}

/* --- 1) povuci novu sliku --- */
echo "=== slika: $novaSlika ===\n";
$dest = $root . '/' . $novaSlika;
$novo = povuci($rawBase . $novaSlika);
if ($novo === false || strlen($novo) < 1000 || substr($novo,0,2) !== "\xFF\xD8") { die("GRESKA: ne mogu povuci novu sliku\n"); }
$dim = @getimagesizefromstring($novo);
echo '  Nova: ' . strlen($novo) . 'b  ' . ($dim ? "{$dim[0]}x{$dim[1]}" : '?') . "\n";
if (!$dry) {
    if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0755, true);
    $tmp = $dest . '.tmp-' . getmypid();
    if (file_put_contents($tmp, $novo) === false || !rename($tmp, $dest)) { @unlink($tmp); die("  GRESKA: upis slike\n"); }
    @chmod($dest, 0644);
    echo "  OK slika upisana\n";
}

/* --- 2) products.json --- */
echo "\n=== products.json (id 147) ===\n";
$putP = $root . '/data/products.json';
$raw = @file_get_contents($putP);
$P = json_decode($raw, true);
if (!is_array($P)) { die("GRESKA: products.json nije validan\n"); }
$wrap = isset($P['products']);
$arr  = $wrap ? $P['products'] : $P;

$i = -1;
foreach ($arr as $k => $p) { if ((int)($p['id'] ?? 0) === 147) { $i = $k; break; } }
if ($i < 0) { die("GRESKA: nema proizvoda id 147\n"); }

echo "  Stara image: " . ($arr[$i]['image'] ?? '') . "\n";
$gal = array_values($arr[$i]['gallery'] ?? []);
echo "  Galerija prije: " . count($gal) . " slika\n";

// postavi novu glavnu
$arr[$i]['image'] = $novaSlika;
// ukloni zarotiranu kopiju iz galerije (ako je ima)
$novaGal = array_values(array_filter($gal, fn($g) => trim((string)$g) !== $izbaciIzGal));
$arr[$i]['gallery'] = $novaGal;

echo "  Nova image: $novaSlika\n";
echo "  Galerija poslije: " . count($novaGal) . " slika" . (count($novaGal) < count($gal) ? "  (uklonjena zarotirana kopija)" : "  (nije nadjena za uklanjanje)") . "\n";

if ($dry) { die("\n[dry-run] ne upisujem products.json\n"); }

if ($wrap) { $P['products'] = $arr; } else { $P = $arr; }
$out = json_encode($P, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
if ($out === false) { die("GRESKA: json_encode\n"); }

@copy($putP, $putP . '.bak-' . date('YmdHis'));
$tmp = $putP . '.tmp-' . getmypid();
if (file_put_contents($tmp, $out) === false || !rename($tmp, $putP)) { @unlink($tmp); die("GRESKA: upis products.json\n"); }
@chmod($putP, 0644);
echo "  OK products.json upisan (" . strlen($out) . "b)\n";
echo "\nGotovo.\n";
