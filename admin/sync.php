<?php
/**
 * Make My Home – File sync from GitHub
 * Web:  /admin/sync.php?key=mkhsync-b60a44e3cf  (requires admin session)
 * CLI:  php sync.php
 *
 * PRIVATAN REPO: ako na serveru postoji fajl /home/<nalog>/.mmh-github-token
 * (van public_html, van repoa) sa GitHub tokenom (fine-grained PAT, Contents:read),
 * sync povlaci fajlove preko GitHub API-ja sa tim tokenom — pa repo moze biti
 * PRIVATAN. Ako tog fajla nema, radi po starom (javni raw) — za javni repo.
 */
// OPcache reset — mora biti na vrhu da bi novi fajlovi odmah bili aktivni
if (function_exists('opcache_reset')) opcache_reset();

$isCli = (php_sapi_name() === 'cli');

// Tajni token za automatski deploy BEZ prijave. Radi preko weba na portu 443
// (makemyhome.me), koji nikad nije blokiran — za razliku od cPanela, koji zna
// da bane IP pa se admin lozinka ne moze procitati da bi se sync pokrenuo.
// Bezbjednost: token samo POVLACI vec komitovan kod sa FIKSNOG repo-a i grane
// (dolje $repo/$branch); ne moze ubaciti proizvoljan sadrzaj niti izvrsiti kod.
define('MMH_DEPLOY_TOKEN', '448c734d4aae2d7e5c37ae94b728f6fc6355d8ba');

if (!$isCli) {
    $token   = (string)($_GET['token'] ?? $_POST['token'] ?? '');
    $tokenOk = ($token !== '' && hash_equals(MMH_DEPLOY_TOKEN, $token));
    if (!$tokenOk) {
        require_once __DIR__ . '/sesija.php';
        if (empty($_SESSION['admin_logged'])) {
            http_response_code(403);
            die('Pristup odbijen – mora si prijavljen kao admin.');
        }
        if (($_GET['key'] ?? '') !== 'mkhsync-b60a44e3cf') {
            die('Pogre&scaron;an klju&ccaron;. Dodaj ?key=mkhsync-b60a44e3cf u URL.');
        }
    }
}

$branch = 'claude/build-product-website-6CvHG';
$repo   = 'makemyhomeme-blip/makemyhome-website';
$root   = dirname(__DIR__);

// --- GitHub token za PRIVATAN repo (cita se SA SERVERA, van repoa) --------
$ghToken = '';
foreach ([
    dirname(dirname($root)) . '/.mmh-github-token',  // /home/<nalog>/.mmh-github-token
    dirname($root) . '/.mmh-github-token',
    $root . '/.mmh-github-token',
] as $tf) {
    if (@is_file($tf)) { $t = trim((string)@file_get_contents($tf)); if ($t !== '') { $ghToken = $t; break; } }
}
$GLOBALS['MMH_GH_TOKEN'] = $ghToken;
$useApi = ($ghToken !== '');

// --- Preuzimanje po SHA-u commita ---------------------------------------
// raw.githubusercontent.com se posluzuje preko CDN-a koji kesira po cvorovima.
// Adresa sa SHA-om commita je jedinstvena za svaku izmjenu, pa CDN nema sta da
// vrati iz kesa. Ako API ne odgovori, vracamo se na ime grane (staro ponasanje).
$sha = null;
$apiOdgovor = fetchUrl("https://api.github.com/repos/{$repo}/commits/"
                       . rawurlencode($branch) . '?per_page=1');
if ($apiOdgovor !== false) {
    $j = json_decode($apiOdgovor, true);
    if (!empty($j['sha']) && preg_match('/^[0-9a-f]{40}$/', $j['sha'])) $sha = $j['sha'];
}
$ref = $sha ?: $branch;
if ($useApi) {
    // GitHub API contents endpoint — radi i za PRIVATNE repoe (uz token).
    $base = "https://api.github.com/repos/{$repo}/contents";   // + '/<path>' + '?ref=<ref>'
} else {
    $base = $sha ? "https://raw.githubusercontent.com/{$repo}/{$sha}"
                 : "https://raw.githubusercontent.com/{$repo}/{$branch}";
}
$sync_izvor = ($useApi ? 'API (privatni repo) · ' : '')
            . ($sha ? ('commit ' . substr($sha, 0, 7)) : ('grana ' . $branch . ' (API nedostupan)'));

/** Dodaj ?ref kad se povlaci preko API-ja (contents endpoint). */
function mmhRef(string $url, bool $useApi, string $ref): string {
    if (!$useApi) return $url;
    return $url . (strpos($url, '?') === false ? '?' : '&') . 'ref=' . rawurlencode($ref);
}

// --- Spisak fajlova ------------------------------------------------------
$listaPut = __DIR__ . '/sync-lista.php';
$svjezaLista = fetchUrl(mmhRef($base . '/admin/sync-lista.php', $useApi, $ref));
if ($svjezaLista !== false && strpos($svjezaLista, 'return function') !== false) {
    file_put_contents($listaPut, $svjezaLista);
    if (function_exists('opcache_invalidate')) opcache_invalidate($listaPut, true);
}
if (!is_file($listaPut)) {
    die('Nema admin/sync-lista.php, a ni sa GitHuba se ne moze skinuti. Sync prekinut.');
}
$dajListu = require $listaPut;
$files = $dajListu($base, $root, __DIR__);
if ($useApi) {
    foreach ($files as $d => $u) { $files[$d] = mmhRef($u, true, $ref); }
}


