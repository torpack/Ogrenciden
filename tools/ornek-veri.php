<?php
/**
 * Sunum ve deneme için örnek veri: öğrenci hesapları, fotoğraflı ilanlar, mesajlar,
 * değerlendirmeler, favoriler ve bir şikayet. Fotoğraflar ornek-veri/gorseller/ klasöründen kopyalanır
 * (kaynak ve lisanslar: ornek-veri/gorseller/KAYNAKLAR.md).
 *
 *   php tools/ornek-veri.php        örnek veriyi ekler (zaten varsa dokunmaz)
 *   php tools/ornek-veri.php --sil  sadece örnek veriyi siler, gerçek kayıtlara dokunmaz
 *
 * Örnek kayıtların id'leri sabit bir anahtardan türetilir; bu yüzden betik tekrar çalıştırılabilir
 * ve silme işlemi yalnızca bu kayıtları bulur. data/users.json hiç yoksa (yeni kurulum)
 * site ilk açılışta bu veriyi kendiliğinden yükler (includes/init.php).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && !defined('ROOT_DIR')) {
    http_response_code(404);
    exit;
}

const ORNEK_SIFRE_UYE   = 'ogrenci123';
const ORNEK_SIFRE_ADMIN = 'yonetici123';

/** Sabit anahtardan 12 haneli id (gecerli_id ile uyumlu) */
function ornek_id(string $anahtar): string
{
    return substr(hash('sha256', 'ogrenciden-ornek|' . $anahtar), 0, 12);
}

function ornek_kullanicilar(): array
{
    return [
        'admin'  => ['Demo Yönetici', 'yonetici@ogrenciden.test', 'admin', 40],
        'elif'   => ['Elif Yılmaz',   'elif@ogrenciden.test',     'uye',   35],
        'mert'   => ['Mert Kaya',     'mert@ogrenciden.test',     'uye',   30],
        'zeynep' => ['Zeynep Demir',  'zeynep@ogrenciden.test',   'uye',   28],
        'can'    => ['Can Öztürk',    'can@ogrenciden.test',      'uye',   25],
        'deniz'  => ['Deniz Aydın',   'deniz@ogrenciden.test',    'uye',   21],
        'ayse'   => ['Ayşe Çelik',    'ayse@ogrenciden.test',     'uye',   18],
    ];
}

