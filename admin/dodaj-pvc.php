<?php
/**
 * Jednokratno: zamjena slika proizvoda POLIURETANSKI KAMEN BIJELI (id 147) koje su
 * bile zarotirane. Vlasnik je poslao ispravnu uspravnu fotku; obradjena (auto-orient
 * + web velicina) i stavljena u git. Skripta povlaci te slike sa GitHub raw-a i
 * upisuje ih na server, sa backupom. Slike NISU u sync-listi (vlasnikove su),
 * zato se mijenjaju ovako jednokratno. Token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');
$dry = isset($_GET['dry']);

$root = dirname(__DIR__);
$rawBase = 'https://raw.githubusercontent.com/makemyhomeme-blip/makemyhome-website/'
         . 'claude/build-product-website-6CvHG/';

$fajlovi = [
    'images/products/product-1781092888-422.jpg',   // glavna (showroom, uspravno)
    'images/products/gallery-147-1797681321-485.jpg', // galerija (ista showroom, uspravno)
];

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

foreach ($fajlovi as $rel) {
    echo "=== $rel ===\n";
    $dest = $root . '/' . $rel;
    $novo = povuci($rawBase . $rel);
    if ($novo === false || strlen($novo) < 1000) { echo "  GRESKA: ne mogu povuci sa GitHuba\n\n"; continue; }
    if (substr($novo, 0, 2) !== "\xFF\xD8") { echo "  GRESKA: nije JPEG\n\n"; continue; }
    $dim = @getimagesizefromstring($novo);
    $stara = is_file($dest) ? filesize($dest) : 0;
    echo '  Nova: ' . strlen($novo) . 'b  ' . ($dim ? "{$dim[0]}x{$dim[1]}" : '?') . "  | stara: {$stara}b\n";
    if ($dry) { echo "  [dry-run]\n\n"; continue; }
    if (is_file($dest)) { @copy($dest, $dest . '.bak-' . date('YmdHis')); }
    $tmp = $dest . '.tmp-' . getmypid();
    if (file_put_contents($tmp, $novo) === false || !rename($tmp, $dest)) { @unlink($tmp); echo "  GRESKA: upis\n\n"; continue; }
    @chmod($dest, 0644);
    clearstatcache();
    echo '  OK: upisano ' . filesize($dest) . "b\n\n";
}
echo "Gotovo.\n";
