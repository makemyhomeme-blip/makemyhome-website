<?php
/**
 * Spisak fajlova koje sync povlaci sa GitHuba.
 *
 * Zasto je izdvojen iz sync.php:
 * sync.php gradi spisak na pocetku izvrsavanja, a sebe prepisuje tek u toku
 * rada. Kad se doda nov fajl, prvi sync jos uvijek radi po STAROM spisku —
 * ne povuce novi fajl, a povuce product.php koji ga trazi. Rezultat je 500
 * na cijelom sajtu dok se sync ne pokrene drugi put. Tako se 11.08.2026
 * desilo kad je dodat php/dimenzije.php.
 *
 * Sada sync.php prvo svjeze skine OVAJ fajl pa tek onda cita spisak, pa je
 * jedan prolaz uvijek dovoljan.
 */
return function (string $base, string $root, string $adminDir): array {
    return [
    // ---- ZAVISNOSTI IDU PRVE ----
    //
    // Ovi fajlovi se traze na vrhu stranica (require_once). Ranije su stajali
    // na 27-31. mjestu u spisku, a pocetna.php na 3. i product.php na 23. —
    // dakle stranica se upisivala PRIJE fajla bez kojeg ne radi. Kad god se
    // doda nov zavisni fajl, postojao je prozor u kom stranica stoji na
    // serveru a fajl jos nije, i tada server vraca 500.
    //
    // U dnevniku servera to se vidi kao fatalna greska 4. avgusta
    // (inc/slug-match.php), 11. avgusta (php/dimenzije.php) i 14. avgusta
    // (php/kalkulator.php). Google sajtu koji vraca 500 smanjuje citanje.
    //
    // Zato zavisnosti idu prve. Novi fajl u php/ se OBAVEZNO dodaje ovdje,
    // ne nize. Pravilo G14 to provjerava.
    $root . '/php/slug.php'       => $base . '/php/slug.php',
    $root . '/php/kalkulator.php' => $base . '/php/kalkulator.php',
    $root . '/php/dimenzije.php'  => $base . '/php/dimenzije.php',
    $root . '/php/kombinacije.php' => $base . '/php/kombinacije.php',
    $root . '/php/slug-match.php' => $base . '/php/slug-match.php',
    $root . '/php/contact.php'    => $base . '/php/contact.php',
    $root . '/php/order.php' => $base . '/php/order.php',
    $root . '/php/og-mozaik.php' => $base . '/php/og-mozaik.php',
    $root . '/php/lastmod.php' => $base . '/php/lastmod.php',
    // Brojač pregleda proizvoda — product.php ga trazi (zasticeno), pa ide medju
    // zavisnosti. Sami podaci (data/pregledi.json) se NE sinhronizuju.
    $root . '/php/pregledi.php' => $base . '/php/pregledi.php',
    // Beacon za posjete statičnim stranicama (početna/blog) — zove ga
    // analytics-events.js iz browsera. Puni isti data/pregledi.json.
    $root . '/php/pregled-beacon.php' => $base . '/php/pregled-beacon.php',
    // HTML stranice
    $root . '/404.html'         => $base . '/404.html',
    $root . '/index.html'       => $base . '/index.html',
        $root . '/pocetna.php'      => $base . '/pocetna.php',
    $root . '/product.html'     => $base . '/product.html',
    $root . '/products.html'    => $base . '/products.html',
    $root . '/about.html'       => $base . '/about.html',
    $root . '/contact.html'     => $base . '/contact.html',
    $root . '/korpa.html'       => $base . '/korpa.html',
    $root . '/checkout.html'    => $base . '/checkout.html',
    $root . '/hvala.html'       => $base . '/hvala.html',
    $root . '/faq.html'         => $base . '/faq.html',
    $root . '/montaza.html'     => $base . '/montaza.html',
    $root . '/decor-box.php'    => $base . '/decor-box.php',
    $root . '/privatnost.html'  => $base . '/privatnost.html',
    $root . '/uslovi.html'      => $base . '/uslovi.html',
    $root . '/reklamacije.html' => $base . '/reklamacije.html',
    $root . '/paneli-za-kupatilo.html' => $base . '/paneli-za-kupatilo.html',
    $root . '/tv-zid.html' => $base . '/tv-zid.html',
    $root . '/akusticni-paneli-kancelarija.html' => $base . '/akusticni-paneli-kancelarija.html',
    $root . '/spc-ili-laminat.html' => $base . '/spc-ili-laminat.html',
    $root . '/dostava-crna-gora.html' => $base . '/dostava-crna-gora.html',
    // Blog
    $root . '/blog.html' => $base . '/blog.html',
    $root . '/dekorativni-zidni-paneli-vodic.html' => $base . '/dekorativni-zidni-paneli-vodic.html',
    $root . '/kako-izabrati-panele-po-prostoriji.html' => $base . '/kako-izabrati-panele-po-prostoriji.html',
    $root . '/pu-kamen-izgled-kamena.html' => $base . '/pu-kamen-izgled-kamena.html',
    $root . '/koliko-kostaju-zidni-paneli.html' => $base . '/koliko-kostaju-zidni-paneli.html',
    $root . '/zidne-obloge-podgorica.html' => $base . '/zidne-obloge-podgorica.html',
    $root . '/3d-letvice-montaza-cijena.html' => $base . '/3d-letvice-montaza-cijena.html',
    $root . '/bambus-paneli-vrste-cijene.html' => $base . '/bambus-paneli-vrste-cijene.html',
    // PHP
    $root . '/product.php'      => $base . '/product.php',
    $root . '/products.php'     => $base . '/products.php',
    $root . '/cjenovnik.php'    => $base . '/cjenovnik.php',
    $root . '/inspiracija.php'  => $base . '/inspiracija.php',
    // Bez ovoga product.php puca sa fatalnom greskom — trazi ga na vrhu.
    // JS
    $root . '/js/cart.js'       => $base . '/js/cart.js',
    $root . '/js/products.js'   => $base . '/js/products.js',
    $root . '/js/main-v4.js'    => $base . '/js/main-v4.js',
    $root . '/js/analytics-events.js' => $base . '/js/analytics-events.js',
    // CSS
    $root . '/css/style-v6.css' => $base . '/css/style-v6.css',
    // css/fonts.css je spojen u style-v5.css — jedan blokirajuci zahtjev manje.
    // Fajl ostaje na serveru kao zaostatak, ali ga nijedna stranica ne trazi.
    // Images / favicon
    // Ikone: fontovi su sazeti sa 267 kB na 14 kB (samo 134 ikone koje sajt
        // stvarno koristi). Isto vazi i za CSS — all.min.css opisuje 1870 ikona
        // i tezak je 100 kB, a mmh-ikone.css samo onih 134, 22 kB. Pravi ga
        // alat/ikone.py iz koda, pa ne moze zastarjeti. Sync ih prenosi bajt
        // po bajt, kao i favicon.
        $root . '/fa/webfonts/fa-solid-900.woff2'  => $base . '/fa/webfonts/fa-solid-900.woff2',
        $root . '/fa/webfonts/fa-brands-400.woff2' => $base . '/fa/webfonts/fa-brands-400.woff2',
        $root . '/fa/css/mmh-ikone.css'              => $base . '/fa/css/mmh-ikone.css',
        // Tekstualni fontovi: "latin-ext" fajlovi su nosili ogroman opseg znakova
        // (fonetski, dodatni latinicni...) a sajtu trebaju samo ć č đ š ž.
        // Sazeti su na cio blok Latin Extended-A i B, da rade i buduca imena.
        $root . '/fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa25L7SUc.woff2' => $base . '/fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa25L7SUc.woff2',
        $root . '/fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2'    => $base . '/fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2',
        $root . '/fonts/nuFiD-vYSZviVYUb_rj3ij__anPXDTLYgFE_.woff2'    => $base . '/fonts/nuFiD-vYSZviVYUb_rj3ij__anPXDTLYgFE_.woff2',
        $root . '/fonts/nuFiD-vYSZviVYUb_rj3ij__anPXDTzYgA.woff2'      => $base . '/fonts/nuFiD-vYSZviVYUb_rj3ij__anPXDTzYgA.woff2',
        $root . '/images/favicon.ico'     => $base . '/images/favicon.ico',
    $root . '/images/favicon-512.png' => $base . '/images/favicon-512.png',
    // Slika koja se pokaze kad se link sajta podijeli na Instagramu, Facebooku
    // ili WhatsAppu. Ranije je tamo isla fotografija sobe sa pocetne, pa se
    // umjesto firme vidjela soba.
    $root . '/images/og-dijeljenje.jpg' => $base . '/images/og-dijeljenje.jpg',
    // Eksplicitne kombinacije panela (koje slike prikazuju vise proizvoda).
    $root . '/data/kombinacije.json' => $base . '/data/kombinacije.json',
    // Tekst za nove Flex Stone proizvode (dodaje ih admin/dodaj-flex.php).
    $root . '/data/flex-tekst.json' => $base . '/data/flex-tekst.json',
    $root . '/data/flex-slike.json' => $base . '/data/flex-slike.json',
    // Jedinstveni opisi za Flex Stone (primjenjuje admin/flex-opisi.php).
    $root . '/data/flex-opisi.json' => $base . '/data/flex-opisi.json',
    // Kombinacije panela (shop the look) — slike prostora sa dva panela + podaci.
    // Karte boja: dva PDF-a koja se preuzimaju sa Decor Box stranice, i dvije
    // slicice sastavljene od stvarnih dezena iz tih karata. Odjeljak na
    // decor-box.php se ispisuje samo ako PDF postoji na disku, pa PDF-ovi
    // moraju stici PRIJE nego sto se stranica otvori — zato stoje ovdje, iznad
    // ostalog, a ne na kraju spiska.
    $root . '/images/katalog-01-pregled.jpg' => $base . '/images/katalog-01-pregled.jpg',
    $root . '/images/katalog-02-pregled.jpg' => $base . '/images/katalog-02-pregled.jpg',
    $root . '/katalozi/karta-boja-01-mermer-tekstil-metal-make-my-home.pdf' => $base . '/katalozi/karta-boja-01-mermer-tekstil-metal-make-my-home.pdf',
    $root . '/katalozi/karta-boja-02-drveni-dezeni-make-my-home.pdf'        => $base . '/katalozi/karta-boja-02-drveni-dezeni-make-my-home.pdf',
    // Blog slike (zaglavlja clanaka)
    $root . '/images/blog/3d-letvice-1.jpg' => $base . '/images/blog/3d-letvice-1.jpg',
    $root . '/images/blog/akusticni-paneli-kancelarija.jpg' => $base . '/images/blog/akusticni-paneli-kancelarija.jpg',
    $root . '/images/blog/bambus-paneli-1.jpg' => $base . '/images/blog/bambus-paneli-1.jpg',
    $root . '/images/blog/cesta-pitanja.jpg' => $base . '/images/blog/cesta-pitanja.jpg',
    $root . '/images/blog/dekorativni-zidni-paneli-vodic.jpg' => $base . '/images/blog/dekorativni-zidni-paneli-vodic.jpg',
    $root . '/images/blog/dekorativni-zidni-paneli-vodic-1.jpg' => $base . '/images/blog/dekorativni-zidni-paneli-vodic-1.jpg',
    $root . '/images/blog/dekorativni-zidni-paneli-vodic-2.jpg' => $base . '/images/blog/dekorativni-zidni-paneli-vodic-2.jpg',
    $root . '/images/blog/dostava-crna-gora.jpg' => $base . '/images/blog/dostava-crna-gora.jpg',
    $root . '/images/blog/kako-izabrati-panele-po-prostoriji.jpg' => $base . '/images/blog/kako-izabrati-panele-po-prostoriji.jpg',
    $root . '/images/blog/kako-izabrati-panele-po-prostoriji-1.jpg' => $base . '/images/blog/kako-izabrati-panele-po-prostoriji-1.jpg',
    $root . '/images/blog/koliko-kostaju-zidni-paneli.jpg' => $base . '/images/blog/koliko-kostaju-zidni-paneli.jpg',
    $root . '/images/blog/koliko-kostaju-zidni-paneli-1.jpg' => $base . '/images/blog/koliko-kostaju-zidni-paneli-1.jpg',
    $root . '/images/blog/paneli-za-kupatilo.jpg' => $base . '/images/blog/paneli-za-kupatilo.jpg',
    $root . '/images/blog/pu-kamen-izgled-kamena.jpg' => $base . '/images/blog/pu-kamen-izgled-kamena.jpg',
    $root . '/images/blog/pu-kamen-izgled-kamena-1.jpg' => $base . '/images/blog/pu-kamen-izgled-kamena-1.jpg',
    $root . '/images/blog/pu-kamen-izgled-kamena-2.jpg' => $base . '/images/blog/pu-kamen-izgled-kamena-2.jpg',
    $root . '/images/blog/spc-ili-laminat.jpg' => $base . '/images/blog/spc-ili-laminat.jpg',
    $root . '/images/blog/tv-zid.jpg' => $base . '/images/blog/tv-zid.jpg',
    $root . '/images/blog/zidne-obloge-podgorica-1.jpg' => $base . '/images/blog/zidne-obloge-podgorica-1.jpg',
    // SEO
    $root . '/404.php'          => $base . '/404.php',
    $root . '/robots.txt'       => $base . '/robots.txt',
    $root . '/llms.txt'         => $base . '/llms.txt',
    $root . '/sitemap.php'      => $base . '/sitemap.php',
    // Server config
    $root . '/.htaccess'           => $base . '/.htaccess',
    // Admin
    $adminDir . '/dashboard.php'  => $base . '/admin/dashboard.php',
    $adminDir . '/actions.php'    => $base . '/admin/actions.php',
    $adminDir . '/sync.php'       => $base . '/admin/sync.php',
        $adminDir . '/sync-lista.php'  => $base . '/admin/sync-lista.php',
    $adminDir . '/blog-slike.php'  => $base . '/admin/blog-slike.php',
    $adminDir . '/skini-popuste.php' => $base . '/admin/skini-popuste.php',
    $adminDir . '/gen-thumbs.php'   => $base . '/admin/gen-thumbs.php',
        $adminDir . '/sesija.php'      => $base . '/admin/sesija.php',
    $adminDir . '/index.php'      => $base . '/admin/index.php',
    $adminDir . '/logout.php'     => $base . '/admin/logout.php',
    $adminDir . '/oporavak.php'   => $base . '/admin/oporavak.php',
    $adminDir . '/sifre.php'      => $base . '/admin/sifre.php',
    $adminDir . '/optimize-gallery-images.php' => $base . '/admin/optimize-gallery-images.php',
    $adminDir . '/optimize-main-images.php'    => $base . '/admin/optimize-main-images.php',
    $adminDir . '/apply-discount.php'          => $base . '/admin/apply-discount.php',
    $adminDir . '/webp.php'                    => $base . '/admin/webp.php',
    $adminDir . '/server-status.php'           => $base . '/admin/server-status.php',
    $adminDir . '/log-sitemap.php'             => $base . '/admin/log-sitemap.php',
    $adminDir . '/provjera-sajta.php'          => $base . '/admin/provjera-sajta.php',
    $adminDir . '/cijene.php'             => $base . '/admin/cijene.php',
    $adminDir . '/novi-opis.php'          => $base . '/admin/novi-opis.php',
    $adminDir . '/black-friday.php' => $base . '/admin/black-friday.php',
    $adminDir . '/novogodisnji.php' => $base . '/admin/novogodisnji.php',
    $adminDir . '/flex-opisi.php'         => $base . '/admin/flex-opisi.php',
    $adminDir . '/dodaj-flex.php'         => $base . '/admin/dodaj-flex.php',
    $adminDir . '/dodaj-pvc.php'          => $base . '/admin/dodaj-pvc.php',
    $adminDir . '/rasporedi-flex.php'     => $base . '/admin/rasporedi-flex.php',
    $adminDir . '/slika-flex.php'         => $base . '/admin/slika-flex.php',
    $adminDir . '/upload-slika.php'       => $base . '/admin/upload-slika.php',
    $adminDir . '/preimenuj-flex.php'     => $base . '/admin/preimenuj-flex.php',
    $adminDir . '/obrisi-flex.php'        => $base . '/admin/obrisi-flex.php',
    $adminDir . '/og-generisi.php'        => $base . '/admin/og-generisi.php',
    $adminDir . '/upload-batch.php'       => $base . '/admin/upload-batch.php',
    $adminDir . '/sku-fix.php'            => $base . '/admin/sku-fix.php',
    $adminDir . '/pregledi.php'           => $base . '/admin/pregledi.php',
    // ---- PVC panel slike (deploy preko sync-a) ----
    $root . '/images/products/pvc-reljef-alpine-es.jpg' => $base . '/images/products/pvc-reljef-alpine-es.jpg',
    $root . '/images/products/pvc-reljef-alpine-es-2.jpg' => $base . '/images/products/pvc-reljef-alpine-es-2.jpg',
    // ---- Flex Stone galerijske slike (deploy preko sync-a) ----
    $root . '/images/products/flex-ancient-wood-dark-p1.jpg' => $base . '/images/products/flex-ancient-wood-dark-p1.jpg',
    $root . '/images/products/flex-ancient-wood-khaki-73.jpg' => $base . '/images/products/flex-ancient-wood-khaki-73.jpg',
    $root . '/images/products/flex-ancient-wood-shared-p76.jpg' => $base . '/images/products/flex-ancient-wood-shared-p76.jpg',
    $root . '/images/products/flex-beige-travertine-p1.jpg' => $base . '/images/products/flex-beige-travertine-p1.jpg',
    $root . '/images/products/flex-bulgari-marble-pillar-p1.jpg' => $base . '/images/products/flex-bulgari-marble-pillar-p1.jpg',
    $root . '/images/products/flex-bulgari-marble-pillar-p2.jpg' => $base . '/images/products/flex-bulgari-marble-pillar-p2.jpg',
    $root . '/images/products/flex-bulgari-marble-pillar-p3.jpg' => $base . '/images/products/flex-bulgari-marble-pillar-p3.jpg',
    $root . '/images/products/flex-bulgari-marble-pillar-p4.jpg' => $base . '/images/products/flex-bulgari-marble-pillar-p4.jpg',
    $root . '/images/products/flex-bvlgari-marble-board-p1.jpg' => $base . '/images/products/flex-bvlgari-marble-board-p1.jpg',
    $root . '/images/products/flex-charcoal-burnt-wood-p1.jpg' => $base . '/images/products/flex-charcoal-burnt-wood-p1.jpg',
    $root . '/images/products/flex-charcoal-burnt-wood-p2.jpg' => $base . '/images/products/flex-charcoal-burnt-wood-p2.jpg',
    $root . '/images/products/flex-charcoal-burnt-wood-p3.jpg' => $base . '/images/products/flex-charcoal-burnt-wood-p3.jpg',
    $root . '/images/products/flex-concrete-board-light-grey-p1.jpg' => $base . '/images/products/flex-concrete-board-light-grey-p1.jpg',
    $root . '/images/products/flex-concrete-board-light-grey-p2.jpg' => $base . '/images/products/flex-concrete-board-light-grey-p2.jpg',
    $root . '/images/products/flex-dolomitic-marble-pillar-p2.jpg' => $base . '/images/products/flex-dolomitic-marble-pillar-p2.jpg',
    $root . '/images/products/flex-fineline-grey-97.jpg' => $base . '/images/products/flex-fineline-grey-97.jpg',
    $root . '/images/products/flex-fineline-shared-p98.jpg' => $base . '/images/products/flex-fineline-shared-p98.jpg',
    $root . '/images/products/flex-fineline-shared-p99.jpg' => $base . '/images/products/flex-fineline-shared-p99.jpg',
    $root . '/images/products/flex-fineline-stone-beige-p1.jpg' => $base . '/images/products/flex-fineline-stone-beige-p1.jpg',
    $root . '/images/products/flex-golden-carrara-marble-board-p1.jpg' => $base . '/images/products/flex-golden-carrara-marble-board-p1.jpg',
    $root . '/images/products/flex-golden-carrara-marble-pillar-p1.jpg' => $base . '/images/products/flex-golden-carrara-marble-pillar-p1.jpg',
    $root . '/images/products/flex-gradient-travertine-yellow-p1.jpg' => $base . '/images/products/flex-gradient-travertine-yellow-p1.jpg',
    $root . '/images/products/flex-gradient-travertine-yellow-p2.jpg' => $base . '/images/products/flex-gradient-travertine-yellow-p2.jpg',
    $root . '/images/products/flex-italian-brown-travertine-big-p1.jpg' => $base . '/images/products/flex-italian-brown-travertine-big-p1.jpg',
    $root . '/images/products/flex-italian-brown-travertine-big-p2.jpg' => $base . '/images/products/flex-italian-brown-travertine-big-p2.jpg',
    $root . '/images/products/flex-italian-brown-travertine-big-p3.jpg' => $base . '/images/products/flex-italian-brown-travertine-big-p3.jpg',
    $root . '/images/products/flex-italian-brown-travertine-big-p4.jpg' => $base . '/images/products/flex-italian-brown-travertine-big-p4.jpg',
    $root . '/images/products/flex-italian-marble-pillar-p1.jpg' => $base . '/images/products/flex-italian-marble-pillar-p1.jpg',
    $root . '/images/products/flex-italian-marble-pillar-p2.jpg' => $base . '/images/products/flex-italian-marble-pillar-p2.jpg',
    $root . '/images/products/flex-italian-travertine-white-p1.jpg' => $base . '/images/products/flex-italian-travertine-white-p1.jpg',
    $root . '/images/products/flex-italian-white-travertine-big-p1.jpg' => $base . '/images/products/flex-italian-white-travertine-big-p1.jpg',
    $root . '/images/products/flex-italian-white-travertine-big-p2.jpg' => $base . '/images/products/flex-italian-white-travertine-big-p2.jpg',
    $root . '/images/products/flex-italian-white-travertine-big-p3.jpg' => $base . '/images/products/flex-italian-white-travertine-big-p3.jpg',
    $root . '/images/products/flex-linear-travertine-claybank-b-p1.jpg' => $base . '/images/products/flex-linear-travertine-claybank-b-p1.jpg',
    $root . '/images/products/flex-linear-travertine-claybank-c-p1.jpg' => $base . '/images/products/flex-linear-travertine-claybank-c-p1.jpg',
    $root . '/images/products/flex-linear-travertine-claybank-zgrada-p1.jpg' => $base . '/images/products/flex-linear-travertine-claybank-zgrada-p1.jpg',
    $root . '/images/products/flex-linestone-89.jpg' => $base . '/images/products/flex-linestone-89.jpg',
    $root . '/images/products/flex-linestone-board-beige-p1.jpg' => $base . '/images/products/flex-linestone-board-beige-p1.jpg',
    $root . '/images/products/flex-linestone-board-beige-p2.jpg' => $base . '/images/products/flex-linestone-board-beige-p2.jpg',
    $root . '/images/products/flex-linestone-board-beige-p3.jpg' => $base . '/images/products/flex-linestone-board-beige-p3.jpg',
    $root . '/images/products/flex-linestone-board-beige-p4.jpg' => $base . '/images/products/flex-linestone-board-beige-p4.jpg',
    $root . '/images/products/flex-linestone-board-dark-grey-p1.jpg' => $base . '/images/products/flex-linestone-board-dark-grey-p1.jpg',
    $root . '/images/products/flex-microcement-p1.jpg' => $base . '/images/products/flex-microcement-p1.jpg',
    $root . '/images/products/flex-milan-travertine-grey-p1.jpg' => $base . '/images/products/flex-milan-travertine-grey-p1.jpg',
    $root . '/images/products/flex-milan-travertine-grey-p2.jpg' => $base . '/images/products/flex-milan-travertine-grey-p2.jpg',
    $root . '/images/products/flex-milan-travertine-yellow-g1.jpg' => $base . '/images/products/flex-milan-travertine-yellow-g1.jpg',
    $root . '/images/products/flex-milan-travertine-yellow-g2.jpg' => $base . '/images/products/flex-milan-travertine-yellow-g2.jpg',
    $root . '/images/products/flex-milan-travertine-yellow-g3.jpg' => $base . '/images/products/flex-milan-travertine-yellow-g3.jpg',
    $root . '/images/products/flex-pandora-marble-board-p1.jpg' => $base . '/images/products/flex-pandora-marble-board-p1.jpg',
    $root . '/images/products/flex-pandora-marble-pillar-p1.jpg' => $base . '/images/products/flex-pandora-marble-pillar-p1.jpg',
    $root . '/images/products/flex-pandora-marble-pillar-p2.jpg' => $base . '/images/products/flex-pandora-marble-pillar-p2.jpg',
    $root . '/images/products/flex-ripple-board-beige-84.jpg' => $base . '/images/products/flex-ripple-board-beige-84.jpg',
    $root . '/images/products/flex-ripple-board-grey-p1.jpg' => $base . '/images/products/flex-ripple-board-grey-p1.jpg',
    $root . '/images/products/flex-ripple-shared-p86.jpg' => $base . '/images/products/flex-ripple-shared-p86.jpg',
    $root . '/images/products/flex-ripple-shared-p87.jpg' => $base . '/images/products/flex-ripple-shared-p87.jpg',
    $root . '/images/products/flex-rockcut-stone-beige-p1.jpg' => $base . '/images/products/flex-rockcut-stone-beige-p1.jpg',
    $root . '/images/products/flex-rockcut-stone-beige-p2.jpg' => $base . '/images/products/flex-rockcut-stone-beige-p2.jpg',
    $root . '/images/products/flex-rockface-p1.jpg' => $base . '/images/products/flex-rockface-p1.jpg',
    $root . '/images/products/flex-roman-travertine-yellow-p1.jpg' => $base . '/images/products/flex-roman-travertine-yellow-p1.jpg',
    $root . '/images/products/flex-roman-travertine-yellow-p2.jpg' => $base . '/images/products/flex-roman-travertine-yellow-p2.jpg',
    $root . '/images/products/flex-rough-granite-beige-p1.jpg' => $base . '/images/products/flex-rough-granite-beige-p1.jpg',
    $root . '/images/products/flex-rough-granite-dark-grey-p1.jpg' => $base . '/images/products/flex-rough-granite-dark-grey-p1.jpg',
    $root . '/images/products/flex-rough-granite-detalj55.jpg' => $base . '/images/products/flex-rough-granite-detalj55.jpg',
    $root . '/images/products/flex-rough-granite-pure-white-p1.jpg' => $base . '/images/products/flex-rough-granite-pure-white-p1.jpg',
    $root . '/images/products/flex-roundline-shared-p105.jpg' => $base . '/images/products/flex-roundline-shared-p105.jpg',
    $root . '/images/products/flex-roundline-stone-beige-p1.jpg' => $base . '/images/products/flex-roundline-stone-beige-p1.jpg',
    $root . '/images/products/flex-roundline-stone-beige-p2.jpg' => $base . '/images/products/flex-roundline-stone-beige-p2.jpg',
    $root . '/images/products/flex-roundline-stone-dark-grey-p1.jpg' => $base . '/images/products/flex-roundline-stone-dark-grey-p1.jpg',
    $root . '/images/products/flex-roundline-stone-dark-grey-p2.jpg' => $base . '/images/products/flex-roundline-stone-dark-grey-p2.jpg',
    $root . '/images/products/flex-slate-stone-beige-p1.jpg' => $base . '/images/products/flex-slate-stone-beige-p1.jpg',
    $root . '/images/products/flex-slate-stone-beige-p2.jpg' => $base . '/images/products/flex-slate-stone-beige-p2.jpg',
    $root . '/images/products/flex-stack-travertine-p1.jpg' => $base . '/images/products/flex-stack-travertine-p1.jpg',
    $root . '/images/products/flex-starmoon-stone-beige-p2.jpg' => $base . '/images/products/flex-starmoon-stone-beige-p2.jpg',
    $root . '/images/products/flex-starmoon-stone-beige-p3.jpg' => $base . '/images/products/flex-starmoon-stone-beige-p3.jpg',
    $root . '/images/products/flex-weaving-beige-p1.jpg' => $base . '/images/products/flex-weaving-beige-p1.jpg',
    $root . '/images/products/flex-weaving-beige-p2.jpg' => $base . '/images/products/flex-weaving-beige-p2.jpg',
    $root . '/images/products/flex-weaving-beige-p3.jpg' => $base . '/images/products/flex-weaving-beige-p3.jpg',
    $root . '/images/products/flex-weaving-grey-p1.jpg' => $base . '/images/products/flex-weaving-grey-p1.jpg',
    $root . '/images/products/flex-weaving-grey-p2.jpg' => $base . '/images/products/flex-weaving-grey-p2.jpg',
    $root . '/images/products/flex-weaving-grey-p3.jpg' => $base . '/images/products/flex-weaving-grey-p3.jpg',
    $root . '/images/products/flex-weaving-jacinth-p1.jpg' => $base . '/images/products/flex-weaving-jacinth-p1.jpg',
    $root . '/images/products/flex-weaving-khaki-p1.jpg' => $base . '/images/products/flex-weaving-khaki-p1.jpg',
];
};