/** anahtar => [sahip, kategori/alt, başlık, açıklama, fiyat, [görseller], kaç gün önce, durum] */
function ornek_ilanlar(): array
{
    return [
        'iphone13pro' => ['elif', 'elektronik/telefon', 'iPhone 13 Pro 128 GB, pil sağlığı %87',
            "Bir buçuk yıldır kullanıyorum, hep kılıf ve ekran koruyucuyla kullanıldı. Ekranda ve kasada çizik yok, Face ID ve kameralar sorunsuz. Kutusu ve faturası duruyor, yanında şeffaf kılıf veriyorum.\n\nKampüste (Balçova) elden teslim edebilirim.",
            28500, ['iphone-3.jpg', 'iphone-4.jpg'], 2, 'aktif'],
        'iphone13' => ['mert', 'elektronik/telefon', 'iPhone 13 mavi 128 GB',
            "Yeni telefon aldığım için satıyorum. Arka kamera çevresinde çok hafif kullanım izi var, ekran temiz. Pil sağlığı %84. Şarj kablosu ile birlikte.",
            21000, ['iphone-1.jpg'], 6, 'aktif'],
        'macbookm1' => ['zeynep', 'elektronik/bilgisayar', 'MacBook Air M1 8 GB / 256 GB altın',
            "Ders ve proje için kullandım, şarj döngüsü 212. Klavye ve ekran kusursuz, hiç tamir görmedi. Orijinal şarj aleti ve kutusu var. Yazılım bölümü öğrencileri için gayet yeterli, Xcode ve VS Code rahat çalışıyor.",
            24000, ['macbook-4.jpg', 'macbook-2.jpg', 'macbook-3.jpg'], 1, 'aktif'],
        'macbookm2' => ['can', 'elektronik/bilgisayar', 'MacBook Air M2 uzay grisi, garantili',
            "Mart 2026'da aldım, Apple garantisi devam ediyor. 8 çekirdek GPU, 512 GB SSD. Masada kullanıldığı için çok temiz. Takas düşünmüyorum.",
            33000, ['macbook-0.jpg'], 9, 'aktif'],
        'ipadair' => ['deniz', 'elektronik/tablet', 'iPad Air 5 + Magic Keyboard',
            "Not almak için aldım ama laptopa geçince pek kullanmadım. Klavye ile birlikte satıyorum, ayrı satmıyorum. Ekran koruyucu takılı, kutusu var.",
            19500, ['ipad-2.jpg'], 4, 'aktif'],
        'ps4' => ['can', 'elektronik/oyun', 'PlayStation 4 500 GB + 1 kol',
            "Yurtta arkadaşlarla oynadık, sorunsuz çalışıyor. Fanı geçen ay temizlettim, sessiz. HDMI ve güç kablosu dahil. İki oyun hediye (FIFA 23 ve GTA V).",
            6500, ['ps4-0.jpg', 'ps4-2.jpg'], 12, 'aktif'],
        'switch' => ['mert', 'elektronik/oyun', 'Nintendo Switch OLED değil, standart model',
            "Joy-Con'larda drift yok, dock ve şarj aleti dahil. Zelda kartuşu ile birlikte veriyorum. Ekran camında koruyucu var.",
            8000, ['switch-0.jpg'], 3, 'aktif'],
        'airpods2' => ['ayse', 'elektronik/ses', 'AirPods 2. nesil',
            "Kulaklıklar ve kutu çalışıyor, pil iyi durumda (yaklaşık 3,5 saat). Kutuda küçük çizikler var. Dezenfekte edilmiş şekilde teslim ederim.",
            2200, ['airpods-0.jpg'], 7, 'aktif'],
        'airpodspro' => ['elif', 'elektronik/ses', 'AirPods Pro 2 (USB-C), kutusunda',
            "Hediye geldi, iki kez kullandım. Yedek uçlar ve kutusu tam. Faturası yok ama seri numarasından garanti sorgulanabilir.",
            4300, ['airpods-1.jpg'], 0, 'aktif'],
        'bose' => ['zeynep', 'elektronik/ses', 'Bose QuietComfort 35 II gürültü engelleyici kulaklık',
            "Kütüphanede ders çalışırken hayat kurtarıyor. Kulak pedleri yeni değişti. Taşıma çantası ve kablosu ile birlikte.",
            4800, ['kulaklik-2.jpg'], 15, 'satildi'],
        'canon' => ['deniz', 'elektronik/aksesuar', 'Canon EOS 400D gövde (lens yok)',
            "Fotoğrafçılık kulübü için almıştım, gövde olarak satıyorum. Deklanşör sayısı düşük, sensör temiz. Batarya ve şarj aleti var, lens yok.",
            3500, ['kamera-0.jpg'], 10, 'aktif'],
        'oxford' => ['ayse', 'kitap/yabanci-dil', 'The Oxford English Dictionary (2. baskı, 1. cilt)',
            "Hazırlık yılında kullandım. Sayfalarda karalama ve not yok, sadece kapakta hafif yıpranma var. Mütercim tercümanlık öğrencilerine öneririm.",
            450, ['sozluk-1.jpg'], 14, 'aktif'],
        'purcell' => ['mert', 'kitap/ders-kitabi', 'Purcell - Electricity and Magnetism (Fizik 102)',
            "Berkeley Physics Course 2. cilt, ikinci baskı. Fizik 102 dersinde kaynak kitap olarak kullanılıyor. Birkaç sayfada kurşun kalemle not var.",
            600, ['ders2-4.jpg'], 5, 'aktif'],
        'roman' => ['zeynep', 'kitap/roman', 'İngilizce casusluk romanı, ciltsiz',
            "Okuma alışkanlığı kazanmak isteyenler için akıcı bir İngilizce roman. Bir kez okundu, sayfalar temiz.",
            150, ['roman-2.jpg'], 19, 'aktif'],
        'sandalye' => ['can', 'ev/mobilya', 'Ergonomik çalışma sandalyesi',
            "Yükseklik ayarı ve kolçaklar çalışıyor, tekerlekler sağlam. Evden taşındığım için satıyorum. Kampüse yakın oturanlara teslim edebilirim.",
            1800, ['sandalye-0.jpg'], 8, 'aktif'],
        'kettle' => ['ayse', 'ev/mutfak', 'Bosch cam su ısıtıcı 1,7 L',
            "Yurtta kullandım, kireç yok, düzenli temizlendi. Mavi LED ışıklı, otomatik kapanma çalışıyor.",
            650, ['kettle2-1.jpg', 'kettle2-2.jpg'], 3, 'aktif'],
        'kahve' => ['deniz', 'ev/beyaz-esya', 'Filtre kahve makinesi, 10 fincan',
            "Sabah dersleri için birebir. Cam sürahi çatlaksız, sıcak tutma plakası çalışıyor. Yanında yarım paket filtre kağıdı.",
            900, ['kahve-1.jpg'], 11, 'aktif'],
        'tencere' => ['elif', 'ev/mutfak', 'Çelik tencere, kapaklı (24 cm)',
            "Eve çıkacaklar için ideal. Altı kalın, indüksiyona uygun. Bir dönem kullanıldı.",
            350, ['tencere-0.jpg'], 20, 'aktif'],
        'bisiklet' => ['mert', 'vasita/bisiklet', 'Dağ bisikleti 26 jant, 21 vites',
            "Kampüs içinde ulaşım için kullandım. Vitesler ve frenler bakımlı, lastikler iki ay önce değişti. Kilit hediye.",
            7500, ['bisiklet-4.jpg'], 6, 'aktif'],
        'scooter' => ['can', 'vasita/scooter', 'Elektrikli scooter, 25 km menzil',
            "Katlanabilir, bataryası iyi durumda (tam şarjla yaklaşık 25 km). Ön far ve arka stop lambası çalışıyor. Şarj aleti dahil.",
            9000, ['scooter2-1.jpg'], 0, 'onay_bekliyor'],
        'gitar' => ['zeynep', 'spor/muzik', 'Akustik gitar + kılıf ve askı',
            "Başlangıç için çok iyi, telleri yeni değişti. Sapı düz, perdelerde aşınma yok. Yumuşak kılıf, askı ve iki pena hediye.",
            3200, ['gitar-2.jpg', 'gitar-4.jpg'], 2, 'aktif'],
        'dambil' => ['deniz', 'spor/fitness', 'Dambıl seti (1, 2, 3 ve 5 kg çiftler)',
            "Evde spor için aldım. Kaplamalı, kaymayan model. Dört çift birlikte satılıyor.",
            1200, ['dambil-3.jpg', 'dambil-4.jpg'], 13, 'aktif'],
        'cadir' => ['ayse', 'spor/kamp', '4 kişilik kamp çadırı',
            "İki kez kampta kullanıldı, yırtık ya da delik yok. Çift katmanlı, yağmurda su almadı. Kazıklar ve taşıma çantası tam.",
            2500, ['cadir-0.jpg'], 9, 'aktif'],
        'kampcanta' => ['elif', 'spor/kamp', 'Kamp ve trekking sırt çantası 60 L',
            "Bel ve göğüs kemerli, sırtı terletmeyen file panelli. Yağmurluğu üstünde. Erasmus yolculuğunda bavul yerine de kullandım.",
            1400, ['canta-1.jpg'], 16, 'aktif'],
        'laptopcanta' => ['mert', 'giyim/canta', 'Hırsızlık önleyici laptop sırt çantası',
            "15,6 inç laptop bölmesi var, fermuarlar sırta bakıyor. USB şarj çıkışı mevcut. Gri renk, çok temiz.",
            750, ['canta-2.jpg', 'canta-4.jpg'], 4, 'aktif'],
        'kotceket' => ['zeynep', 'giyim/kadin', 'Kot ceket, M beden',
            "Birkaç kez giyildi, rengi solmadı. Bol kalıp, unisex de kullanılabilir.",
            400, ['ceket-0.jpg'], 7, 'aktif'],
        'mont' => ['can', 'giyim/erkek', 'Kışlık ekose mont, L beden',
            "İçi kürklü, çok sıcak tutuyor. Yakası kadife. Kuru temizlemeden yeni geldi.",
            600, ['mont-0.jpg'], 5, 'aktif'],
        'boya' => ['deniz', 'spor/kirtasiye', 'Kuru boya kalem seti, kalemlikle',
            "Mimarlık ve tasarım öğrencileri için. Kalemlerin çoğu neredeyse yeni. Turuncu kalemlik dahil.",
            200, ['kalem-3.jpg'], 1, 'aktif'],
        'amiga' => ['ayse', 'elektronik/bilgisayar', 'Retro Amiga 500 seti (koleksiyonluk)',
            "Babamdan kaldı, çalışır durumda. Monitör, klavye, fare ve disket sürücüsü birlikte. Koleksiyonculara ve retro oyun sevenlere.",
            5000, ['monitor-0.jpg'], 17, 'aktif'],
    ];
}

