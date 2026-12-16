<?php
// Redirect stari WordPress /product/slug/ URL-ovi
if (!empty($_GET['slug'])) {
    require_once __DIR__ . '/php/slug-match.php';
    $products = json_decode(@file_get_contents(__DIR__ . '/data/products.json'), true) ?: [];
    header('Location: ' . mmhSlugTarget($_GET['slug'], $products), true, 301);
    exit;
}

require_once __DIR__ . '/php/slug.php';
require_once __DIR__ . '/php/dimenzije.php';
require_once __DIR__ . '/php/og-mozaik.php';
require_once __DIR__ . '/php/lastmod.php';

// Kategorija se otvara preko /kategorija/<kljuc>. Stari oblici ?category= i ?cat=
// i dalje rade, ali odmah salju 301 na novu adresu.
/* Pojam iz ?search= se cita ODMAH, jer se koristi jos u <head> (noindex na
   stranicama rezultata). Filtriranje se radi nize, kad se sastavi spisak. */
$mmhTrazi = trim((string)($_GET['search'] ?? ''));
if (mb_strlen($mmhTrazi) > 60) $mmhTrazi = mb_substr($mmhTrazi, 0, 60);

$kSirov    = trim((string)($_GET['k'] ?? ''));
$catPretty = preg_replace('/[^a-z0-9\-]/', '', strtolower($kSirov));
// Sve varijante iste adrese (velika slova, /KATEGORIJA/, kosa crta) vracaju se
// 301-om na jednu kanonsku verziju.
if ($kSirov !== '') {
    $putanja  = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?');
    $kanonska = '/kategorija/' . $catPretty;
    if ($catPretty !== '' && $putanja !== '' && $putanja !== $kanonska && strpos($putanja, '.php') === false) {
        header('Location: https://makemyhome.me' . $kanonska, true, 301);
        exit;
    }
}
$catStari  = preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['category'] ?? $_GET['cat'] ?? ''));

// Spisak postojecih kategorija — koristi se prije preusmjeravanja da se ne
// napravi 301 koji vodi na 404 (Google to prijavljuje kao "redirect error").
$catPostoje = ['bambus-paneli','bambus-drveni','bambus-tekstilni','bambus-mermerni',
               'bambus-metalni','bambus-kozni','classic','3d-letvice','akusticni-paneli',
               'aluminijum-lajsne','spc-pod','pu-kamen','mdf','flex-stone',
               'akcija']; // virtuelna kategorija: svi proizvodi na popustu

if ($catPretty === '' && $catStari !== '') {
    if (in_array($catStari, $catPostoje, true)) {
        header('Location: ' . mmhUrlKategorije($catStari), true, 301);
    } else {
        header('Location: https://makemyhome.me/products.html', true, 301);
    }
    exit;
}
// Nepoznata kategorija u novoj adresi — 404 odmah, bez preusmjeravanja
if ($catPretty !== '' && !in_array($catPretty, $catPostoje, true)) {
    http_response_code(404);
    header('X-Robots-Tag: noindex', true);
    $catPretty = '';
}
if ($catPretty === '' && ($_SERVER['QUERY_STRING'] ?? '') !== '' && isset($_GET['cat'])) {
    header('Location: https://makemyhome.me/products.html', true, 301);
    exit;
}

$cat = $catPretty;

// Brojač pregleda kategorije (server-side; broji svakog posjetioca, nezavisno od
// Google Analyticsa i kolačića). Rezultat se gleda u admin/pregledi.php. Samo
// stvarna, postojeća kategorija (nevažeća je gore oborena na 404 i $cat='').
// Zaštićeno (is_file + function_exists) da ni u jednom slučaju ne obori stranicu.
if ($cat !== '') {
    $mmhTrk = __DIR__ . '/php/pregledi.php';
    if (is_file($mmhTrk)) {
        require_once $mmhTrk;
        if (function_exists('mmhZabiljeziPregledKljuc')) mmhZabiljeziPregledKljuc('k:' . $cat);
    }
}

$catNames = [
  'bambus-tekstilni' => 'Tekstilni Paneli',
  'bambus-drveni'    => 'Drveni Paneli',
  'bambus-mermerni'  => 'Mermerni Paneli',
  'bambus-metalni'   => 'Metalni Paneli',
  'bambus-kozni'     => 'Kožni Paneli',
  'bambus-paneli'    => 'Bambus Paneli',
  '3d-letvice'       => '3D Letvice',
  'akusticni-paneli' => 'Akustični Paneli',
  'aluminijum-lajsne'=> 'Aluminijum Lajsne',
  'spc-pod'          => 'SPC Pod',
  'pu-kamen'         => 'PU Kamen',
  'classic'          => 'Classic Paneli',
  'mdf'              => 'MDF Paneli',
  'flex-stone'       => 'Flex Stone',
  'akcija'           => 'Akcija – Sniženja',
];

$catImages = [
  'bambus-tekstilni' => 'images/products/product-1774006203-686.jpg',
  'bambus-drveni'    => 'images/products/product-1787139015-905.jpg',
  'bambus-mermerni'  => 'images/products/product-1780505348-753.jpg',
  'bambus-metalni'   => 'images/products/product-1774009566-250.jpg',
  'bambus-kozni'     => 'images/products/product-1774454850-237.jpg',
  'bambus-paneli'    => 'images/products/product-1774006203-686.jpg',
  '3d-letvice'       => 'images/products/product-1785262175-466.jpg',
  'akusticni-paneli' => 'images/products/product-1774011747-477.jpg',
  'aluminijum-lajsne'=> 'images/products/product-1774013021-738.png',
  'spc-pod'          => 'images/products/product-1774536767-824.jpg',
  'pu-kamen'         => 'images/products/product-1775121365-536.jpg',
  'classic'          => 'images/products/product-1784309442-679.jpg',
  'mdf'              => 'images/products/product-1775489604-493.jpg',
  'flex-stone'       => 'images/products/product-1775307391-584.jpg',
  'akcija'           => 'images/products/product-1785262175-466.jpg',
];

// H1 po kategoriji — svaka stranica mora imati SVOJ glavni naslov sa svojim ključnim riječima
$catH1 = [
  'bambus-paneli'    => 'Bambus Zidni Paneli u Podgorici',
  'bambus-drveni'    => 'Drveni Zidni Paneli – Bambus Obloge Podgorica',
  'bambus-tekstilni' => 'Tekstilni Zidni Paneli – Podgorica',
  'bambus-mermerni'  => 'Mermerni Zidni Paneli – Mermerni Dezen',
  'bambus-metalni'   => 'Metalni Zidni Paneli – Moderan Enterijer',
  'bambus-kozni'     => 'Kožni Zidni Paneli – Luksuzne Obloge',
  'classic'          => 'Classic Zidni Paneli – Klasične Obloge za Zid',
  '3d-letvice'       => '3D Dekorativne Letvice za Zid – Podgorica',
  'akusticni-paneli' => 'Akustični Paneli za Zid – Zvučna Izolacija',
  'aluminijum-lajsne'=> 'Aluminijum Lajsne za Zidne Panele',
  'spc-pod'          => 'SPC Vodootporni Pod – Podgorica, Crna Gora',
  'pu-kamen'         => 'PU Dekorativni Kamen za Zid – Imitacija Kamena',
  'mdf'              => 'MDF Kanelirani Zidni Paneli',
  'flex-stone'       => 'Flex Stone – Savitljivi Kameni Furnir',
  'akcija'           => 'Akcija i Sniženja – Zidni Paneli na Popustu',
];

// Nepoznata kategorija (?category=nesto-cega-nema) MORA vratiti 404, ne 200 —
// inace je to "soft 404" i Google moze indeksirati beskonacno varijanti.
if ($cat !== '' && !isset($catNames[$cat])) {
    http_response_code(404);
    header('X-Robots-Tag: noindex', true);
    $catNotFound = true;
}
$catName  = isset($catNames[$cat]) ? $catNames[$cat] : 'Katalog Proizvoda';
/* Rezervna slika je bila images/products/cq006.jpg — taj fajl ne postoji vec
   dugo (404). Koristi se kao prvi kandidat za sliku pri dijeljenju linka, pa je
   za katalog bez kategorije prvi ponudjeni kandidat bio mrtav fajl. */
$imgPath  = isset($catImages[$cat]) ? $catImages[$cat] : 'images/showcase-room.jpg';
// Ista prica kao na stranici proizvoda: uspravna fotografija se na Facebooku
// i WhatsAppu prikaze kao sicusna slicica. Uzima se prva dovoljno siroka
// slika iz same kategorije, a ako je nema — fotografija showrooma.
// products.json se u ovom fajlu ucitava tek nize (za mrezu proizvoda), a
// ovdje treba ranije — za izbor slike. Ucitava se jednom i koristi na oba
// mjesta, da se fajl od 380 kB ne cita dvaput po zahtjevu.
$_allProds = json_decode(@file_get_contents(__DIR__ . '/data/products.json'), true) ?: [];
if (isset($_allProds['products'])) $_allProds = $_allProds['products'];
$ogKandidati = [$imgPath];
foreach ($_allProds as $pp) {
    if ($cat !== '' && ($pp['category'] ?? '') !== $cat) continue;
    if (!empty($pp['image'])) $ogKandidati[] = $pp['image'];
    foreach (($pp['gallery'] ?? []) as $g) $ogKandidati[] = $g;
}
// Prvo se pokusava mozaik od sest dezena iz ove kategorije. Kad se link
// podijeli na Viberu ili Facebooku, kupac tako odmah vidi da iza njega stoji
// izbor, a ne jedan panel. Ako mozaik ne uspije — nema GD-a, fali slika,
// kategorija ima manje od cetiri proizvoda — vraca se stari nacin sa jednom
// fotografijom, pa se pregled linka ne moze pokvariti.
/* Vrijeme izmjene: najnoviji proizvod u ovoj kategoriji, plus sabloni. */
$_dat = mmhDatumiProizvoda($_allProds);
$_ts  = 0;
foreach ($_allProds as $_p) {
    if ($cat !== '' && ($_p['category'] ?? '') !== $cat) continue;
    $_t = (int)strtotime($_dat[(string)($_p['id'] ?? '')] ?? '');
    if ($_t > $_ts) $_ts = $_t;
}
mmhPosaljiVrijemeIzmjene($_ts, ['product.php','products.php','pocetna.php','index.html','css/style-v6.css','js/products.js','php/kalkulator.php','php/dimenzije.php','php/slug.php','data/products.json','data/categories.json']);

$ogIzbor = mmhOgMozaik($cat, $_allProds) ?? mmhSlikaZaDijeljenje($ogKandidati);
$ogImage  = 'https://makemyhome.me/' . ltrim($ogIzbor['put'], '/');
$ogTitle  = $catName . ' | Make My Home Decor';
$catDescs = [
  'bambus-paneli'    => 'Bambus zidni paneli 280x122cm, 39 dezena od 60,89 € po komadu — drveni, mermerni, tekstilni, metalni i kožni. Showroom u Podgorici, dostava po Crnoj Gori.',
  'bambus-tekstilni' => 'Tekstilni zidni paneli 280x122cm, od 69,59 € po komadu. Premium tkanina na bambusovoj podlozi, za dnevne i spavaće sobe. Podgorica, dostava po Crnoj Gori.',
  'bambus-drveni'    => 'Drveni zidni paneli 280x122cm, od 69,59 € po komadu. Prirodna tekstura drveta, 3,42 m² po panelu. Showroom u Podgorici, dostava po Crnoj Gori.',
  'bambus-mermerni'  => 'Mermerni zidni paneli 280x122cm, od 60,89 € po komadu. Izgled mermera bez cijene kamena — za kupatila i hodnike. Podgorica, dostava po Crnoj Gori.',
  'bambus-metalni'   => 'Metalni zidni paneli 280x122cm, od 91,99 € po komadu. Industrijski izgled čelika i aluminijuma, bez hladnoće pravog metala. Podgorica, Crna Gora.',
  'bambus-kozni'     => 'Kožni zidni paneli 280x122cm, od 69,59 € po komadu. Luksuzna tekstura kože za ekskluzivan enterijer. Showroom u Podgorici, dostava po Crnoj Gori.',
  '3d-letvice'       => '3D dekorativne letvice 280x16cm, 15,99 € po letvici. Za TV zid i akcentni zid — 28 dezena na stanju. Showroom u Podgorici, dostava po Crnoj Gori.',
  'akusticni-paneli' => 'Akustični zidni paneli od 47,99 € po komadu, NRC 0,65–0,85. Smanjuju eho u kancelariji, studiju i dnevnoj sobi. Podgorica, dostava po Crnoj Gori.',
  'aluminijum-lajsne'=> 'Aluminijum lajsne za panele, 13,99–18,99 € po komadu. Završni, ugaoni, spojni i LED profili u crnoj i bronzanoj boji. Showroom u Podgorici, Crna Gora.',
  'spc-pod'          => 'SPC vodootporni pod 17,49 € po m² — otporan na vodu i grebanje, klik ugradnja bez ljepila, ide i na podno grijanje. Podgorica, dostava po Crnoj Gori.',
  'pu-kamen'         => 'PU dekorativni kamen od 27,99 €. Realističan izgled kamena bez težine i cijene pravog — set od 4 komada pokriva 1,74 m². Podgorica, Crna Gora.',
  'classic'          => 'Classic zidni paneli 280x122cm, od 69,59 € po komadu. Jednobojne obloge u bijeloj i neutralnim tonovima, 3,42 m² po panelu. Podgorica, Crna Gora.',
  'mdf'              => 'MDF kanelirani zidni paneli — rebrasti zid od 87,99 € po komadu, 5 modela. Poručuju se po narudžbi, rok dogovorom. Showroom u Podgorici, Crna Gora.',
  'flex-stone'       => 'Flex Stone savitljivi kameni furnir od 36,79 €. Lijepi se na zid, stub ili luk — pravi kamen debljine 2 mm. Podgorica, dostava po Crnoj Gori.',
  'akcija'           => 'Svi proizvodi na popustu — 3D letvice, paneli i SPC pod na sniženju do -40%. Make My Home Decor, Podgorica, dostava po Crnoj Gori.',
];
$ogDesc   = $cat
  ? ($catDescs[$cat] ?? "Pregledajte {$catName} – Make My Home Decor Podgorica, Crna Gora. Zidni paneli i dekorativne obloge.")
  : 'Kompletan katalog: 117 modela zidnih panela, 3D letvica, akustičnih panela, SPC podova, PU kamena i Flex Stone obloga sa cijenama. Podgorica, Crna Gora.';

