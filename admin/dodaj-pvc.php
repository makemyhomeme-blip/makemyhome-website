<?php
/**
 * Jednokratno: brise kesirani OG mozaik za bambus-paneli (i katalog) da se
 * regenerise sa novom logikom (dodat 'classic'/terrazzo u podtipove). Token.
 */
$token = (string) ($_GET['token'] ?? '');
if (!hash_equals('448c734d4aae2d7e5c37ae94b728f6fc6355d8ba', $token)) { http_response_code(403); die('403'); }
header('Content-Type: text/plain; charset=utf-8');

$root = dirname(__DIR__);
$fajlovi = [
    'images/og/kategorija-bambus-paneli.jpg',
    'images/og/katalog.jpg',
];
foreach ($fajlovi as $rel) {
    $put = $root . '/' . $rel;
    if (is_file($put)) {
        if (@unlink($put)) echo "Obrisano: $rel\n";
        else echo "NEUSPJELO brisanje: $rel\n";
    } else {
        echo "Ne postoji (ok): $rel\n";
    }
}
echo "\nGotovo — mozaik ce se napraviti nanovo pri sljedecem otvaranju kategorije.\n";