/** anahtar => [ilan, alıcı, [[gönderen 'a'|'s', metin, kaç saat önce], ...]] */
function ornek_sohbetler(): array
{
    return [
        'm1' => ['macbookm1', 'mert', [
            ['a', 'Merhaba, MacBook hâlâ satılık mı?', 20],
            ['s', 'Merhaba, evet satılık 🙂', 19],
            ['a', 'Pil sağlığı yüzde kaç acaba?', 19],
            ['s', 'Yüzde 91, ekran görüntüsünü de atabilirim.', 18],
            ['a', 'Yarın öğlen kampüste bakabilir miyim?', 3],
        ]],
        'm2' => ['ps4', 'elif', [
            ['a', 'PS4 için 6000 olur mu?', 30],
            ['s', 'Oyunlar da dahil olduğu için 6250 son diyebilirim.', 28],
            ['a', 'Tamamdır, anlaştık. Cuma uygun musun?', 27],
        ]],
        'm3' => ['bose', 'ayse', [
            ['a', 'Kulaklığı almak istiyorum, pazarlık payı var mı?', 200],
            ['s', 'Çok az, 4800 diyelim.', 199],
            ['a', 'Tamam, yarın kütüphane önünde buluşalım.', 198],
            ['s', 'Teşekkürler, iyi kullanımlar!', 170],
        ]],
    ];
}