// SEO uvodni tekst po kategoriji – prikazuje se na stranici (vidi ga kupac i Google)
// Vodic koji odgovara kategoriji — da posjetilac dodje do njega odakle i gleda proizvode
$catVodic = [
  'bambus-mermerni'   => ['paneli-za-kupatilo.html','Paneli za kupatilo','Mermerni paneli su najcesci izbor za kupatilo. Evo koji smiju, kako se lijepe preko plocica i koliko to kosta.'],
  'bambus-drveni'     => ['kako-izabrati-panele-po-prostoriji.html','Kako izabrati panele','Koji panel za koju sobu — dnevna, spavaća, kupatilo, TV zid i kancelarija.'],
  'bambus-tekstilni'  => ['tv-zid.html','Zid iza kreveta ili TV-a','Tekstilni paneli najljepše izgledaju kao akcentni zid iza kreveta ili televizora. Koliko širok zid, koliko komada i gdje ide LED rasvjeta.'],
  'bambus-kozni'      => ['tv-zid.html','Zid iza televizora','Kozni panel iza TV-a — mat ili sjaj, koliko sirok i gdje ide LED traka.'],
  'bambus-metalni'    => ['tv-zid.html','Zid iza televizora','Kako urediti zid iza televizora bez odsjaja.'],
  'bambus-paneli'     => ['kako-izabrati-panele-po-prostoriji.html','Kako izabrati panele','Koji panel za koju sobu — dnevna, spavaća, kupatilo, TV zid i kancelarija.'],
  'classic'           => ['tv-zid.html','Zid iza televizora','Jednobojni panel iza TV-a — kako da ne bude previse ravno.'],
  '3d-letvice'        => ['tv-zid.html','Zid iza televizora','Letvice najbolje rade iza TV-a. Koliko sirok zid, gdje ide LED i koliko komada treba.'],
  'akusticni-paneli'  => ['akusticni-paneli-kancelarija.html','Akustika u kancelariji','Koliko panela treba za vasu prostoriju, na koji zid idu i sta znaci NRC 0,65-0,85.'],
  'spc-pod'           => ['spc-ili-laminat.html','SPC ili laminat','Sta izdrzava vodu, sta ide na podno grijanje i gdje je laminat zaista bolji.'],
  'pu-kamen'          => ['paneli-za-kupatilo.html','Paneli za kupatilo','PU kamen je vodootporan. Evo sta jos smije u kupatilo i kako se lijepi.'],
  'flex-stone'        => ['paneli-za-kupatilo.html','Paneli za kupatilo','Flex Stone ide i oko zaobljenih uglova. Evo kako se postavlja u kupatilu.'],
  'mdf'               => ['kako-izabrati-panele-po-prostoriji.html','Kako izabrati panele','Gdje MDF radi najbolje i koji panel za koju prostoriju.'],
  'aluminijum-lajsne' => ['montaza.html','Montaza korak po korak','Gdje tacno ide koja lajsna, kako se rezu uglovi i sta treba od alata.'],
];

