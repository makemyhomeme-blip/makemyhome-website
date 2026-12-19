<?php
/**
 * Jednokratno: zamjena glavne slike proizvoda POLIURETANSKI KAMEN BIJELI (id 147).
 * Stara slika je bila fizicki zarotirana (bocno). Vlasnik je poslao ispravnu uspravnu
 * fotku; obradjena (auto-orient + web velicina 1050x1400) i stavljena u git.
 * Ova skripta povlaci novu verziju sa GitHub raw-a i upisuje je na server, sa backupom.
 * Slika NIJE u sync-listi (vlasnikova je), zato se mijenja ovako jednokratno. Token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');
$dry = isset($_GET['dry']);

$root   = dirname(__DIR__);
$rel    = 'images/products/product-1781092888-422.jpg';
$dest   = $root . '/' . $rel;
$rawUrl = 'https://raw.githubusercontent.com/makemyhomeme-blip/makemyhome-website/'
        . 'claude/build-product-website-6CvHG/' . $rel;

echo "Cilj: $dest\n";
echo "Izvor (GitHub raw): $rawUrl\n\n";

$ctx = stream_context_create(['http' => ['timeout' => 60, 'header' => "User-Agent: mmh-img-sync\r\n"]]);
$novo = @file_get_contents($rawUrl, false, $ctx);
if ($novo === false || strlen($novo) < 1000) {
    if (function_exists('curl_init')) {
        $ch = curl_init($rawUrl);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>true,
            CURLOPT_TIMEOUT=>60, CURLOPT_USERAGENT=>'mmh-img-sync']);
        $novo = curl_exec($ch);
        curl_close($ch);
    }
}
if ($novo === false || strlen($novo) < 1000) { die("GRESKA: ne mogu da povucem sliku sa GitHuba\n"); }
echo 'Nova slika: ' . strlen($novo) . " bajtova\n";
if (substr($novo, 0, 2) !== "\xFF\xD8") { die("GRESKA: povuceni fajl nije JPEG\n"); }

$staraVel = is_file($dest) ? filesize($dest) : 0;
echo "Stara slika na serveru: $staraVel bajtova\n";
$dim = @getimagesizefromstring($novo);
echo 'Dimenzije nove: ' . ($dim ? "{$dim[0]}x{$dim[1]}" : '?') . "\n\n";

if ($dry) { die("[dry-run] ne upisujem.\n"); }

if (is_file($dest)) {
    $bak = $dest . '.bak-' . date('YmdHis');
    @copy($dest, $bak);
    echo 'Backup stare: ' . basename($bak) . "\n";
}

$tmp = $dest . '.tmp-' . getmypid();
if (file_put_contents($tmp, $novo) === false) { die("GRESKA: upis nije uspio\n"); }
if (!rename($tmp, $dest)) { @unlink($tmp); die("GRESKA: rename nije uspio\n"); }
@chmod($dest, 0644);

clearstatcache();
echo 'OK: upisano ' . filesize($dest) . " bajtova u $rel\n";
echo "Gotovo.\n";