/** Fetch a URL using best available method. Dodaje GitHub auth kad token postoji. */
function fetchUrl(string $url): string|false {
    $tok = (string)($GLOBALS['MMH_GH_TOKEN'] ?? '');
    $zaglavlja = ['Cache-Control: no-cache', 'Pragma: no-cache', 'User-Agent: MakeMyHome-Sync/1.0'];
    if ($tok !== '') {
        $zaglavlja[] = 'Authorization: Bearer ' . $tok;
        // Sadrzaj fajla preko API-ja -> trazimo SIROVE bajtove (ne JSON).
        if (strpos($url, '/contents/') !== false) $zaglavlja[] = 'Accept: application/vnd.github.raw';
    }

    // Method 1: PHP curl extension
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $zaglavlja,
            CURLOPT_USERAGENT      => 'MakeMyHome-Sync/1.0',
        ]);
        $data = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($data !== false && $code === 200 && strlen($data) > 5) return $data;
    }
    // Method 2: exec curl binary (-f = fail on HTTP >= 400, ne snimaj error stranice)
    if (function_exists('exec')) {
        $hdr = '';
        foreach ($zaglavlja as $h) $hdr .= ' -H ' . escapeshellarg($h);
        $out = []; $ret = 0;
        exec("curl -fsSL --max-time 30 -A 'MakeMyHome-Sync/1.0'" . $hdr . ' ' . escapeshellarg($url) . " 2>/dev/null", $out, $ret);
        if ($ret === 0 && !empty($out)) {
            $data = implode("\n", $out);
            if (strlen($data) > 5 && trim($data) !== '404: Not Found') return $data;
        }
    }
    // Method 3: file_get_contents (needs allow_url_fopen=On)
    if (ini_get('allow_url_fopen')) {
        $ctx  = stream_context_create(['http' => ['timeout' => 30, 'header' => implode("\r\n", $zaglavlja) . "\r\n"]]);
        $data = @file_get_contents($url, false, $ctx);
        if ($data !== false && strlen($data) > 5) return $data;
    }
    return false;
}

if ($isCli) {
    echo "=== Make My Home – Sync fajlova (CLI) ===\n";
    echo "Izvor: {$sync_izvor}\n\n";
} else {
    echo '<pre style="font-family:monospace;font-size:14px;padding:20px;background:#111;color:#eee;min-height:100vh;">';
    echo "=== Make My Home &ndash; Sync fajlova ===\n";
    echo "Izvor: " . htmlspecialchars($sync_izvor) . "\n\n";
}

$allOk = true;
foreach ($files as $dest => $url) {
    $label   = str_replace($root . '/', '', $dest);
    $padded  = str_pad("Preuzimam: $label", 45);
    if ($isCli) echo $padded . " ... ";
    else        echo $padded . " ... ";
    flush();

    $content = fetchUrl($url);
    if ($content === false) {
        $msg = "GREŠKA – nije moguće preuzeti fajl.";
        echo $isCli ? "$msg\n" : "<span style='color:#e74c3c;'>$msg</span>\n";
        $allOk = false;
    } elseif (is_file($dest) && file_get_contents($dest) === $content) {
        $msg = "nepromijenjeno (" . round(strlen($content) / 1024, 1) . " KB)";
        echo $isCli ? "$msg\n" : "<span style='color:#7f8c8d;'>$msg</span>\n";
    } else {
        @mkdir(dirname($dest), 0755, true);
        $bytes = file_put_contents($dest, $content);
        if ($bytes !== false && function_exists('opcache_invalidate')) opcache_invalidate($dest, true);
        if ($bytes === false) {
            $msg = "GREŠKA – nije moguće pisati na disk.";
            echo $isCli ? "$msg\n" : "<span style='color:#e74c3c;'>$msg</span>\n";
            $allOk = false;
        } else {
            $msg = "OK (" . round($bytes / 1024, 1) . " KB)";
            echo $isCli ? "$msg\n" : "<span style='color:#2ecc71;'>$msg</span>\n";
        }
    }
    if (!$isCli) ob_flush();
}

echo "\n";
if ($allOk) {
    $msg = "Sve ažurirano! Svi fajlovi su sinhronizovani.";
    echo $isCli ? "$msg\n" : "<span style='color:#c9a86c;font-weight:bold;'>$msg</span>\n";
} else {
    $msg = "Neke stavke NISU ažurirane. Provjeri greške iznad.";
    echo $isCli ? "$msg\n" : "<span style='color:#e74c3c;'>$msg</span>\n";
}

// --- Regeneracija statickog sitemap.xml ----------------------------------
$sitemapPhp = $root . '/sitemap.php';
if (is_file($sitemapPhp)) {
    if (!defined('MMH_SITEMAP_LIB')) define('MMH_SITEMAP_LIB', 1);
    require $sitemapPhp;
    if (function_exists('mmhSitemapUpisiStaticki')) {
        $smPromjena = mmhSitemapUpisiStaticki();
        $msg = 'sitemap.xml: ' . ($smPromjena ? 'regenerisan' : 'nepromijenjen');
        echo $isCli ? "$msg\n" : "<span style='color:#7f8c8d;'>$msg</span>\n";
    }
}

if (!$isCli) {
    echo "\n<a href='../' style='color:#c9a86c;'>&rarr; Otvori sajt</a>  ";
    echo "<a href='dashboard.php' style='color:#c9a86c;margin-left:20px;'>&rarr; Admin panel</a>\n";
    echo '</pre>';
}