$catSeoText = [
  'bambus-paneli'    => '<p>Bambus zidni paneli su jedno od najtraženijih rješenja za dekoraciju zidova u Crnoj Gori. Spajaju prirodnu drvenu teksturu sa modernim dizajnom i daju toplinu svakom prostoru – dnevnoj sobi, spavaćoj sobi, hodniku ili poslovnom prostoru. Standardne dimenzije su 280x122cm, što omogućava brzo prekrivanje velikih površina uz minimalan broj spojeva. Kao moderna zamjena za klasičnu lamperiju, ovi vodootporni paneli su pogodni i za kupatilo i kuhinju, a posebno su popularni za TV zid – akcentni zid iza televizora ili iza kreveta.</p><p>U ponudi Make My Home Decor showrooma u Podgorici imate bambus panele u više varijanti – drveni, tekstilni, mermerni, metalni i kožni. Svi paneli su otporni na vlagu, jednostavni za montažu (montaža panela lijepljenjem – bez majstora) i lako se održavaju. Dostavljamo širom Crne Gore – Podgorica, Nikšić, Bar, Budva, Herceg Novi i ostali gradovi.</p><p>Ako tražite dekorativni panel za dnevnu sobu, panele za spavaću sobu ili zidne obloge za hodnik, bambus je najuniverzalniji izbor: jedan panel pokriva 3,42 m², pa se veliki zid prekrije sa svega nekoliko komada i bez vidljivih spojeva. Za akcentni zid iza TV-a ili iza kreveta najčešće se biraju tamniji dezeni, a za manje prostorije svijetli, jer vizuelno šire prostor. Uzorke možete vidjeti i opipati u showroomu prije nego se odlučite.</p>',
  'bambus-drveni'    => '<p>Drveni bambus paneli unose toplu, prirodnu drvenu teksturu u svaki enterijer – moderna zamjena za klasičnu drvenu lamperiju. Idealni su za moderne i klasične prostore – dnevne sobe, spavaće sobe, TV zidove i poslovne prostore. Dimenzije 280x122cm, visoka trajnost i jednostavna ugradnja na svaku ravnu površinu.</p><p>Drvo izgleda bez održavanja pravog drveta – paneli su vodootporni i ne deformišu se, pa su pogodni i za kupatilo. Dostupni u Make My Home Decor showroomu u Podgorici, sa dostavom širom Crne Gore.</p><p>Drveni dezeni su najtraženiji jer se uklapaju i u moderan i u klasičan prostor. Panel je 280×122 cm i pokriva 3,42 m², pa se zid od 8 m² prekrije sa tri komada i dva spoja. Debljina je 5 mm, tako da panel ne oduzima prostor i ne traži potkonstrukciju.</p><p>Za dnevnu sobu se najčešće biraju topliji tonovi hrasta i oraha, za spavaću sobu mirniji svijetli, a za hodnik tamniji jer manje pokazuju tragove. Panel se lijepi montažnim silikonom direktno na malter, gips, staru keramiku ili tapetu i siječe se skalpelom. Rezovi i uglovi se pokrivaju aluminijum lajsnama.</p>',
  'bambus-tekstilni' => '<p>Tekstilni bambus paneli imaju mekanu tkaninu na bambusovoj podlozi, što daje sofisticiran i elegantan izgled zidu. Savršeni za spavaće sobe i dnevne boravke gdje želite topao, prijatan ambijent. Dimenzije 280x122cm.</p><p>Premium tekstilna površina je otporna i lako se održava. Pogledajte uzorke u našem showroomu u Podgorici – dostava dostupna širom Crne Gore.</p><p>Tekstilni paneli imaju tkaninu na bambusovoj podlozi, pa zid dobija mekoću koju ravna boja ne može dati. Najljepše izgledaju iza kreveta, u spavaćoj sobi, u dnevnom boravku ili čitalačkom kutku — svuda gdje se traži topao, prijatan izgled.</p><p>Dimenzija je 280×122 cm, 3,42 m² po komadu, debljina 5 mm. Površina je zaštićena, ne upija vlagu i čisti se vlažnom krpom. Iako podnosi vlagu, za kupatilo prije preporučujemo mermerne ili drvene dezene, a tekstil za suve prostorije gdje dolazi do izražaja.</p><p>Po kvadratu izlazi oko 20 € — panel od 280×122 cm pokriva 3,42 m² i košta 69,59 €. To je jeftinije od većine keramike i od kvalitetne tapete, a zid je gotov za jedno popodne.</p><p>Za prosječnu spavaću sobu, zid iza kreveta širine 3,5 m i visine 2,8 m je 9,8 m² — trebaju tri panela. Panel se siječe po visini plafona, ostatak ide na sljedeći. Rez ne mora biti savršen jer ga pokriva lajsna.</p><p>Gdje tekstil radi najbolje: iza kreveta, u čitalačkom kutku, u kancelariji, u sobi za sastanke. Gdje ga ne bismo stavili: kuhinja iznad radne ploče i kupatilo. Podnosi vlagu, ali masnoća i para se na tkaninu hvataju više nego na glatku površinu, pa tamo prije idu mermerni ili classic paneli.</p>',
  'bambus-mermerni'  => '<p>Mermerni bambus paneli su savršena imitacija mermera – luksuzni izgled prirodnog kamena bez velike cijene i težine. Ovi vodootporni paneli za kupatilo, hodnik i akcentne zidove u dnevnom boravku prekrivaju velike površine brzo i čisto. Dimenzije 280x122cm, otporni na vlagu.</p><p>Mermerni uzorak izgleda izuzetno realistično, a montaža je jednostavna. Dostupno u Make My Home Decor Podgorica, sa dostavom širom Crne Gore.</p><p>Mermerni paneli daju izgled kamena bez težine, cijene i fugni pravog mermera. Uzorak je UV štampan na bambusovu podlogu i završen visokosjajnim lakom, pa svjetlo pada po zidu slično kao na poliranoj ploči. Jedan komad je 280×122 cm i pokriva 3,42 m², što na velikom zidu znači malo spojeva i neprekinutu šaru.</p><p>Najčešće se koriste u kupatilu, iza kuhinjskog radnog dijela, oko kamina i iza televizora. Panel je vodootporan, ne bubri i ne deformiše se, otporan je na buđ i spada u vatrootpornu klasu B1, pa je dozvoljen i u kafićima, restoranima i hotelima. Lijepi se silikonom, bez bušenja i bez majstora.</p>',
  'bambus-metalni'   => '<p>Metalni bambus paneli daju industrijski šik i moderan izgled bez hladnoće pravog metala. Čelik i aluminijum efekat na toploj bambus osnovi – idealno za moderne enterijere i poslovne prostore. Dimenzije 280x122cm.</p><p>Za razliku od pravih metalnih obloga, ovi paneli su lagani (nekoliko kilograma po ploči), ne hlade prostoriju i ne stvaraju odjek. Površina je otporna na vlagu i lako se čisti vlažnom krpom, pa su pogodni i za kuhinju, kupatilo i ulazne hodnike. Metalni dekor najbolje funkcioniše kao akcentni zid – iza televizora, u kancelariji, u kafiću ili frizerskom salonu – gdje treba dati karakter jednom zidu, a ostatak ostaviti u neutralnom tonu.</p><p>Montaža je ista kao kod ostalih bambus panela: panel se lijepi silikonom direktno na ravan zid, siječe se skalpelom, a spojevi i ivice se zatvaraju aluminijum lajsnama za profesionalan završetak. Nije potreban majstor ni potkonstrukcija, pa je cijeli zid gotov za nekoliko sati.</p><p>Pogledajte metalne panele uživo u našem showroomu u Podgorici (Vojvode Maša Đurovića 43, City Kvart). Dostava kurirskom službom širom Crne Gore – Podgorica, Nikšić, Bar, Budva, Tivat, Herceg Novi, Kotor, Bijelo Polje, Berane i Cetinje. Za savjet o količini i kombinaciji sa lajsnama pozovite 069 105 222.</p>',
  'bambus-kozni'     => '<p>Kožni bambus paneli imaju luksuznu kožnu teksturu za ekskluzivne enterijere. Toplo, sofisticirano i taktilno bogato rješenje za zid. Dimenzije 280x122cm, jednostavna ugradnja.</p><p>Kožni dekor je najčešći izbor za zid iza kreveta u spavaćoj sobi – daje efekat tapacirane table bez stolarskih radova i bez dodatnog troška. Jednako dobro izgleda u dnevnoj sobi iza televizora, u garderobama, hotelskim sobama i reprezentativnim poslovnim prostorima. Tekstura je mekana na dodir, ali podloga je čvrsta i vodootporna, tako da se panel ne krivi i ne upija vlagu.</p><p>Održavanje je jednostavno – dovoljna je vlažna krpa, bez posebnih sredstava. Panel se lijepi silikonom na ravan zid, siječe skalpelom, a ivice se zatvaraju aluminijum lajsnama u zlatnoj, crnoj ili srebrnoj boji, zavisno od tona koji ste izabrali. Jedan panel pokriva 3.4m², pa se prosječan zid završava sa dva do tri panela.</p><p>Uzorke kožnih panela možete vidjeti i opipati u Make My Home Decor showroomu u Podgorici. Dostava kurirskom službom širom Crne Gore, okvirno 20 €. Pozovite 069 105 222 za provjeru dostupnosti boja.</p>',
  '3d-letvice'       => '<p>3D dekorativne letvice (PVC paneli) transformišu svaki ravni zid kroz igru svjetla i sjene. Vertikalni rebrasti dizajn daje prostoru dubinu i moderan karakter – zato su 3D paneli prvi izbor za TV zid i akcentni zid iza kreveta. Dimenzije 280x16cm, kombinacijom letvica kreirate beskonačne mogućnosti dizajna, a pogodne su i za plafon.</p><p>Idealne za akcente iza televizora, u hodnicima, spavaćim sobama i poslovnim prostorima. Montaža je jednostavna – letvice se lijepe i sijeku skalpelom. Pogledajte ih uživo u Make My Home Decor showroomu u Podgorici – dostava širom Crne Gore.</p><p>3D letvica je uska rebrasta ploča dužine 280 cm koja se ređa jedna do druge. Ritam rebara hvata svjetlo i pravi sjenku, pa ravan zid dobija dubinu koju boja ne može postići. U ponudi su tri širine profila — 140, 160 i 170 mm — i što je profil uži, ritam je gušći i finiji.</p><p>Jedna letvica od 160 mm pokriva 0,45 m², pa za zid od 8 m² treba oko 18 komada. Materijal je PVC, ne upija vlagu i ne radi na promjenu temperature. Siječe se skalpelom i lijepi montažnim silikonom, pa se cijeli zid odradi za jedno popodne. Najčešće se stavljaju iza televizora, iza kreveta, u hodniku i kao pregrada između trpezarije i dnevne sobe. Uz LED traku u alu lajsni sjenka postaje još izraženija.</p>',
  'akusticni-paneli' => '<p>Akustični zidni paneli smanjuju buku i odjek u prostoru, a istovremeno izgledaju kao pravi dekorativni element. Idealni za home office, studije, dnevne sobe i poslovne prostore gdje je važna dobra akustika.</p><p>Spajaju funkcionalnost i estetiku – poboljšavaju zvuk i uljepšavaju zid. Dostupni u našem showroomu u Podgorici, sa dostavom širom Crne Gore.</p><p>Akustični paneli su letvice na filcanoj podlozi koja upija odbijeni zvuk. Ne rade zvučnu izolaciju prema komšiji — rade na eho unutar prostorije. U sobi sa mnogo stakla, pločica i malo tekstila govor odzvanja i televizor zvuči mutno; panel na jednom zidu to primjetno smiruje. Koeficijent apsorpcije je NRC 0,65 do 0,85.</p><p>Postoje dvije veličine. Veliki panel je 275×60 cm i pokriva 1,65 m², pa se zid brzo prekrije. Mali format 60×60 cm pokriva 0,36 m² i koristi se kad se pravi uzorak ili se oblaže manja površina. Za zid od 8 m² treba oko pet velikih panela. Montira se ljepilom ili na sistem kuka, a najbolje radi iza televizora, u kancelariji, u sobi za sastanke i u prostoriji gdje se snima ili radi online.</p><p>Po kvadratu izlazi oko 29 € — veliki panel 275×60 cm pokriva 1,65 m² i košta od 47,99 €. Za zid od 8 m² treba pet komada, oko 240 €.</p><p>Najvažnije da se ne kupi pogrešno: <strong>akustični panel ne izoluje zvuk prema komšiji.</strong> On radi na eho <em>unutar</em> prostorije. Ako vam smeta muzika iz susjednog stana, ovo ne pomaže — tu treba građevinska izolacija. Ako vam u sobi odzvanja glas, televizor zvuči mutno ili se na snimku čuje prostorija, panel to primjetno smiruje.</p><p>Koeficijent apsorpcije je NRC 0,65 do 0,85 — znači da površina upije 65 do 85 odsto zvuka koji na nju padne, umjesto da ga odbije. Za osjetnu razliku dovoljno je obložiti jedan zid, obično onaj nasuprot izvora zvuka ili iza njega.</p><p>Dvije veličine. Veliki 275×60 cm za cijele zidove. Mali 60×60 cm pokriva 0,36 m² i koristi se kad se pravi uzorak, oblaže manja površina ili se kombinuju boje. Montira se ljepilom ili na kuke — na kuke ako iznajmljujete stan, jer se skida bez tragova.</p>',
  'aluminijum-lajsne'=> '<p>Aluminijum lajsne su završni profili koji spajaju panele profesionalno i elegantno. Pokrivaju ivice, prelaze i spojeve i daju instalaciji čist, dovršen izgled.</p><p>Dostupne u više boja i profila u Make My Home Decor showroomu u Podgorici. Dostava širom Crne Gore.</p><p>Lajsne su ono što razdvaja uredno postavljen zid od amaterskog. Panel se siječe skalpelom i rez nikad nije savršen — lajsna ga pokrije i da ravnu liniju bez gletovanja i farbanja.</p><p>Svaka lajsna je duga 3 m i dolazi u crnoj i bronzanoj boji. Četiri namjene: srednja spaja dva panela, početna i završna zatvaraju ivicu prema plafonu ili podu, ugaona pokriva spoljni ugao, a LED lajsna prima traku pa se svjetlo ugrađuje u sam spoj. Za zid širine 3 m obično trebaju dvije srednje i dvije završne. Računajte lajsne odmah uz panele — naknadno se teško uklapaju.</p><p>Lajsne se najčešće zaborave, pa se kupuju naknadno kad se vidi da rez ne izgleda kako treba. Računajte ih odmah uz panele. Svaka je duga 3 m, u crnoj i bronzanoj boji, cijena 13,99–18,99 € po komadu.</p><p>Kako izračunati koliko treba: za svaki spoj dva panela ide jedna srednja lajsna, za gornju i donju ivicu po jedna završna, a za svaki spoljni ugao jedna ugaona. Za zid širine 3 m i visine 2,8 m to je obično dvije srednje i dvije završne — oko 60 €. LED lajsna se računa posebno, po dužini na kojoj želite svjetlo.</p><p>Boja lajsne mijenja utisak više nego što se očekuje. Crna uz svijetle panele daje oštru, grafičku liniju; bronzana uz drvene dezene se stapa i spoj se jedva primijeti. Ako niste sigurni, ponesite komad panela u showroom i uporedite uživo — razlika se na fotografiji ne vidi.</p>',
  'spc-pod'          => '<p>SPC podovi su vodootporni podovi nove generacije – bolja alternativa klasičnom laminatu i vinil podu. Izdrže kupatilo, kuhinju i svakodnevnu upotrebu, izuzetno su trajni, otporni na ogrebotine i jednostavni za ugradnju click sistemom, bez ljepila.</p><p>Idealni za stambene i poslovne prostore gdje je potreban izdržljiv i lijep pod. Pogledajte uzorke u našem showroomu u Podgorici – dostava širom Crne Gore.</p><p>SPC je jedini proizvod iz naše ponude koji se prodaje po kvadratu. Jezgro je mješavina kamenog praha i PVC-a, pa pod ne bubri od vode i ne skuplja se od temperature — može u kupatilo, kuhinju i hodnik gdje klasičan laminat propada.</p><p>Dolazi u dva formata: daska 122×18 cm koja pokriva 0,22 m² i pločica 61,5×31 cm koja pokriva 0,19 m² i daje manje otpada pri rezanju u malim prostorijama. Postavlja se click-lock sistemom, bez ljepila, preko ravne podloge, i može se hodati isti dan. Računajte 10 odsto više od površine sobe zbog rezova.</p><p>SPC je jedini proizvod iz naše ponude koji se prodaje po kvadratu — 17,49 € po m². Za sobu od 20 m² to je oko 385 € sa deset odsto rezerve na rezove.</p><p>Zašto se uzima umjesto laminata: jezgro je mješavina kamenog praha i PVC-a, pa ne bubri od vode. Poplavljena mašina za veš na laminatu znači zamjenu poda, na SPC-u znači brisanje. Zato ide u kupatilo, kuhinju i hodnik, gdje laminat propada za nekoliko godina.</p><p>Dva formata. Daska 122×18 cm izgleda kao parket i ide u sobe i hodnike. Pločica 61,5×31 cm izgleda kao keramika i daje manje otpada pri rezanju u malim prostorijama, pa je bolja za kupatilo i toalet.</p><p>Podloga mora biti ravna — do 3 mm odstupanja na dužini od 2 m. Preko neravnog estriha se prvo ide samonivelirajućom masom, inače klik spojevi popuštaju. Postavlja se bez ljepila, plivajuće, i može se hodati isti dan. Radi i preko podnog grijanja, uz ograničenje temperature do 27 °C.</p>',
  'pu-kamen'         => '<p>PU kamen (poliuretanski kamen) je dekorativni kamen za zid – realistična imitacija prirodnog kamena bez težine i troškova pravog kamena. Set od 4 komada pokriva 1.74m². Idealan za akcentni zid iza TV-a, kamine, špalete i fasadne detalje – svuda gdje želite izgled kamena ili cigle.</p><p>Lagani paneli se jednostavno lijepe na zid i izgledaju kao pravi kamen. Vodootporni su i pogodni za unutrašnju i spoljnu primjenu. Dostupno u Make My Home Decor Podgorica, sa dostavom širom Crne Gore.</p><p>Poliuretanski kamen je lagana imitacija kamena i cigle. Prava kamena obloga traži nosivi zid i majstora, ova se lijepi kao panel i teži nekoliko puta manje, pa može i na gips i na staru oblogu.</p><p>U ponudi su tri formata: 240×60 cm (1,44 m² po komadu), 120×60 cm (0,72 m²) i set 290×60 cm (1,74 m²). Računajte pet odsto rezerve zbog rezanja i uklapanja šare. Najčešće se koristi na jednom akcentnom zidu, oko kamina, u hodniku, na stubovima i u ugostiteljskim prostorima gdje se traži rustičan izgled bez težine pravog kamena.</p><p>Poliuretanski kamen je najlakši način da se dobije izgled kamenog zida bez radova. Prava kamena obloga traži nosivi zid, majstora i nedjelju dana; ova se lijepi kao panel i teži nekoliko puta manje, pa može i na gips-karton.</p><p>Tri formata, računajte po pokrivenosti a ne po komadu: 240×60 cm pokriva 1,44 m², 120×60 cm pokriva 0,72 m², a set 290×60 cm pokriva 1,74 m². Za akcentni zid od 6 m² treba pet ploča od 240×60 uz pet odsto rezerve.</p><p>Šara se mora uklapati, zato se ploče prije lijepljenja razlože po podu i posloži se raspored — inače se ponavljanje uzorka vidi na zidu i odaje da nije pravi kamen. To je najvažniji korak i najčešće se preskoči.</p><p>Vodootporan je i može u kupatilo, oko kamina, na stub i na spoljni zid pod nadstrešnicom. Ne ide direktno na fasadu izloženu kiši i suncu bez zaštite. Za kamin ostavite razmak od ložišta prema uputstvu proizvođača peći.</p>',
  'mdf'              => '<p>MDF zidni paneli sa kaneliranom (rebrastom) površinom su moderna lamperija koja zidovima daje arhitektonski karakter i trodimenzionalnu dubinu. Precizno obrađeni, idealni za moderne i elegantne enterijere – dnevne sobe, spavaće sobe, recepcije i TV zidove.</p><p>Pogledajte MDF panele uživo u našem showroomu u Podgorici. Dostava dostupna širom Crne Gore.</p><p>MDF kanelirani panel je puna ploča sa izrezanim rebrima. Za razliku od PVC letvica, ovdje je rebro dio same ploče, pa je ivica oštrija a sjenka tvrđa — izgled je bliži stolarskoj izradi nego oblozi.</p><p>Dva formata: veliki 290×120 cm (3,48 m² po komadu, debljina 12 mm) i uži 280×60 cm (1,68 m², u varijantama 12 i 18 mm). Zbog debljine i težine MDF traži ravan zid i ozbiljnije ljepilo nego bambus panel. Nije za kupatilo ni druge vlažne prostorije — tu idu bambus ili SPC. Idealan je za dnevnu sobu, kancelariju, recepciju i zid iza televizora.</p><p>Cijena po kvadratu je oko 52 € u oba formata — uži panel 280×60 cm pokriva 1,68 m² i košta 87,99 €, veliki 290×120 cm pokriva 3,48 m² i košta 180 €. Za zid od 8 m² to je oko 420 €.</p><p>MDF je od svih naših obloga najbliži stolarskoj izradi. Rebro je izrezano u samoj ploči, pa je ivica oštra a sjenka tvrda — vidi se razlika u odnosu na PVC letvicu, naročito izbliza i pri bočnom svjetlu.</p><p>Ono što treba znati prije kupovine: ploča je debela 12 ili 18 mm i teška, pa traži ravan zid i jače ljepilo nego bambus panel. Na neravan zid se mora prvo poravnati podloga. I najvažnije — <strong>MDF ne ide u kupatilo</strong> ni u druge vlažne prostorije, jer upija vlagu i bubri. Za kupatilo idu bambus paneli, PU kamen ili SPC.</p><p>Ovi modeli se poručuju po narudžbi, ne drže se stalno na stanju. Rok se dogovara pri poručivanju — pozovite 069 105 222 da provjerite prije nego planirate radove.</p>',
  'flex-stone'       => '<p>Flex Stone je savitljivi kameni furnir koji se primjenjuje na ravne, zakrivljene i neravne površine. Pravi kamen u tankom, fleksibilnom obliku – idealno za fasade, stubove, lukove i nestandardne površine.</p><p>Jedinstveno rješenje dostupno u Make My Home Decor showroomu u Podgorici, sa dostavom širom Crne Gore.</p><p>Flex Stone je tanak sloj pravog kamena na savitljivoj podlozi. Za razliku od pločica, može da se savije — ide oko stuba, po zaobljenom zidu, preko ivice i na neravnu podlogu na kojoj kruta obloga ne bi legla.</p><p>Ploča je 120×60 cm i pokriva 0,72 m². Površina je prirodan kamen, pa nema dva ista komada i zid izgleda kao zidan, a ne kao štampan. Lijepi se ljepilom za kamen na ravnu i čvrstu podlogu. Pošto je pravi kamen, jednako dobro stoji i napolju – na fasadama, soklu, oko ulaza i na terasi, otporan na kišu, sunce i mraz. Unutra se koristi na akcentnim zidovima, u hodnicima, oko kamina i u ugostiteljskim prostorima.</p><p>Cijena po kvadratu ispada oko 51 € — ploča od 120×60 cm pokriva 0,72 m² i košta od 36,79 €. To je skuplje od panela, ali Flex Stone i nije zamjena za panel: to je pravi kamen, i koristi se tamo gdje panel ne može. Na stubu, oko luka, preko ivice, na zidu koji nije ravan. Kruta pločica bi tu pukla ili ostavila fugu koja se vidi.</p><p>Prije kupovine izmjerite površinu i dodajte pet odsto na rezove. Podloga mora biti čvrsta i suva — na svježi malter i na zid koji se ljušti ne ide. Lijepi se ljepilom za kamen, ne silikonom kao paneli. Reže se skalpelom ili makazama za lim, zavisno od debljine sloja.</p><p>Pošto je površina prirodan kamen, nema dva ista komada. To je prednost — zid izgleda zidan a ne štampan — ali znači i da uzorak iz showrooma neće biti identičan onome što stigne. Ako vam je važno da nijansa bude ujednačena, uzmite sve ploče iz iste serije odjednom.</p>',
  'classic'          => '<p>Classic zidni paneli imaju bezvremenski dizajn koji odgovara svakom enterijeru. Bijele i neutralne boje, jednostavna ugradnja i dugotrajan izgled. Ovo je najuniverzalnija kategorija u ponudi – ako ne želite izražen dekor, nego čist i miran zid koji neće izaći iz mode, Classic paneli su pravi izbor.</p><p>Površina je glatka ili blago strukturirana, u bijeloj i neutralnim nijansama koje vizuelno šire prostor. Zbog toga se najčešće koriste u manjim stanovima, hodnicima, kuhinjama i kupatilima, ali i u kancelarijama i čekaonicama gdje se traži čist, uredan izgled. Paneli su vodootporni, ne upijaju vlagu i lako se čiste, pa su praktična zamjena za krečenje zidova koji se često prljaju.</p><p>Classic paneli se odlično kombinuju sa 3D letvicama – ravna bijela podloga na jednom dijelu zida i vertikalne letvice na akcentnom dijelu daju moderan, slojevit izgled. Za završnu obradu ivica i spojeva preporučujemo aluminijum lajsne, koje pokrivaju rezove i daju profesionalan izgled bez gletovanja i farbanja.</p><p>Montaža je jednostavna: panel se lijepi silikonom direktno na ravan zid i siječe skalpelom, bez potkonstrukcije i bez majstora. Dostupno u Make My Home Decor showroomu u Podgorici (Vojvode Maša Đurovića 43, City Kvart), sa dostavom kurirskom službom širom Crne Gore. Za savjet i izračun količine pozovite 069 105 222.</p>',
];
$ogUrl    = $cat ? mmhUrlKategorije($cat) : 'https://makemyhome.me/products.html';
// Naslov po kategoriji. Ranije je svaka nosila "... – Zidni Paneli", pa je
// dvadeset stranica trazilo istu rijec od Googla i medjusobno se gusile.
// Sada svaka kategorija ima svoj izraz, a "zidni paneli" ostaje samo katalogu.
$catTitles = [
  'bambus-paneli'    => 'Bambus Paneli za Zid – Cijene i Modeli',
  'bambus-drveni'    => 'Drveni Paneli za Zid – Bambus Obloge',
  'bambus-tekstilni' => 'Tekstilni Paneli za Zid – Modeli i Cijene',
  'bambus-mermerni'  => 'Mermerni Paneli – Imitacija Mermera za Zid',
  'bambus-metalni'   => 'Metalni Paneli za Zid – Moderan Enterijer',
  'bambus-kozni'     => 'Kožni Paneli za Zid – Luksuzne Obloge',
  'classic'          => 'Classic Paneli – Jednobojne Obloge za Zid',
  '3d-letvice'       => '3D Letvice za Zid – Cijene i Dezeni',
  'akusticni-paneli' => 'Akustični Paneli – Zvučna Izolacija Zida',
  'aluminijum-lajsne'=> 'Aluminijum Lajsne za Panele – Profili',
  'spc-pod'          => 'SPC Vodootporni Pod – Cijena po m²',
  'pu-kamen'         => 'PU Dekorativni Kamen za Zid – Imitacija',
  'mdf'              => 'MDF Kanelirani Paneli – Rebrasti Zid',
  'flex-stone'       => 'Flex Stone – Savitljivi Kameni Furnir',
  'akcija'           => 'Akcija i Sniženja – Paneli na Popustu',
];