/** [satıcı, değerlendiren, puan, yorum, kaç gün önce] */
function ornek_degerlendirmeler(): array
{
    return [
        ['zeynep', 'ayse', 5, 'Kulaklık anlatıldığı gibi tertemizdi, çok ilgili bir satıcı.', 6],
        ['zeynep', 'mert', 5, 'Hızlı cevap verdi, buluşmaya zamanında geldi.', 3],
        ['can', 'elif', 4, 'Ürün güzeldi, teslimat biraz gecikti ama sorun olmadı.', 4],
        ['mert', 'deniz', 5, 'Kitap neredeyse yeni gibiydi, teşekkürler!', 9],
        ['ayse', 'can', 4, 'Sorunsuz alışveriş.', 2],
    ];
}

/** Kullanıcı => favorilediği ilanlar */
function ornek_favoriler(): array
{
    return [
        'mert'   => ['macbookm1', 'gitar', 'cadir'],
        'elif'   => ['ps4', 'switch', 'macbookm1', 'bisiklet'],
        'ayse'   => ['macbookm1', 'iphone13pro'],
        'deniz'  => ['gitar', 'macbookm2'],
        'can'    => ['ipadair'],
        'zeynep' => ['kampcanta'],
    ];
}

function ornek_tarih(float $saat_once): string
{
    return date('c', time() - (int)round($saat_once * 3600));
}