// Vodici koji tematski pripadaju kategoriji (unutrasnje povezivanje)
$sviVodici = [
  'paneli-za-kupatilo.html'            => 'Paneli za kupatilo — šta stvarno podnosi vlagu',
  'tv-zid.html'                        => 'TV zid od panela — kako se planira i koliko košta',
  'spc-ili-laminat.html'               => 'SPC pod ili laminat — šta je bolje za stan',
  'kako-izabrati-panele-po-prostoriji.html' => 'Kako izabrati panele po prostoriji',
  'akusticni-paneli-kancelarija.html'  => 'Akustični paneli u kancelariji — koliko smanjuju buku',
  'dostava-crna-gora.html'             => 'Dostava i montaža u Crnoj Gori',
];
$vodiciZaKat = [
  'bambus-paneli'    => ['kako-izabrati-panele-po-prostoriji.html', 'tv-zid.html', 'paneli-za-kupatilo.html'],
  'bambus-drveni'    => ['kako-izabrati-panele-po-prostoriji.html', 'tv-zid.html', 'dostava-crna-gora.html'],
  'bambus-tekstilni' => ['akusticni-paneli-kancelarija.html', 'tv-zid.html', 'kako-izabrati-panele-po-prostoriji.html'],
  'bambus-mermerni'  => ['paneli-za-kupatilo.html', 'tv-zid.html', 'kako-izabrati-panele-po-prostoriji.html'],
  'bambus-metalni'   => ['tv-zid.html', 'kako-izabrati-panele-po-prostoriji.html', 'dostava-crna-gora.html'],
  'bambus-kozni'     => ['tv-zid.html', 'akusticni-paneli-kancelarija.html', 'kako-izabrati-panele-po-prostoriji.html'],
  'classic'          => ['kako-izabrati-panele-po-prostoriji.html', 'paneli-za-kupatilo.html', 'dostava-crna-gora.html'],
  '3d-letvice'       => ['tv-zid.html', 'akusticni-paneli-kancelarija.html', 'kako-izabrati-panele-po-prostoriji.html'],
  'akusticni-paneli' => ['akusticni-paneli-kancelarija.html', 'tv-zid.html', 'dostava-crna-gora.html'],
  'aluminijum-lajsne'=> ['tv-zid.html', 'kako-izabrati-panele-po-prostoriji.html', 'dostava-crna-gora.html'],
  'spc-pod'          => ['spc-ili-laminat.html', 'paneli-za-kupatilo.html', 'dostava-crna-gora.html'],
  'pu-kamen'         => ['paneli-za-kupatilo.html', 'tv-zid.html', 'dostava-crna-gora.html'],
  'mdf'              => ['tv-zid.html', 'akusticni-paneli-kancelarija.html', 'kako-izabrati-panele-po-prostoriji.html'],
  'flex-stone'       => ['paneli-za-kupatilo.html', 'tv-zid.html', 'dostava-crna-gora.html'],
];
$vodiciOvdje = $cat ? ($vodiciZaKat[$cat] ?? []) : array_keys($sviVodici);

$pageTitle = $cat
  ? (($catTitles[$cat] ?? $catName) . ' | Make My Home Decor')
  : 'Zidni Paneli i Bambus Obloge | Make My Home Decor';
?>
<!DOCTYPE html>
<html lang="sr-ME">
<head><meta charset="utf-8">
  
    <!-- Stranica se servira sa /paneli/... odnosno /kategorija/..., dakle jedan
       nivo dublje. Bez ovoga bi se svaka relativna putanja (css, slike, linkovi,
       i one koje pravi JavaScript) trazila unutar tog foldera i vracala 404. -->
  <base href="https://makemyhome.me/">
  <script>/* Nova adresa /kategorija/<kljuc> nema ?category=, pa JS ovdje dobija koja je kategorija.
     Mora biti prije svake skripte koja ga cita. */
  window.__mmhCategory = <?= $cat !== '' ? json_encode($cat) : 'null' ?>;</script>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= htmlspecialchars($ogDesc) ?>">
  <meta property="og:title" content="<?= htmlspecialchars($ogTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($ogDesc) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= htmlspecialchars($ogUrl) ?>">
  <meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
  <meta property="og:image:width" content="<?= (int)$ogIzbor['w'] ?>">
  <meta property="og:image:height" content="<?= (int)$ogIzbor['h'] ?>">
  <meta property="og:locale" content="sr_ME">
  <meta property="og:site_name" content="Make My Home Decor">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= htmlspecialchars($ogTitle) ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($ogDesc) ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($ogImage) ?>">
  <link rel="canonical" href="<?= htmlspecialchars($ogUrl) ?>">
<?php if ($mmhTrazi !== '' || $cat === 'akcija'): ?>
  <meta name="robots" content="noindex, follow">
<?php endif; ?>
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
      { "@type": "ListItem", "position": 1, "name": "Početna", "item": "https://makemyhome.me/" },
      { "@type": "ListItem", "position": 2, "name": "<?= htmlspecialchars($catName) ?>", "item": "<?= htmlspecialchars($ogUrl) ?>" }
    ]
  }
  </script>
<?php
// $_allProds je vec ucitan gore, kod izbora slike za dijeljenje
/* Sest podtipova bambusa; koristi se za brojac i za pretragu unutar kisobrana.
   Sama kisobran stranica ne ispisuje proizvode — samo plocice (vidi nize). */
$_bambusCats = ['bambus-drveni','bambus-tekstilni','bambus-mermerni','bambus-kozni','bambus-metalni','classic'];
if (!$cat) {
  $_listProds = $_allProds;
} elseif ($cat === 'bambus-paneli') {
  $_listProds = array_values(array_filter($_allProds, fn($p) => in_array($p['category'] ?? '', $_bambusCats)));
} elseif ($cat === 'akcija') {
  // Virtuelna kategorija: svi proizvodi koji su na popustu, i na stanju.
  // Sortirano po visini popusta (najveci prvi) pa po nazivu.
  $_listProds = array_values(array_filter($_allProds, fn($p) =>
      (int)($p['discount'] ?? 0) > 0 && ($p['inStock'] ?? true) !== false));
  usort($_listProds, fn($a, $b) =>
      ((int)($b['discount'] ?? 0) <=> (int)($a['discount'] ?? 0))
      ?: strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')));
} else {
  $_listProds = array_values(array_filter($_allProds, fn($p) => ($p['category'] ?? '') === $cat));
}

/* ===== PRETRAGA (?search=) =====
   U WebSite schemi na pocetnoj stoji SearchAction koji Google-u obecava da se
   pretraga radi preko products.html?search=<pojam>. Taj parametar se do sada
   nigdje nije citao — stranica bi vratila 200 i prikazala CIO katalog. To je
   lazno deklarisana sposobnost: da Google prikaze polje za pretragu u
   rezultatima, kupac bi ukucao pojam i dobio nefiltriran spisak.
   Sada se parametar stvarno primjenjuje.

   Trazi se po imenu, sifri, opisu i istaknutoj recenici. Slova sa kvacicama se
   svode na obicna, pa "sivi" nalazi i "Sivi" i "sIvI", a "kozni" nalazi "Kožni".
   Rezultati pretrage nose noindex: to su beskonacne kombinacije adresa i nemaju
   sta da stoje u indeksu, a canonical i dalje pokazuje na cist katalog. */
if ($mmhTrazi !== '') {
    $mmhNorm = static function (string $t): string {
        $t = mb_strtolower($t, 'UTF-8');
        return strtr($t, ['č'=>'c','ć'=>'c','ž'=>'z','š'=>'s','đ'=>'dj','ǆ'=>'dz']);
    };
    $igla = $mmhNorm($mmhTrazi);
    $_listProds = array_values(array_filter($_listProds, function ($p) use ($igla, $mmhNorm) {
        $sijeno = $mmhNorm(($p['name'] ?? '') . ' ' . ($p['sku'] ?? '') . ' '
                         . strip_tags((string)($p['description'] ?? '')) . ' '
                         . strip_tags((string)($p['highlight'] ?? '')));
        return str_contains($sijeno, $igla);
    }));
}
// Politika povrata i uslovi dostave — isti za sve proizvode, pa se sastave
// jednom i upisu u svaku ponudu.
//
// Prvo su bili uklonjeni da se schema smanji sa 53 kB na 11,5 kB, uz pogresno
// obrazlozenje da ih Google cita sa stranice proizvoda. Search Console ih je
// trazio bas ovdje. Zatim su vraceni preko @graph i @id, sto je manje, ali
// Googleov primjer za ova polja pokazuje da se upisuju direktno — a sajt koji
// sest mjeseci nije izlazio nije mjesto za neprovjerena rjesenja. Zato ovako:
// 5 kB vise po stranici, ali bez ijedne nepoznanice.
$mmhPovrat = [
  '@type'                => 'MerchantReturnPolicy',
  'applicableCountry'    => 'ME',
  'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
  'merchantReturnDays'   => 7,
  'returnMethod'         => 'https://schema.org/ReturnByMail',
  'returnFees'           => 'https://schema.org/FreeReturn',
];
$mmhDostava = [
  '@type'               => 'OfferShippingDetails',
  'shippingRate'        => ['@type' => 'MonetaryAmount', 'value' => '20', 'currency' => 'EUR'],
  'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'ME'],
  'deliveryTime'        => [
    '@type'        => 'ShippingDeliveryTime',
    'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 2, 'unitCode' => 'DAY'],
    'transitTime'  => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 4, 'unitCode' => 'DAY'],
  ],
];
/* Spisak u strukturiranim podacima ide do 20 stavki. Granica postoji zbog
   velicine bloka (20 stavki je 7,2 kB; svih 39 na bambusu bilo bi oko 14 kB), a
   svaki proizvod ionako nosi punu schemu na svojoj stranici.
   VAZNO: numberOfItems nize MORA biti broj stvarno ispisanih stavki, ne ukupan
   broj proizvoda u kategoriji. Ranije je javljao 39 pa nabrojao 20 — Googleu je
   to netacan podatak, a netacan podatak u schemi rusi vjeru i u ostale. */
$_items = [];
foreach (array_slice($_listProds, 0, 20) as $i => $p) {
  $pOrig    = (float)($p['price'] ?? 0);
  $pDisc    = (int)($p['discount'] ?? 0);
  $pFinal   = $pDisc > 0 ? round($pOrig * (1 - $pDisc / 100), 2) : $pOrig;
  $pDesc    = mb_substr(strip_tags($p['highlight'] ?? $p['description'] ?? ''), 0, 200);
  $pItem = [
    '@type'       => 'Product',
    'name'        => $p['name'] ?? '',
    'description' => $pDesc,
    'url'         => mmhUrlProizvoda($p),
    'image'       => 'https://makemyhome.me/' . ($p['image'] ?? ''),
    'brand'       => ['@type' => 'Brand', 'name' => 'Make My Home Decor'],
    'sku'         => preg_replace('/\s+/', '-', trim($p['sku'] ?? $p['name'] ?? '')),
    'offers'      => [
      '@type'                  => 'Offer',
      // url i seller: Google ih za Merchant listings preporucuje uz svaku ponudu.
      // Stranica proizvoda ih je imala, spisak na kategoriji nije — pa je isti
      // proizvod na dva mjesta imao razlicito opisanu ponudu.
      'url'                    => mmhUrlProizvoda($p),
      'price'                  => (string)$pFinal,
      'priceCurrency'          => 'EUR',
      'seller'                 => ['@type' => 'Organization', 'name' => 'Make My Home Decor', 'url' => 'https://makemyhome.me'],
      // Google (Merchant listings) trazi i pocetak vazenja cijene uz priceValidUntil.
      // Popust ide po mjesecima, pa je pocetak prvi dan tekuceg mjeseca.
      'validFrom'      => date('Y-m-01'),
      'itemCondition'          => 'https://schema.org/NewCondition',
      'priceValidUntil'        => date('Y-m-t', strtotime('first day of next month')),
      'availability'           => ($p['inStock'] ?? true) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
      // Politika povrata i uslovi dostave — pozivaju se OZNAKOM, ne prepisuju.
      //
      // Ranije su bili ispisani u cjelini uz svaki proizvod: 800 B istog teksta
      // dvadeset puta po kategoriji. Zato su uklonjeni, uz obrazlozenje da ih
      // Google cita sa stranice proizvoda. To obrazlozenje je bilo netacno:
      // Search Console ih trazi bas ovdje ("Missing field hasMerchantReturnPolicy"
      // i "shippingDetails", 19 stavki na pu-kamen i flex-stone).
      //
      // Sastavljeni su jednom iznad petlje ($mmhPovrat, $mmhDostava) i upisuju se
      // u svaku ponudu u cjelini. Kraca varijanta preko @graph i @id je bila
      // probana i namjerno vracena: Googleov primjer za ova polja pokazuje da se
      // upisuju direktno, a ovo nije mjesto za neprovjereno rjesenje.
      // Cijena toga je velicina: spisak na bambusu je 27 kB. Google to cita bez
      // problema, ali ako se ikad bude smanjivalo, smanjuje se OVO, ne broj polja.
      'hasMerchantReturnPolicy' => $mmhPovrat,
      'shippingDetails'         => $mmhDostava,
    ],
  ];
  /* Ocjena se Google-u ne salje. Blok koji je to radio uklonjen je zajedno sa
     recenzijama sa cijelog sajta — nijedna nije bila od stvarnog kupca, a Google
     (Review snippet guidelines) trazi da ocjene dolaze od korisnika. */
  $_items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'item' => $pItem];
}
echo '<script type="application/ld+json">' . "\n";
echo json_encode([
  '@context'       => 'https://schema.org',
  '@type'          => 'ItemList',
  'name'           => $catName,
  'url'            => $ogUrl,
  'numberOfItems'  => count($_items),
  'itemListElement'=> $_items,
  // Bez JSON_PRETTY_PRINT: uvlake za 20 stavki su same po sebi nosile oko
  // trecinu velicine bloka. Google cita jednako, a izvorni kod stranice
  // postaje pregledan kad se otvori u alatu za provjeru.
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
echo "\n</script>\n";
?>
  <link rel="icon" type="image/x-icon" href="images/favicon.ico">
  <link rel="icon" type="image/png" href="images/favicon-512.png">
  <link rel="apple-touch-icon" sizes="512x512" href="images/favicon-512.png">
  <meta name="theme-color" content="#1a1a1a">
  <link rel="preload" href="fa/webfonts/fa-solid-900.woff2?v=aebfb638" as="font" type="font/woff2" crossorigin>
  <!-- Ikone se ucitavaju bez blokiranja: media="print" znaci da pregledac fajl
       preuzme ali ga ne ceka da bi iscrtao stranicu, a onload ga odmah vrati u
       upotrebu. Ikone su ukras — LCP element je tekst i ne smije da ceka na njih.
       Pravilo ispod cuva sirinu 1em za svaku ikonu dok CSS ne stigne, da se
       dugmad ne pomjere kad se ikone pojave (CLS ostaje 0). -->
  <style>i[class*="fa-"]{display:inline-block;width:1em;height:1em}</style>
  <link rel="stylesheet" href="fa/css/mmh-ikone.css?v=89e76a80" media="print" onload="this.media='all';this.onload=null">
  <noscript><link rel="stylesheet" href="fa/css/mmh-ikone.css?v=89e76a80"></noscript>
  <link rel="preload" href="fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="css/style-v6.css?v=9d767861">
  <style>
    @media(min-width:769px){.nav-menu{gap:0!important;flex-wrap:nowrap!important;}.nav-link{font-size:12px!important;padding:8px 5px!important;white-space:nowrap!important;}.logo{flex-shrink:0!important;}.logo-text .name,.logo-text .tagline{white-space:nowrap!important;}#desk-search-wrap{flex-shrink:0!important;margin-right:4px!important;}}
    /* ===== CATEGORY GRID ===== */
    .cat-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 22px;
      padding: 32px 0;
    }
    /* Moderne plocice: naslov/broj/strelica PREKO slike, kao na pocetnoj. */
    .cat-card {
      position: relative;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 8px 26px rgba(0,0,0,0.10);
      text-decoration: none;
      color: inherit;
      transition: transform 0.35s ease, box-shadow 0.35s ease;
      display: block;
      cursor: pointer;
    }
    .cat-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 18px 42px rgba(0,0,0,0.22);
    }
    .cat-card-img {
      aspect-ratio: 4 / 3;
      position: relative;
      overflow: hidden;
      background: #f3f3f3;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .cat-card-img img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.45s;
    }
    .cat-card:hover .cat-card-img img { transform: scale(1.07); }
    .cat-card-img > i { font-size: 46px; color: #1a1a1a; opacity: 0.45; }
    .cat-card-img::after {
      content: ""; position: absolute; inset: 0; z-index: 1; pointer-events: none;
      background: linear-gradient(to top, rgba(0,0,0,0.80) 0%, rgba(0,0,0,0.36) 34%, rgba(0,0,0,0) 64%);
    }
    .cat-card-icon {
      position: absolute; top: 12px; left: 12px; z-index: 3;
      width: 40px; height: 40px; border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 17px;
      background: rgba(0,0,0,0.5) !important;
      -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px);
      box-shadow: 0 4px 14px rgba(0,0,0,0.28);
    }
    .cat-card-body {
      position: absolute; left: 0; right: 0; bottom: 0; z-index: 2;
      padding: 18px 18px 16px;
      display: flex; flex-direction: column; gap: 8px;
    }
    .cat-card-info h2 { font-size: 20px; font-weight: 800; margin: 0; color: #fff; letter-spacing: -0.2px; text-shadow: 0 2px 10px rgba(0,0,0,0.45); }
    .cat-card-info p  { display: none; }
    .cat-card-foot {
      display: flex; align-items: center; justify-content: space-between;
      padding-top: 0; border-top: none;
    }
    .cat-card-count { font-size: 12.5px; font-weight: 700; color: rgba(255,255,255,0.88); }
    .cat-card-go { font-size: 13px; font-weight: 700; color: #fff; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
    .cat-card-go i { font-size: 11px; transition: transform 0.2s; }
    .cat-card:hover .cat-card-go i { transform: translateX(4px); }
    @media (max-width: 768px) { .cat-card-img { aspect-ratio: 16 / 10; } }
    /* ===== BACK BAR ===== */
    .back-bar {
      display: flex; align-items: center; gap: 16px;
      padding: 20px 0 10px;
    }
    .btn-back {
      display: inline-flex; align-items: center; gap: 8px;
      background: #1a1a1a; color: #fff; text-decoration: none;
      padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: 600;
      transition: background 0.2s;
    }
    .btn-back:hover { background: #333; }
    .back-bar h2 { font-size: 22px; font-weight: 800; color: #1a1a1a; }
    .back-bar .count-badge {
      background: #ffffff; color: #1a1a1a;
      padding: 4px 14px; border-radius: 20px; font-size: 13px; font-weight: 700;
    }
    /* TELEFON: bez praznog prostora ispod hero-a i bez stiskanja u jedan red */
    @media (max-width: 768px) {
      .products-section { padding: 22px 0 26px !important; }
      .back-bar {
        flex-wrap: wrap; align-items: center;
        gap: 10px; padding: 0 0 16px;
      }
      .btn-back { order: 1; padding: 9px 15px; font-size: 13px; }
      .back-bar .count-badge {
        order: 2; margin-left: auto;
        font-size: 12px; padding: 4px 11px; white-space: nowrap;
      }
      .back-bar h2 {
        order: 3; width: 100%;
        font-size: 20px; line-height: 1.25; margin: 0;
      }
      /* Manji razmaci sekcija ispod proizvoda (bila velika praznina do futera) */
      .cat-seo-text { margin-top: 26px !important; padding-top: 22px !important; }
      .cat-vodici { margin-top: 16px !important; padding-bottom: 22px !important; }
      #contact-cta { padding: 42px 0 !important; }
    }
    /* Izgled rasprodatih kartica je bio i ovdje, prepisan iz style-v6.css. Ova
       kopija stoji POSLIJE glavnog fajla, pa je uvijek pobjedjivala — izmjena u
       style-v6.css nije se vidjela bas na katalogu i kategorijama, gdje je i
       najvaznija. Obrisana; pravila su sada samo na jednom mjestu. */
  @media(max-width:768px){#desk-search-wrap{display:none!important;}}
  </style>
<style id="nav-fix">
@media(min-width:769px){
  .header-inner{flex-wrap:nowrap!important;}
  .logo{flex-shrink:0!important;margin-right:20px!important;}
  .logo-img{height:44px!important;}
  .logo-text .name{white-space:nowrap!important;font-size:16px!important;}
  .logo-text .tagline{white-space:nowrap!important;font-size:9px!important;}
  .nav-menu{gap:0!important;flex-wrap:nowrap!important;flex-shrink:1!important;margin-left:auto!important;}
  .nav-link{white-space:nowrap!important;font-size:12px!important;padding:8px 5px!important;}
  .nav-link.nav-cta{padding:7px 14px!important;margin-left:4px!important;}
  #desk-search-wrap{flex-shrink:0!important;margin-right:4px!important;}
}
</style>
  <!-- Google Analytics u rezimu BEZ KOLACICA (Consent Mode v2, trajno "denied").
       GA4 ne postavlja nijedan kolacic i ne cuva identifikator na uredjaju posjetioca,
       pa traka za saglasnost nije potrebna. Statistika i dalje stize u agregatnom obliku:
       posjete, izvori, najgledanije stranice, uredjaji, drzave. -->

<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('consent','default',{
    ad_storage:'denied', ad_user_data:'denied', ad_personalization:'denied',
    analytics_storage:'denied', functionality_storage:'granted',
    security_storage:'granted', wait_for_update:500
  });
  gtag("js", new Date());
  gtag("config", "G-4LLQCZ8CV4");
</script>
<script async src="https://www.googletagmanager.com/gtag/js?id=G-4LLQCZ8CV4"></script>
<style id="nav-wide">
/* Laptopovi 769–1599px: sve stavke MORAJU stati u red (Kontakt je ranije ispadao van ekrana) */
@media(min-width:769px) and (max-width:1599px){
  .header-inner{max-width:100%!important;padding-left:14px!important;padding-right:14px!important;}
  .nav-menu{gap:0!important;flex-wrap:nowrap!important;}
  .nav-link{font-size:11.5px!important;padding:8px 4px!important;letter-spacing:0!important;}
  .nav-link.nav-cta{padding:7px 11px!important;margin-left:3px!important;}
  .logo{margin-right:8px!important;}
  .logo-img{height:36px!important;}
  .logo-text .name{font-size:13.5px!important;}
  .logo-text .tagline{display:none!important;}
  #desk-search-wrap{width:150px!important;margin-right:4px!important;}
}
/* 769–1099px: previše stavki za jedan red — koristi se hamburger meni (kao na telefonu) */
@media(min-width:769px) and (max-width:1149px){
  .nav-menu{display:none!important;position:absolute!important;top:75px!important;left:0!important;right:0!important;
    background:#1a1a1a!important;flex-direction:column!important;padding:20px!important;gap:4px!important;
    border-top:1px solid rgba(0,0,0,0.2)!important;z-index:9999!important;max-height:calc(100vh - 90px)!important;max-height:calc(100dvh - 90px)!important;overflow-y:auto!important;}
  .nav-menu.open{display:flex!important;}
  .hamburger{display:flex!important;}
  .nav-link{width:100%!important;justify-content:center!important;font-size:14px!important;padding:11px 8px!important;}
  .nav-link.nav-cta{width:100%!important;margin-left:0!important;padding:11px 8px!important;}
  #mob-search-box{display:block!important;}
  #desk-search-wrap{display:none!important;}
  .logo-text .tagline{display:none!important;}
}
/* Široki ekrani: header koristi više prostora, stavke razmaknute */
@media(min-width:1600px){
  .header-inner{max-width:1560px!important;}
  .nav-link{font-size:13px!important;padding:8px 10px!important;}
  #desk-search-wrap{width:250px!important;}
}
@media(min-width:1700px){
  .header-inner{max-width:1720px!important;}
  .nav-link{font-size:13.5px!important;padding:8px 13px!important;}
}
/* Krupnije kartice na desktopu: FIKSNO 4 u redu (ne auto-fill koji je davao 5),
   uz siri kontejner — pa svaka kartica bude veca, a manje praznog sa strana.
   Vazi samo na stranicama kategorija/proizvoda (ovaj stil je u products.php). */
@media(min-width:1200px){
  .products-grid{ grid-template-columns:repeat(4,1fr); gap:26px; }
  .cat-grid{ grid-template-columns:repeat(3,1fr); }  /* 3 u redu — vece kartice kategorija */
  /* Kartice su sada sire (4 u redu), pa slika od 240px izgleda niska.
     Podizemo VISINU slike da dezen dodje do izrazaja — tekst ostaje isti.
     Vazi samo za mrezu proizvoda, ne dira srodne proizvode ni druge kartice. */
  .products-grid .product-img{ height:300px; }
}
@media(min-width:1400px){
  .page-hero .container, .products-section .container{ max-width:1600px; }
  .products-grid .product-img{ height:330px; }
}
@media(min-width:1750px){
  .page-hero .container, .products-section .container{ max-width:1780px; }
  .products-grid .product-img{ height:360px; }
}
</style>
<!-- Metricool tracker -->
<script>function loadScript(a){var b=document.getElementsByTagName("head")[0],c=document.createElement("script");c.type="text/javascript",c.src="https://tracker.metricool.com/resources/be.js",c.onreadystatechange=a,c.onload=a,b.appendChild(c)}loadScript(function(){beTracker.t({hash:"f3f16eeab045d55c3e7693f55ec9f70e"})});</script>
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1193508343328364');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=1193508343328364&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
<!-- Novogodišnji snijeg -->
<style>#mmh-snow{position:fixed;inset:0;pointer-events:none;z-index:9997;overflow:hidden}#mmh-snow i{position:absolute;top:-16px;color:#fff;font-style:normal;animation:mmh-fall linear infinite;text-shadow:0 0 4px rgba(180,210,255,.6)}@keyframes mmh-fall{to{transform:translateY(106vh) rotate(360deg)}}@media(prefers-reduced-motion:reduce){#mmh-snow{display:none}}</style>
<script>(function(){function go(){if(document.getElementById('mmh-snow'))return;var c=document.createElement('div');c.id='mmh-snow';c.setAttribute('aria-hidden','true');(document.body||document.documentElement).appendChild(c);for(var i=0;i<42;i++){var s=document.createElement('i');s.textContent='❄';s.style.left=(Math.random()*100)+'vw';s.style.fontSize=(Math.random()*14+8)+'px';s.style.opacity=(Math.random()*0.55+0.3);var d=(Math.random()*8+6);s.style.animationDuration=d+'s';s.style.animationDelay=(-Math.random()*d)+'s';c.appendChild(s);}}if(document.readyState!=='loading')go();else document.addEventListener('DOMContentLoaded',go);})();</script>
<!-- End Novogodišnji snijeg -->
</head>
<body>

<!-- ===== HEADER ===== -->
<header id="header">
  <div class="header-inner">
    <a href="/" class="logo">
      <img src="images/logo-transparent.png" alt="Make My Home Decor" class="logo-img" width="567" height="567">
      <div class="logo-text">
        <span class="name">Make My Home Decor</span>
        <span class="tagline">Dekorativni Bambus Paneli</span>
      </div>
    </a>

    <div id="desk-search-wrap" style="position:relative;flex-shrink:0;margin-left:auto;margin-right:8px;width:210px;">
      <div style="position:relative;">
        <i class="fas fa-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#1a1a1a;font-size:12px;pointer-events:none;"></i>
        <input id="desk-search-input" type="text" aria-label="Pretraga proizvoda" placeholder="Traži proizvod…" autocomplete="off"
          style="width:100%;box-sizing:border-box;padding:8px 10px 8px 30px;border-radius:20px;border:1.5px solid rgba(0,0,0,0.4);background:rgba(255,255,255,0.06);color:#fff;font-size:12px;font-family:inherit;outline:none;-webkit-appearance:none;transition:border-color .2s,background .2s;"
          onfocus="this.style.borderColor='rgba(0,0,0,0.85)';this.style.background='rgba(255,255,255,0.1)'"
          onblur="this.style.borderColor='rgba(0,0,0,0.4)';this.style.background='rgba(255,255,255,0.06)'">
      </div>
      <div id="desk-search-results" style="display:none;position:absolute;top:calc(100% + 6px);left:0;width:300px;background:#ffffff;border:1px solid rgba(0,0,0,0.12);border-radius:12px;overflow:hidden;max-height:420px;overflow-y:auto;box-shadow:0 12px 40px rgba(0,0,0,0.5);z-index:99999;"></div>
    </div>

        <nav id="nav-menu" class="nav-menu">
      <div id="mob-search-box" style="padding:4px 0 14px;width:100%;">
        <div style="position:relative;">
          <i class="fas fa-search" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#1a1a1a;font-size:14px;pointer-events:none;z-index:1;"></i>
          <input id="mob-search-input" type="text" aria-label="Pretraga proizvoda po imenu ili šifri" placeholder="Traži po imenu ili šifri…" autocomplete="off"
            style="width:100%;box-sizing:border-box;padding:12px 14px 12px 40px;border-radius:10px;border:1.5px solid rgba(0,0,0,0.18);background:#ffffff;color:#1a1a1a;font-size:15px;font-family:inherit;outline:none;-webkit-appearance:none;">
        </div>
        <div id="mob-search-results" style="display:none;margin-top:6px;border-radius:10px;overflow:hidden;max-height:52vh;overflow-y:auto;background:#ffffff;border:1px solid rgba(0,0,0,0.12);"></div>
      </div>
      <a href="/" class="nav-link">Početna</a>
      <a href="inspiracija.html" class="nav-link nav-insp">Inspiracija</a>
      <a href="/kategorija/bambus-paneli" class="nav-link">Bambus Paneli</a>
      <a href="/kategorija/3d-letvice" class="nav-link">3D Letvice</a>
      <a href="/kategorija/akusticni-paneli" class="nav-link">Akustični</a>
      <a href="/kategorija/mdf" class="nav-link">MDF</a>
      <a href="/kategorija/aluminijum-lajsne" class="nav-link">Alu Lajsne</a>
      <a href="/kategorija/pu-kamen" class="nav-link">PU Kamen</a>
      <a href="/kategorija/flex-stone" class="nav-link">Flex Stone</a>
      <a href="/kategorija/spc-pod" class="nav-link">SPC Pod</a>
      <a href="decor-box.html" class="nav-link">Decor Box</a>
      <a href="blog.html" class="nav-link">Blog</a>
      <a href="about.html" class="nav-link">O Nama</a>
      <a href="contact.html" class="nav-link nav-cta">Kontakt</a>
    </nav>
    <a href="korpa.html" class="cart-icon-btn" aria-label="Korpa" style="position:relative;display:flex;align-items:center;justify-content:center;width:40px;height:40px;color:#ffffff;font-size:18px;text-decoration:none;flex-shrink:0;margin-right:4px;">
      <i class="fas fa-shopping-cart"></i>
      <span class="cart-badge" style="display:none;position:absolute;top:3px;right:3px;background:#c0392b;color:#fff;border-radius:50%;width:17px;height:17px;font-size:9px;font-weight:700;align-items:center;justify-content:center;line-height:1;"></span>
    </a>
    <button id="hamburger" class="hamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>

<main id="sadrzaj">

<!-- ===== PAGE HERO ===== -->
<section class="page-hero">
  <div class="container">
    <div class="page-hero-content">
      <div class="breadcrumb" id="breadcrumb">
        <a href="/">Početna</a>
        <i class="fas fa-chevron-right"></i>
        <span id="breadcrumb-label"<?= $cat ? ' data-seo="1"' : '' ?>><?= $cat && isset($catNames[$cat]) ? htmlspecialchars($catNames[$cat]) : 'Proizvodi' ?></span>
      </div>
      <h1 class="section-title" id="page-title"<?= $cat && isset($catNames[$cat]) ? ' data-seo="1"' : '' ?>><?= $cat && isset($catNames[$cat])
        ? htmlspecialchars($catH1[$cat] ?? ($catNames[$cat] . ' – Zidni Paneli Podgorica'), ENT_QUOTES)
        : 'Zidni Paneli, Bambus Obloge i 3D Letvice u Podgorici' ?></h1>
      <?php
      /* Podnaslov po kategoriji. Do sada ga je server ispisivao samo u opstem
         obliku ("Kompletna kolekcija obloga...") na svih 14 kategorija, pa je
         Google na svakoj citao isti tekst; posjetilac je vidio pravi tekst jer
         ga JavaScript zamijeni. Sada ga ispise server, a JavaScript ga ne dira
         (data-seo="1"), pa je isti i za Google i za coveka. */
      $catPodnaslov = [
        'bambus-paneli'     => 'Odaberite tip panela',
        'bambus-drveni'     => 'Topla drvena tekstura bambusa – prirodan izgled koji unosi toplinu u svaki prostor',
        'bambus-tekstilni'  => 'Mekana tekstilna površina na bambus osnovi za sofisticiran i elegantan zid',
        'bambus-mermerni'   => 'Mermerni uzorak na bambus panelu – luksuz bez težine i cijene pravog mermera',
        'bambus-metalni'    => 'Metalni sjaj na bambus osnovi za moderan industrijski ili luksuzni enterijer',
        'bambus-kozni'      => 'Kožna površinska obrada za ekskluzivan i taktilno bogat zid',
        'classic'           => 'Klasični paneli s vremenski provjerenim uzorcima prilagođenim svakom stilu',
        '3d-letvice'        => 'Vertikalni rebrasti paneli koji igrom svjetla i sjene transformišu svaki ravni zid',
        'akusticni-paneli'  => 'Poboljšavaju akustiku i smanjuju buku, a pritom izgledaju kao pravi dekorativni element',
        'aluminijum-lajsne' => 'Profili za završne detalje, ivice i prelaze – savršena finalna tačka svakog enterijera',
        'spc-pod'           => 'Vodootporni laminatni pod koji izdrži kupatilo, kuhinju i svakodnevnu upotrebu',
        'pu-kamen'          => 'Laki poliuretanski paneli koji izgledaju kao pravi kamen, a teže mnogo manje',
        'mdf'               => 'Kaneliran medijapan koji zidovima daje arhitektonski karakter i trodimenzionalnu dubinu',
        'flex-stone'        => 'Savitljivi kameni furnir koji se primjenjuje na ravne, zakrivljene i neravne površine',
      ];
      $mmhPodnaslov = ($cat && isset($catPodnaslov[$cat])) ? $catPodnaslov[$cat] : '';
      ?>
      <p class="section-subtitle" id="page-subtitle"<?= $mmhPodnaslov ? ' data-seo="1"' : '' ?> style="margin-left:auto;margin-right:auto;text-align:center;">
        <?= $mmhPodnaslov
          ? htmlspecialchars($mmhPodnaslov, ENT_QUOTES)
          : 'Kompletna kolekcija obloga za zid u Podgorici — bambus paneli, 3D letvice, akustični paneli, MDF, PU kamen, Flex Stone i SPC podovi' ?>
      </p>
      <script>(function(){var p=new URLSearchParams(location.search),cat=(typeof window.__mmhCategory==='string'&&window.__mmhCategory)||p.get('cat')||p.get('category');if(!cat)return;var names={'bambus-paneli':'Bambus Paneli','bambus-drveni':'Drveni Paneli','bambus-tekstilni':'Tekstilni Paneli','bambus-mermerni':'Mermerni Paneli','bambus-metalni':'Metalni Paneli','bambus-kozni':'Kožni Paneli','3d-letvice':'3D Letvice','akusticni-paneli':'Akustični Paneli','aluminijum-lajsne':'Aluminijum Lajsne','spc-pod':'SPC Pod','pu-kamen':'PU Kamen','classic':'Classic Paneli','mdf':'MDF Paneli','flex-stone':'Flex Stone'};var subs={'bambus-paneli':'Odaberite tip panela','bambus-drveni':'Topla drvena tekstura bambusa – prirodan izgled koji unosi toplinu u svaki prostor','bambus-tekstilni':'Mekana tekstilna površina na bambus osnovi za sofisticiran i elegantan zid','bambus-mermerni':'Mermerni uzorak na bambus panelu – luksuz bez težine i cijene pravog mermera','bambus-metalni':'Metalni sjaj na bambus osnovi za moderan industrijski ili luksuzni enterijer','bambus-kozni':'Kožna površinska obrada za ekskluzivan i taktilno bogat zid','classic':'Klasični paneli s vremenski provjerenim uzorcima prilagođenim svakom stilu','3d-letvice':'Vertikalni rebrasti paneli koji igrom svjetla i sjene transformišu svaki ravni zid','akusticni-paneli':'Poboljšavaju akustiku i smanjuju buku, a pritom izgledaju kao pravi dekorativni element','aluminijum-lajsne':'Profili za završne detalje, ivice i prelaze – savršena finalna tačka svakog enterijera','spc-pod':'Vodootporni laminatni pod koji izdrži kupatilo, kuhinju i svakodnevnu upotrebu','pu-kamen':'Laki poliuretanski paneli koji izgledaju kao pravi kamen, a teže mnogo manje','mdf':'Kaneliran medijapan koji zidovima daje arhitektonski karakter i trodimenzionalnu dubinu','flex-stone':'Savitljivi kameni furnir koji se primjenjuje na ravne, zakrivljene i neravne površine'};var n=names[cat]||cat;var pt=document.getElementById('page-title');if(pt&&!pt.dataset.seo)pt.textContent=n;var b=document.getElementById('breadcrumb-label');if(b&&!b.dataset.seo)b.textContent=n;var s=document.getElementById('page-subtitle');if(s&&!s.dataset.seo)s.textContent=subs[cat]||'Pogledajte našu kolekciju';})();</script>
    </div>
  </div>
</section>

<!-- ===== MAIN CONTENT ===== -->
<section class="products-section">
  <div class="container">

    <?php
    /* Mreza kategorija se ranije punila tek JavaScriptom, pa je Googlebot na
       katalogu vidio prazninu — ni jedno ime kategorije, ni jedan opis, ni
       broj proizvoda. Sada je ispise server; JavaScript je vise ne dira.

       Sta ide u mrezu, po stranici:
         · katalog (nema $cat)      — sve glavne kategorije
         · roditeljska kategorija   — njene podkategorije, ODMAH VIDLJIVE
         · lisnata kategorija       — nista; mreza ostaje prazna i ugasena

       Ranije je i lisnata i roditeljska stranica dobijala svih 8 glavnih
       kategorija sa display:none. Na roditeljskoj ih je JavaScript zamjenjivao
       plocicama podkategorija i tek onda palio mrezu — iznad 39 vec iscrtanih
       proizvoda. Sve ispod se pomjeralo nadolje: CLS 0,517, pet puta iznad
       Googleovog praga. Uz to je Google u prvom prolazu citao 8 naslova tudjih
       kategorija, a 6 podkategorija bambusa nije vidio nikad jer su postojale
       samo poslije JavaScripta. */
    $catKfg = json_decode(@file_get_contents(__DIR__ . '/data/categories.json'), true) ?: [];
    $brojUKat = [];
    foreach ($_allProds as $pp) {
        $k = $pp['category'] ?? '';
        if ($k !== '') $brojUKat[$k] = ($brojUKat[$k] ?? 0) + 1;
    }
    $mmhKartice = [];
    if (!$cat) {
        $mmhKartice = $catKfg;
    } else {
        foreach ($catKfg as $ck) {
            if (($ck['id'] ?? '') === $cat && !empty($ck['subcategories'])) {
                $mmhKartice = $ck['subcategories'];
                break;
            }
        }
    }
    // Natpis u traci iznad: koliko podkategorija, odnosno koliko proizvoda.
    $mmhBrojka = '';
    if ($mmhTrazi !== '') {
        $n = count($_listProds);
        $mmhBrojka = $n === 0 ? 'nema rezultata' : ($n === 1 ? '1 rezultat' : $n . ' rezultata');
    } elseif ($cat) {
        $mmhBrojka = $mmhKartice
            ? count($mmhKartice) . ' podkategorija'
            : count($_listProds) . ' proizvoda';
    }
    ?>

    <!-- Back bar (vidljiv samo kad je kategorija otvorena) -->
    <div class="back-bar" id="back-bar"<?= $cat ? '' : ' style="display:none;"' ?>>
      <?php
      /* Dugme "nazad": na podkategoriji vodi na roditeljsku kategoriju, inace na
         katalog. Do sada je server uvijek ispisivao "Sve Kategorije" i adresu
         products.html, pa je JavaScript to mijenjao — Google je citao jedan
         link, posjetilac vidio drugi. */
      $mmhNazadAdr = '/products.html';
      $mmhNazadTxt = 'Sve Kategorije';
      if ($cat) {
          foreach ($catKfg as $ck) {
              foreach (($ck['subcategories'] ?? []) as $sub) {
                  if (($sub['id'] ?? '') === $cat) {
                      $mmhNazadAdr = '/kategorija/' . ($ck['id'] ?? '');
                      $mmhNazadTxt = $ck['name'] ?? 'Nazad';
                      break 2;
                  }
              }
          }
      }
      ?>
      <a href="<?= htmlspecialchars($mmhNazadAdr) ?>" class="btn-back"<?= $cat ? ' data-seo="1"' : '' ?>><i class="fas fa-arrow-left"></i> <?= htmlspecialchars($mmhNazadTxt) ?></a>
      <?php if ($cat): ?><h2 id="cat-title" data-seo="1"><?= htmlspecialchars($catName) ?></h2><?php endif; ?>
      <span class="count-badge" id="cat-count"><?= htmlspecialchars($mmhBrojka) ?></span>
    </div>

    <!-- Sadržaj (kategorije ili proizvodi) -->
    <div id="main-content">
      <div class="cat-grid" id="category-grid"<?= $mmhKartice ? '' : ' style="display:none;"' ?>>
        <?php
        foreach ($mmhKartice as $ck):
            $kid = $ck['id'] ?? '';
            if ($kid === '') continue;
            // Broj proizvoda: sama kategorija plus sve njene podkategorije
            $br = $brojUKat[$kid] ?? 0;
            foreach (($ck['subcategories'] ?? []) as $sub) $br += $brojUKat[$sub['id'] ?? ''] ?? 0;
            $prvaSlika = $ck['image'] ?? '';
            if ($prvaSlika === '') {
                foreach ($_allProds as $pp) {
                    if (($pp['category'] ?? '') === $kid && !empty($pp['image'])) { $prvaSlika = $pp['image']; break; }
                }
            }
        ?>
        <a href="/kategorija/<?= htmlspecialchars($kid) ?>" class="cat-card">
          <div class="cat-card-img">
            <?php if ($prvaSlika): ?>
            <img src="<?= htmlspecialchars(mmhThumb($prvaSlika)) ?>" alt="<?= htmlspecialchars(($ck['name'] ?? '') . ' – zidni paneli, Make My Home Decor Podgorica') ?>" loading="lazy"<?= mmhDimAtributi($prvaSlika) ?>>
            <?php endif; ?>
            <span class="cat-card-icon" style="background:#1a1a1a">
              <i class="<?= htmlspecialchars($ck['icon'] ?? 'fas fa-layer-group') ?>"></i>
            </span>
          </div>
          <div class="cat-card-body">
            <div class="cat-card-info">
              <h2><?= htmlspecialchars($ck['name'] ?? '') ?></h2>
              <p><?= htmlspecialchars($ck['description'] ?? '') ?></p>
            </div>
            <div class="cat-card-foot">
              <span class="cat-card-count"><?= $br ?> proizvoda</span>
              <span class="cat-card-go">Pogledaj <i class="fas fa-arrow-right"></i></span>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php
      /* Kisobran kategorija (Bambus Paneli) prikazuje SAMO plocice podkategorija.
         Ranije je ispod njih nabrajala i sve proizvode iz svih podtipova, pa su
         plocice gubile smisao — posjetilac bira tip, a roba je ionako vec sva
         ispisana ispod. Kad se trazi (?search=), spisak se prikazuje uvijek. */
      $mmhSamoPlocice = ($mmhKartice && $mmhTrazi === '');
      $mmhPrikaziMrezu = ($cat || $mmhTrazi !== '') && !$mmhSamoPlocice;
      ?>
      <?php if ($cat === 'flex-stone'): ?>
      <style>/* Flex Stone na telefonu: 1 kartica po redu (krupnije, da se kamen vidi) */
        @media(max-width:600px){ #products-container.products-grid{ grid-template-columns:1fr !important; gap:18px !important; } }</style>
      <?php endif; ?>
      <div class="products-grid" id="products-container" style="display:<?= $mmhPrikaziMrezu ? 'grid' : 'none' ?>;padding-top:20px;">
        <?php if ($mmhPrikaziMrezu): ?>
        <?php foreach ($_listProds as $p):
          $pO = (float)($p['price'] ?? 0);
          $pD = (int)($p['discount'] ?? 0);
          $pF = $pD > 0 ? round($pO * (1 - $pD / 100), 2) : $pO;
          $pHl = mb_substr(strip_tags($p['highlight'] ?? $p['description'] ?? ''), 0, 140);
        ?>
        <?php
          $pUrl  = '/' . mmhSlugProizvoda($p);
          $pKat  = $catNames[$p['category'] ?? ''] ?? '';
          $pJed  = $p['unit'] ?? 'kom';
          $pNema = ($p['inStock'] ?? true) === false;
          // Opisan alt: Google Images je za dekoraciju stvarni izvor posjeta,
          // a "Mystic Marble" sam po sebi ne govori nista o tome sta je na slici.
          $altBoja = '';
          foreach (($p['features'] ?? []) as $af) {
              if (str_starts_with($af, 'Boja:')) {
                  $altBoja = trim(preg_replace('/\s*\([^)]*\)\s*$/u', '', substr($af, 5)));
                  break;
              }
          }
          $altTxt = trim(($p['name'] ?? '') . ' – ' . ($pKat ?: 'zidni panel')
                    . ($altBoja ? ', ' . $altBoja : '') . ' | Make My Home Decor Podgorica');
        ?>
        <article class="product-card<?= $pNema ? ' out-of-stock' : '' ?>" data-ssr="1">
          <a href="<?= htmlspecialchars($pUrl) ?>" class="product-img" style="display:block;<?= trim((string)($p['image'] ?? '')) === '' ? 'background:#fff;' : '' ?>">
            <?php if (trim((string)($p['image'] ?? '')) !== ''): ?>
            <img src="<?= htmlspecialchars(mmhThumb($p['image'] ?? '')) ?>" alt="<?= htmlspecialchars($altTxt) ?>" loading="lazy"<?= mmhDimAtributi($p['image'] ?? '') ?>>
            <?php else: ?>
            <span class="product-img-placeholder" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;width:100%;height:100%;background:#fff;color:#c9ccd1;">
              <i class="fas fa-image" style="font-size:44px;"></i>
              <span style="font-size:12px;letter-spacing:.5px;color:#b3b7bd;">Slika uskoro</span>
            </span>
            <?php endif; ?>
            <?php if ($pD > 0 && !$pNema): ?>
            <div style="position:absolute;top:10px;right:10px;background:#c0392b;color:#fff;font-weight:800;font-size:13px;line-height:1;padding:6px 11px;border-radius:8px;z-index:4;">&minus;<?= $pD ?>%</div>
            <?php endif; ?>
<?php
            /* Oznaka zasto je proizvod izdvojen — "Najpopularniji", "Novo",
               "Preporucujemo". Vlasnik je upisuje u adminu, CSS za nju postoji
               odavno, ali je nijedna stranica koju ispisuje SERVER nije
               prikazivala; crtao ju je samo JavaScript, a listu proizvoda vise
               ne crta JavaScript. Zato je na "Istaknutim proizvodima" pisalo da
               su istaknuti, a nigdje zasto.
               "Samo za porucivanje" se ne prikazuje ovdje jer to nije razlog za
               isticanje nego nacin nabavke. */
            $oznaka = trim((string)($p['badge'] ?? ''));
            if ($oznaka !== '' && stripos($oznaka, 'ručivanje') === false && stripos($oznaka, 'rucivanje') === false):
            ?>
            <div class="product-badge <?= mmhBadgeKlasa($oznaka) ?>"><?= htmlspecialchars($oznaka) ?></div>
            <?php endif; ?>
            <?php if ($pNema): ?><div class="oos-tag">Rasprodato</div><?php endif; ?>
          </a>
          <div class="product-body">
            <?php if ($pKat && ($p['category'] ?? '') !== 'flex-stone'): ?><div class="product-category"><?= htmlspecialchars($pKat) ?></div><?php endif; ?>
            <h2 class="product-name"><a href="<?= htmlspecialchars($pUrl) ?>" style="color:inherit;"><?= htmlspecialchars($p['name'] ?? '') ?></a></h2>
            <?php if (!empty($p['sku'])): ?><div class="product-sku">Šifra: <strong><?= htmlspecialchars($p['sku']) ?></strong></div><?php endif; ?>
            <?php if ($pHl): ?><p class="product-desc"><?= htmlspecialchars($pHl) ?></p><?php endif; ?>
            <div class="product-footer">
              <div class="product-price">
                <?php if ((float)$pO <= 0): ?>
                  <span style="font-size:16px;font-weight:700;color:#8a8f98;font-family:var(--font-body);">Cijena na upit</span>
                <?php elseif ($pD > 0): ?>
                  <span style="text-decoration:line-through;color:#8a8f98;font-size:14px;font-weight:400;font-family:var(--font-body);display:block;line-height:1.2;"><?= number_format($pO, 2, ',', '.') ?> €</span>
                  <span style="color:#c0392b;font-size:clamp(20px,5.5vw,25px);font-weight:800;line-height:1.15;"><?= number_format($pF, 2, ',', '.') ?> €</span>
                  <span style="color:#666e7a;font-size:12px;font-weight:400;font-family:var(--font-body);"> / <?= htmlspecialchars($pJed) ?></span>
                <?php else: ?>
                  <?= number_format($pF, 2, ',', '.') ?> € <span>/ <?= htmlspecialchars($pJed) ?></span>
                <?php endif; ?>
              </div>
              <a href="<?= htmlspecialchars($pUrl) ?>" class="btn-card-detail">Detaljnije <i class="fas fa-arrow-right"></i></a>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php if ($cat && isset($catVodic[$cat])):
        [$vU,$vN,$vO] = $catVodic[$cat]; ?>
      <aside class="kat-vodic">
        <i class="fas fa-circle-info"></i>
        <div>
          <a href="<?= $vU ?>"><?= htmlspecialchars($vN) ?> &rsaquo;</a>
          <p><?= htmlspecialchars($vO) ?></p>
        </div>
      </aside>
      <?php endif; ?>
      <?php if ($cat && isset($catSeoText[$cat])): ?>
      <section class="cat-seo-text" style="max-width:860px;margin:56px auto 0;padding:32px 24px 8px;border-top:1px solid rgba(0,0,0,0.08);color:#555;line-height:1.8;font-size:15px;">
        <h2 style="font-size:1.3em;color:#1a1a1a;margin-bottom:18px;"><?= htmlspecialchars($catName) ?> u Crnoj Gori</h2>
        <?= $catSeoText[$cat] ?>
      </section>
      <?php elseif (!$cat): ?>
      <section class="cat-seo-text" style="max-width:860px;margin:56px auto 0;padding:32px 24px 8px;border-top:1px solid rgba(0,0,0,0.08);color:#555;line-height:1.8;font-size:15px;">
        <h2 style="font-size:1.3em;color:#1a1a1a;margin-bottom:18px;">Zidne obloge i paneli za zid u Crnoj Gori</h2>
        <p>Make My Home Decor je specijalizovana prodavnica dekorativnih zidnih obloga u <strong>Podgorici</strong>. U našem showroomu u City Kvartu na jednom mjestu možete vidjeti i opipati kompletnu ponudu – <strong>bambus zidne panele</strong> (drvene, tekstilne, mermerne, metalne i kožne), <strong>3D dekorativne letvice</strong>, <strong>akustične panele</strong>, <strong>MDF kanelirane panele</strong>, <strong>PU dekorativni kamen</strong>, <strong>Flex Stone</strong> savitljivi kameni furnir, <strong>aluminijum lajsne</strong> i <strong>SPC vodootporne podove</strong>.</p>
        <p>Bambus paneli dimenzija 280x122cm prekrivaju 3,42 m² po komadu, pa se veliki zid obnovi brzo i sa malo spojeva. Vodootporni su, otporni na buđ i vlagu, vatrootporni klase B1 i imaju UV zaštitu. Kao moderna zamjena za klasičnu <strong>lamperiju</strong>, montiraju se lijepljenjem – bez bušenja, letvica i majstora, a mogu se postaviti i preko starog maltera, gipsa ili pločica. Popularni su za <strong>TV zid</strong>, akcentni zid iza kreveta, kupatilo, kuhinju, hodnike, kao i za kafiće, restorane, hotele i poslovne prostore.</p>
        <p>Sve cijene su jasno navedene uz svaki proizvod, a na stranici proizvoda imate <strong>kalkulator</strong> koji na osnovu dimenzija zida izračuna potreban broj komada. Dostava kurirskom službom širom <strong>Crne Gore</strong> – Podgorica, Nikšić, Bar, Budva, Herceg Novi, Kotor, Tivat, Bijelo Polje, Berane i ostali gradovi, uz mogućnost plaćanja pouzećem ili ličnog preuzimanja u showroomu.</p>
        <p>Niste sigurni šta odgovara vašem prostoru? Pogledajte <a href="faq.html" style="color:#1a1a1a;font-weight:600;">česta pitanja</a> ili nas pozovite na <a href="tel:+38269105222" style="color:#1a1a1a;font-weight:600;">069 105 222</a> – savjetujemo bez obaveze. Arhitektama, dizajnerima i izvođačima nudimo posebne uslove kroz program <a href="decor-box.html" style="color:#1a1a1a;font-weight:600;">Decor Box</a>.</p>
      </section>
      <?php endif; ?>
      <?php if ($vodiciOvdje): ?>
      <section class="cat-vodici" style="max-width:860px;margin:34px auto 0;padding:26px 24px 32px;">
        <h2 style="font-size:1.15em;color:#1a1a1a;margin-bottom:16px;">Pročitajte prije kupovine</h2>
        <ul style="list-style:none;padding:0;margin:0;display:grid;gap:10px;">
          <?php foreach ($vodiciOvdje as $vf): if (!isset($sviVodici[$vf])) continue; ?>
          <li style="line-height:1.6;">
            <a href="<?= htmlspecialchars($vf) ?>" style="color:#1a1a1a;font-weight:600;display:inline-block;padding:4px 0;">
              <i class="fas fa-arrow-right" style="font-size:12px;color:#1a1a1a;margin-right:8px;"></i><?= htmlspecialchars($sviVodici[$vf]) ?>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
      <script>(function(){
        var p=new URLSearchParams(location.search),cat=p.get('cat')||p.get('category');
        if(!cat)return;
        var names={'bambus-paneli':'Bambus Paneli','bambus-drveni':'Drveni Paneli','bambus-tekstilni':'Tekstilni Paneli','bambus-mermerni':'Mermerni Paneli','bambus-metalni':'Metalni Paneli','bambus-kozni':'Kožni Paneli','3d-letvice':'3D Letvice','akusticni-paneli':'Akustični Paneli','aluminijum-lajsne':'Aluminijum Lajsne','spc-pod':'SPC Pod','pu-kamen':'PU Kamen','classic':'Classic Paneli','mdf':'MDF Paneli','flex-stone':'Flex Stone'};
        var n=names[cat]||cat;
        var isParent=cat==='bambus-paneli';
        // Show back-bar immediately
        var bb=document.getElementById('back-bar');if(bb)bb.style.display='flex';
        var ct=document.getElementById('cat-title');if(ct&&!ct.dataset.seo)ct.textContent=n;
        if(isParent){
          // Keep category-grid visible (skeleton cat-cards match subcategory layout)
        }else{
          // Leaf: hide cat-grid, show product skeletons.
          // Kosturi se crtaju SAMO ako server nije nista ispisao. Ovaj blok je
          // ranije bezuslovno prepisivao #products-container sa sest praznih
          // pravougaonika — isti kvar koji je na bambusu gasio 39 kartica, samo
          // uspavan: radi jedino na starim adresama sa ?cat=, a one 301-uju.
          var cg=document.getElementById('category-grid');if(cg&&!cg.querySelector('.cat-card'))cg.style.display='none';
          var pc=document.getElementById('products-container');
          if(pc&&!pc.querySelector('.product-card')){pc.style.display='grid';pc.innerHTML='<div class="loading-placeholder" style="height:360px;border-radius:16px;"></div>'.repeat(6);}
        }
      })();</script>
    </div>

  </div>
</section>

<!-- ===== CTA ===== -->
<section id="contact-cta" style="padding:80px 0;">
  <div class="container">
    <div class="cta-content" style="text-align:center;">
      <div class="gold-line" style="margin:0 auto 20px;"></div>
      <h2 class="section-title" style="color:#fff;">Ne nalazite šta Vam treba?</h2>
      <p class="section-subtitle" style="color:rgba(255,255,255,0.6);margin-left:auto;margin-right:auto;text-align:center;">
        Kontaktirajte nas – možemo nabaviti specifične materijale ili Vam pomoći u odabiru
      </p>
      <div class="cta-actions">
        <a href="contact.html" class="btn btn-primary btn-lg">
          <i class="fas fa-envelope"></i> Pošalji Upit
        </a>
        <a href="tel:+38269105222" class="btn btn-outline btn-lg">
          <i class="fas fa-phone"></i> 069 105 222
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ===== FOOTER ===== -->
</main>

<footer id="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="/" class="logo">
      <img src="images/logo-transparent.png" alt="Make My Home Decor" class="logo-img" width="567" height="567">
      <div class="logo-text">
        <span class="name">Make My Home Decor</span>
        <span class="tagline">Dekorativni Bambus Paneli</span>
      </div>
        </a>
        <p class="footer-desc">Premium zidni paneli i 3D letvice u Podgorici. Transformišite Vaš prostor.
        <span style="display:block;margin-top:16px;font-size:13px;font-weight:800;letter-spacing:3px;text-transform:uppercase;color:#1a1a1a;">&#9654; Zapratite nas</span>
        </p>
        <div class="footer-social">
          <a href="https://www.instagram.com/makemyhome.decor" target="_blank" rel="noopener" class="social-btn" title="Instagram"><i class="fab fa-instagram"></i></a>
          <a href="https://www.facebook.com/61571886302133" target="_blank" rel="noopener" class="social-btn" title="Facebook"><i class="fab fa-facebook-f"></i></a>
          <a href="https://wa.me/38269105222" target="_blank" rel="noopener" class="social-btn" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
          <a href="viber://contact?number=%2B38269105222" class="social-btn" title="Viber"><i class="fab fa-viber"></i></a>
          <a href="https://www.tiktok.com/@makemyhome.me" target="_blank" rel="noopener" class="social-btn" title="TikTok"><i class="fab fa-tiktok"></i></a>
          <a href="mailto:makemyhome.me@gmail.com" class="social-btn" title="Email"><i class="fas fa-envelope"></i></a>
        </div>
        <ul class="footer-contact-list footer-kontakt-brend">
          <li><i class="fas fa-map-marker-alt"></i><span>Vojvode Maša Đurovića 43, City Kvart, Podgorica</span></li>
          <li><i class="fas fa-phone"></i><span><a href="tel:+38269105222">069 105 222</a></span></li>
          <li><i class="fas fa-envelope"></i><span><a href="mailto:makemyhome.me@gmail.com">makemyhome.me@gmail.com</a></span></li>
          <li><i class="fas fa-clock"></i><span>Pon–Pet: 09:00–15:00 i 17:00–18:00 | Sub: 11:00–15:00</span></li>
        </ul>
      </div>
      <div>
        <h3 class="footer-title">Kategorije</h3>
        <!-- Ovaj spisak je ranije punio JavaScript, pa Googlebot na katalogu i
             svih 14 stranica kategorija nije vidio nijedan link kategorije u
             podnozju — 12 unutrasnjih veza po stranici je nedostajalo. -->
        <ul class="footer-links footer-links-grid" id="footer-cats">
          <li><a href="/kategorija/bambus-drveni"><i class="fas fa-chevron-right"></i> Drveni zidni paneli</a></li>
          <li><a href="/kategorija/bambus-tekstilni"><i class="fas fa-chevron-right"></i> Tekstilni zidni paneli</a></li>
          <li><a href="/kategorija/bambus-mermerni"><i class="fas fa-chevron-right"></i> Mermerni zidni paneli</a></li>
          <li><a href="/kategorija/bambus-metalni"><i class="fas fa-chevron-right"></i> Metalni zidni paneli</a></li>
          <li><a href="/kategorija/classic"><i class="fas fa-chevron-right"></i> Classic zidni paneli</a></li>
          <li><a href="/kategorija/bambus-kozni"><i class="fas fa-chevron-right"></i> Kožni zidni paneli</a></li>
          <li><a href="/kategorija/3d-letvice"><i class="fas fa-chevron-right"></i> 3D letvice za zid</a></li>
          <li><a href="/kategorija/akusticni-paneli"><i class="fas fa-chevron-right"></i> Akustični zidni paneli</a></li>
          <li><a href="/kategorija/aluminijum-lajsne"><i class="fas fa-chevron-right"></i> Aluminijum lajsne za panele</a></li>
          <li><a href="/kategorija/spc-pod"><i class="fas fa-chevron-right"></i> SPC vodootporni pod</a></li>
          <li><a href="/kategorija/pu-kamen"><i class="fas fa-chevron-right"></i> PU dekorativni kamen</a></li>
          <li><a href="/kategorija/mdf"><i class="fas fa-chevron-right"></i> MDF kanelirani paneli</a></li>
          <li><a href="/kategorija/flex-stone"><i class="fas fa-chevron-right"></i> Flex Stone kameni furnir</a></li>
        </ul>
      </div>
    </div>
    <nav class="footer-vodici" aria-label="Vodiči i savjeti">
      <span class="footer-vodici-nas">Vodiči i savjeti</span>
      <a href="paneli-za-kupatilo.html">Paneli za kupatilo</a>
      <a href="tv-zid.html">TV zid od panela</a>
      <a href="spc-ili-laminat.html">SPC pod ili laminat</a>
      <a href="akusticni-paneli-kancelarija.html">Akustični paneli u kancelariji</a>
      <a href="dostava-crna-gora.html">Dostava i montaža u Crnoj Gori</a>
    </nav>
    <div class="footer-bottom">
      <p>&copy; 2026 Make My Home Decor. Sva prava zadržana.</p>
      <p class="footer-pravne"><a href="uslovi.html">Uslovi kupovine</a><a href="reklamacije.html">Reklamacije i povrat</a><a href="privatnost.html">Politika privatnosti</a></p>
    </div>
  </div>
</footer>

<div id="whatsapp-float">
  <a href="https://wa.me/38269105222?text=Zdravo%2C%20zanima%20me%20vi%C5%A1e%20informacija%20o%20va%C5%A1im%20zidnim%20panelima." target="_blank" rel="noopener" aria-label="Kontaktirajte nas na WhatsApp">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="30" height="30" fill="white"><path d="M16 0C7.164 0 0 7.163 0 16c0 2.822.736 5.469 2.027 7.774L0 32l8.469-2.003A15.93 15.93 0 0 0 16 32c8.836 0 16-7.163 16-16S24.836 0 16 0zm0 29.333a13.27 13.27 0 0 1-6.771-1.856l-.485-.288-5.028 1.188 1.215-4.895-.316-.503A13.247 13.247 0 0 1 2.667 16C2.667 8.636 8.637 2.667 16 2.667S29.333 8.636 29.333 16 23.363 29.333 16 29.333zm7.27-9.907c-.398-.199-2.355-1.162-2.72-1.295-.365-.133-.63-.199-.896.199-.265.398-1.028 1.295-1.26 1.56-.232.265-.464.298-.862.1-.398-.199-1.681-.62-3.203-1.977-1.184-1.056-1.984-2.36-2.216-2.758-.232-.398-.025-.613.174-.811.178-.178.398-.465.597-.697.199-.232.265-.398.398-.663.133-.265.066-.497-.033-.696-.1-.199-.896-2.162-1.228-2.96-.323-.776-.651-.67-.896-.683l-.763-.013c-.265 0-.696.1-.1061.497-.365.398-1.393 1.362-1.393 3.322s1.427 3.854 1.626 4.119c.199.265 2.808 4.286 6.804 6.014.951.41 1.693.655 2.271.838.954.303 1.823.26 2.51.158.765-.114 2.355-.963 2.688-1.893.333-.93.333-1.727.232-1.893-.1-.165-.365-.265-.763-.464z"/></svg>
  </a>
  <span class="wa-tooltip">Pišite nam na WhatsApp</span>
</div>

<button id="scroll-top" aria-label="Nazad na vrh"><i class="fas fa-chevron-up"></i></button>

<script src="js/main-v4.js?v=252e9144"></script>
<script src="js/products.js?v=1513a070"></script>
<script src="js/cart.js?v=25285928"></script>
<script>
  initProductsPage();
</script>
<script src="js/analytics-events.js?v=9ec4537d" defer></script>
</body>
</html>