/** Örnek veriyi ekler. Zaten yüklüyse null döner. */
function ornek_veri_yukle(): ?array
{
    $kullanicilar = kullanicilar();
    $varolan = array_column($kullanicilar, 'id');
    if (in_array(ornek_id('k:elif'), $varolan, true)) {
        return null;
    }
    $epostalar = array_column($kullanicilar, 'email');
    $kid = [];
    foreach (ornek_kullanicilar() as $a => [$ad, $email, $rol, $gun]) {
        $kid[$a] = ornek_id("k:$a");
        if (in_array($email, $epostalar, true)) continue; // aynı e-postayla gerçek bir hesap varsa ezme
        $kullanicilar[] = [
            'id'         => $kid[$a],
            'ad'         => $ad,
            'email'      => $email,
            'sifre_hash' => password_hash($rol === 'admin' ? ORNEK_SIFRE_ADMIN : ORNEK_SIFRE_UYE, PASSWORD_DEFAULT),
            'rol'        => $rol,
            'engelli'    => false,
            'olusturma'  => ornek_tarih($gun * 24),
            'favoriler'  => array_map(fn($i) => ornek_id("i:$i"), ornek_favoriler()[$a] ?? []),
        ];
    }
    json_yaz(USERS_FILE, $kullanicilar);

    $gorsel_klasoru = ROOT_DIR . '/ornek-veri/gorseller';
    $ilan_sayisi = 0;
    foreach (ornek_ilanlar() as $a => [$sahip, $kat, $baslik, $aciklama, $fiyat, $gorseller, $gun, $durum]) {
        [$ana, $alt] = explode('/', $kat);
        $id = ornek_id("i:$a");
        $adlar = [];
        foreach ($gorseller as $dosya) {
            $kaynak = "$gorsel_klasoru/$dosya";
            if (!is_file($kaynak)) continue;
            if (!is_dir(ilan_img_klasoru($id))) mkdir(ilan_img_klasoru($id), 0775, true);
            $ad = substr(hash('sha256', "$id|$dosya"), 0, 16) . '.jpg';
            copy($kaynak, ilan_img_klasoru($id) . '/' . $ad);
            $adlar[] = $ad;
        }
        // Saat, aynı gün açılan ilanların sırası karışmasın diye ilana göre kaydırılır
        $olusturma = ornek_tarih($gun * 24 + 1 + $ilan_sayisi * 0.37);
        $ilan = [
            'id'           => $id,
            'sahip_id'     => $kid[$sahip],
            'baslik'       => $baslik,
            'aciklama'     => $aciklama,
            'fiyat'        => $fiyat,
            'kategori'     => $ana,
            'alt_kategori' => $alt,
            'durum'        => $durum,
            'gorseller'    => $adlar,
            'olusturma'    => $olusturma,
        ];
        if ($durum === 'satildi') $ilan['satis_tarihi'] = ornek_tarih(170);
        ilan_kaydet($ilan);
        $ilan_sayisi++;
    }

    foreach (ornek_sohbetler() as [$ilan_a, $alici, $mesajlar]) {
        $ilan = ilan_getir(ornek_id("i:$ilan_a"));
        $sid  = sohbet_id($ilan['id'], $kid[$alici]);
        $liste = [];
        foreach ($mesajlar as $i => [$kim, $metin, $saat]) {
            $liste[] = [
                'id'          => ornek_id("m:$sid:$i"),
                'gonderen_id' => $kim === 'a' ? $kid[$alici] : $ilan['sahip_id'],
                'metin'       => $metin,
                'tarih'       => ornek_tarih($saat),
            ];
        }
        $son = end($liste);
        // Son mesajı gönderen okumuş sayılır; karşı taraf son mesajı henüz görmedi (rozet çıksın)
        $okunan = [$son['gonderen_id'] => count($liste)];
        $karsi  = $son['gonderen_id'] === $ilan['sahip_id'] ? $kid[$alici] : $ilan['sahip_id'];
        $okunan[$karsi] = count($liste) - 1;
        json_yaz(sohbet_dosyasi($sid), [
            'id'          => $sid,
            'ilan_id'     => $ilan['id'],
            'ilan_baslik' => $ilan['baslik'],
            'satici_id'   => $ilan['sahip_id'],
            'alici_id'    => $kid[$alici],
            'olusturma'   => $liste[0]['tarih'],
            'guncelleme'  => $son['tarih'],
            'okunan'      => $okunan,
            'mesajlar'    => $liste,
        ]);
    }

    $degerlendirmeler = degerlendirmeler();
    foreach (ornek_degerlendirmeler() as $i => [$satici, $kim, $puan, $yorum, $gun]) {
        $degerlendirmeler[] = [
            'id'               => ornek_id("d:$i"),
            'satici_id'        => $kid[$satici],
            'degerlendiren_id' => $kid[$kim],
            'puan'             => $puan,
            'yorum'            => $yorum,
            'tarih'            => ornek_tarih($gun * 24),
        ];
    }
    json_yaz(DEGERLENDIRME_FILE, $degerlendirmeler);

    // Yönetim panelinde görünsün diye açık bir şikayet
    $sikayetler = sikayetler();
    $amiga = ilan_getir(ornek_id('i:amiga'));
    $sikayetler[] = [
        'id'              => ornek_id('s:0'),
        'ilan_id'         => $amiga['id'],
        'ilan_baslik'     => $amiga['baslik'],
        'sahip_id'        => $amiga['sahip_id'],
        'sikayet_eden_id' => $kid['deniz'],
        'neden'           => 'yaniltici',
        'aciklama'        => 'Fotoğraf internetten alınmış gibi duruyor, gerçek ürün olup olmadığını kontrol edebilir misiniz?',
        'durum'           => 'acik',
        'tarih'           => ornek_tarih(30),
    ];
    json_yaz(SIKAYET_FILE, $sikayetler);

    return ['kullanici' => count($kid), 'ilan' => $ilan_sayisi];
}

/** Sadece örnek kayıtları siler. Silinen ilan sayısını döner. */
function ornek_veri_sil(): int
{
    $kidler = array_map(fn($a) => ornek_id("k:$a"), array_keys(ornek_kullanicilar()));
    $n = 0;
    foreach (array_keys(ornek_ilanlar()) as $a) {
        if (ilan_sil(ornek_id("i:$a"))) $n++;
    }
    foreach (glob(SOHBET_DIR . '/*.json') ?: [] as $dosya) {
        $s = json_oku($dosya, null);
        if (is_array($s) && (in_array($s['satici_id'] ?? '', $kidler, true) || in_array($s['alici_id'] ?? '', $kidler, true))) {
            unlink($dosya);
        }
    }
    json_yaz(DEGERLENDIRME_FILE, array_values(array_filter(degerlendirmeler(),
        fn($d) => !in_array($d['satici_id'], $kidler, true) && !in_array($d['degerlendiren_id'], $kidler, true))));
    json_yaz(SIKAYET_FILE, array_values(array_filter(sikayetler(),
        fn($s) => !in_array($s['sahip_id'], $kidler, true) && !in_array($s['sikayet_eden_id'], $kidler, true))));
    json_yaz(USERS_FILE, array_values(array_filter(kullanicilar(), fn($k) => !in_array($k['id'], $kidler, true))));
    return $n;
}

// Komut satırından doğrudan çalıştırıldıysa (init.php'den dahil edilince sadece fonksiyonlar tanımlanır)
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require dirname(__DIR__) . '/includes/init.php';
    if (in_array('--sil', $argv, true)) {
        $n = ornek_veri_sil();
        echo "Örnek veri silindi ($n ilan).\n";
    } else {
        $sonuc = ornek_veri_yukle();
        echo $sonuc === null
            ? "Örnek veri zaten yüklü. Yeniden yüklemek için önce: php tools/ornek-veri.php --sil\n"
            : "Örnek veri eklendi: {$sonuc['kullanici']} hesap, {$sonuc['ilan']} ilan. Giriş bilgileri README'de (Deneme hesapları).\n";
    }
    exit(0);
}
