<?php
declare(strict_types=1);

/* ---------- Genel ---------- */

/** HTML çıktısı için kaçış */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function yonlendir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function yeni_id(): string
{
    return bin2hex(random_bytes(6)); // 12 karakter hex
}

function gecerli_id(string $id): bool
{
    return (bool)preg_match('/^[a-f0-9]{12}$/', $id);
}

/* ---------- Flash mesajlar ---------- */

function flash(string $tip, string $mesaj): void
{
    $_SESSION['flash'][] = ['tip' => $tip, 'mesaj' => $mesaj];
}

function flash_al(): array
{
    $m = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $m;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_alan(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_dogrula(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Geçersiz form isteği. Sayfayı yenileyip tekrar deneyin.');
    }
}

/* ---------- JSON okuma / yazma ---------- */

/**
 * JSON dosyasını okur. Dosya hiç yoksa (yeni kurulum) $varsayilan döner.
 * Dosya VAR ama okunamıyor ya da JSON bozuksa boş liste döndürmez, işlemi durdurur:
 * aksi halde sonraki ilk kayıt "boş liste + yeni kayıt" yazıp bütün veriyi silerdi.
 */
function json_oku(string $dosya, mixed $varsayilan = []): mixed
{
    if (!is_file($dosya)) {
        return $varsayilan;
    }
    $fp = @fopen($dosya, 'r');
    if (!$fp) {
        veri_dosyasi_hatasi($dosya, 'dosya açılamadı');
    }
    flock($fp, LOCK_SH);
    $icerik = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    if ($icerik === false) {
        veri_dosyasi_hatasi($dosya, 'dosya okunamadı');
    }
    return json_coz($icerik, $dosya) ?? $varsayilan;
}

/** Dosyadan okunan metni çözer; bozuksa veri_dosyasi_hatasi ile durur. */
function json_coz(string $icerik, string $dosya): mixed
{
    $veri = json_decode($icerik, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        veri_dosyasi_hatasi($dosya, trim($icerik) === '' ? 'dosya boş' : 'JSON bozuk (' . json_last_error_msg() . ')');
    }
    return $veri;
}

/**
 * Veri dosyası okunamadığında: hiçbir şey yazmadan durur ve anlaşılır bir hata gösterir.
 * Dosya olduğu gibi kalır; düzeltilince (ya da yedekten geri konunca) site kaldığı yerden devam eder.
 */
function veri_dosyasi_hatasi(string $dosya, string $neden): never
{
    $goreli = str_replace('\\', '/', substr($dosya, strlen(ROOT_DIR) + 1));
    error_log("Ogrenciden: veri dosyası okunamadı: $goreli ($neden)");
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Veri dosyası okunamadı: $goreli ($neden). Hiçbir şey değiştirilmedi.\n");
        exit(1);
    }
    while (ob_get_level()) ob_end_clean();
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    exit('<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Veri okunamadı · ' . SITE_ADI . '</title></head>'
        . '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:12vh auto;padding:0 1.25rem;line-height:1.55;color:#1d1d1f">'
        . '<h1 style="font-size:1.4rem">Veri dosyası okunamadı</h1>'
        . '<p><code>' . e($goreli) . '</code> dosyası okunamadı: ' . e($neden) . '.</p>'
        . '<p>Verilerinizin silinmemesi için işlem durduruldu ve <strong>hiçbir şey kaydedilmedi</strong>. '
        . 'Dosyayı düzeltin ya da yedekten geri koyun, ardından sayfayı yenileyin.</p>'
        . '</body></html>');
}

function json_yaz(string $dosya, mixed $veri): bool
{
    // Geçersiz UTF-8 karakterler yüzünden json_encode başarısız olup dosyayı boşaltmasın
    $json = json_encode(
        $veri,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
    );
    return file_put_contents($dosya, $json, LOCK_EX) !== false;
}

/* ---------- Kullanıcılar (data/users.json) ---------- */

function kullanicilar(): array
{
    return json_oku(USERS_FILE, []);
}

function kullanici_bul_email(string $email): ?array
{
    $email = mb_strtolower(trim($email));
    foreach (kullanicilar() as $k) {
        if ($k['email'] === $email) {
            return $k;
        }
    }
    return null;
}

function kullanici_bul_id(string $id): ?array
{
    foreach (kullanicilar() as $k) {
        if ($k['id'] === $id) {
            return $k;
        }
    }
    return null;
}

function kullanici_ekle(string $ad, string $email, string $sifre, string $rol = 'uye'): array
{
    $liste = kullanicilar();
    $kullanici = [
        'id'         => yeni_id(),
        'ad'         => trim($ad),
        'email'      => mb_strtolower(trim($email)),
        'sifre_hash' => password_hash($sifre, PASSWORD_DEFAULT),
        'rol'        => $rol,        // 'uye' | 'admin'
        'engelli'    => false,       // engelli kullanıcı giriş yapamaz
        'olusturma'  => date('c'),
    ];
    $liste[] = $kullanici;
    json_yaz(USERS_FILE, $liste);
    return $kullanici;
}

/** Bir kullanıcının alanlarını günceller ($degisen: ['rol' => 'admin'] gibi) */
function kullanici_guncelle(string $id, array $degisen): bool
{
    $liste = kullanicilar();
    foreach ($liste as &$k) {
        if ($k['id'] === $id) {
            $k = array_merge($k, $degisen);
            return json_yaz(USERS_FILE, $liste);
        }
    }
    return false;
}

/** Kullanıcıyı ve ona ait tüm ilanları siler */
function kullanici_sil(string $id): void
{
    foreach (ilanlar_sahibe_gore($id) as $ilan) {
        ilan_sil($ilan['id']);
    }
    topluluk_kullanici_temizle($id);
    sohbet_kullanici_temizle($id);
    json_yaz(USERS_FILE, array_values(array_filter(kullanicilar(), fn($k) => $k['id'] !== $id)));
}

function admin_mi(?array $k): bool
{
    return $k !== null && ($k['rol'] ?? 'uye') === 'admin';
}

/* ---------- Oturum ---------- */

function mevcut_kullanici(): ?array
{
    static $k = false;
    if ($k === false) {
        $id = $_SESSION['kullanici_id'] ?? null;
        $k = $id ? kullanici_bul_id($id) : null;
        // Silinmiş ya da engellenmiş kullanıcının oturumu geçersiz sayılır
        if ($id && (!$k || !empty($k['engelli']))) {
            unset($_SESSION['kullanici_id']);
            $k = null;
        }
    }
    return $k;
}

function giris_yap(array $kullanici): void
{
    session_regenerate_id(true);
    $_SESSION['kullanici_id'] = $kullanici['id'];
}

function giris_gerekli(): array
{
    $k = mevcut_kullanici();
    if (!$k) {
        flash('uyari', 'Bu sayfa için giriş yapmalısınız.');
        yonlendir('giris.php?donus=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
    }
    return $k;
}

function admin_gerekli(): array
{
    $k = giris_gerekli();
    if (!admin_mi($k)) {
        http_response_code(403);
        flash('hata', 'Bu sayfaya erişim yetkiniz yok.');
        yonlendir('index.php');
    }
    return $k;
}

/* ---------- İlanlar ----------
 * Her ilanın kendi klasörü vardır:
 *   data/ilanlar/<id>/ilan.json   -> ilan bilgileri
 *   data/ilanlar/<id>/img/        -> ilanın görselleri
 */

function ilan_klasoru(string $id): string
{
    return ILAN_DIR . '/' . $id;
}

function ilan_dosyasi(string $id): string
{
    return ilan_klasoru($id) . '/ilan.json';
}

function ilan_img_klasoru(string $id): string
{
    return ilan_klasoru($id) . '/img';
}

function ilan_kaydet(array $ilan): void
{
    $klasor = ilan_klasoru($ilan['id']);
    if (!is_dir($klasor)) {
        mkdir($klasor, 0775, true);
    }
    json_yaz(ilan_dosyasi($ilan['id']), $ilan);
}

function ilan_getir(string $id): ?array
{
    if (!gecerli_id($id)) {
        return null;
    }
    return json_oku(ilan_dosyasi($id), null);
}

/** İlanı klasörü ve görselleriyle birlikte siler */
function ilan_sil(string $id): bool
{
    if (!gecerli_id($id)) {
        return false;
    }
    $klasor = ilan_klasoru($id);
    foreach (glob(ilan_img_klasoru($id) . '/*') ?: [] as $dosya) {
        unlink($dosya);
    }
    @rmdir(ilan_img_klasoru($id));
    @unlink(ilan_dosyasi($id));
    return @rmdir($klasor);
}

// Sıra sabittir: grafiklerde her durum hep aynı rengi alır (yeni durum sona eklenir)
const ILAN_DURUMLARI = ['aktif' => 'Yayında', 'onay_bekliyor' => 'Onay bekliyor', 'kaldirildi' => 'Kaldırıldı', 'satildi' => 'Satıldı'];

/** Herkesin görebildiği ilan: yayında ya da satılmış (satılan ilanın sayfası açık kalır, listelerde çıkmaz) */
function ilan_herkese_acik(?array $ilan): bool
{
    return $ilan && in_array($ilan['durum'] ?? 'aktif', ['aktif', 'satildi'], true);
}

/** Sahibin ilanını "satıldı" yapması ya da tekrar yayına alması */
function ilan_satis_degistir(array $ilan, bool $satildi): array
{
    if ($satildi) {
        $ilan['durum'] = 'satildi';
        $ilan['satis_tarihi'] = date('c');
    } else {
        $ilan['durum'] = 'aktif';
        unset($ilan['satis_tarihi']);
    }
    ilan_kaydet($ilan);
    return $ilan;
}

/* ---------- Favoriler (kullanıcı kaydında "favoriler" listesi olarak durur) ---------- */
const FAVORI_SINIRI = 200;

function favoriler(?array $k): array
{
    return array_values(array_filter((array)($k['favoriler'] ?? []), fn($id) => is_string($id) && gecerli_id($id)));
}

function favori_mi(?array $k, string $ilan_id): bool
{
    return in_array($ilan_id, favoriler($k), true);
}

/** Favoriye ekler ya da çıkarır; yeni durumu döndürür (true = favoride) */
function favori_degistir(string $kullanici_id, string $ilan_id): bool
{
    $liste = favoriler(kullanici_bul_id($kullanici_id));   // taze oku: başka sekmede yapılan değişiklik kaybolmasın
    $var   = in_array($ilan_id, $liste, true);
    $liste = $var ? array_values(array_diff($liste, [$ilan_id])) : array_slice(array_merge([$ilan_id], $liste), 0, FAVORI_SINIRI);
    kullanici_guncelle($kullanici_id, ['favoriler' => $liste]);
    return !$var;
}

/** İlanı favorilerine eklemiş kişi sayısı */
function favori_sayisi(string $ilan_id): int
{
    return count(array_filter(kullanicilar(), fn($k) => favori_mi($k, $ilan_id)));
}

/** Tüm ilanlar, en yeni başta */
function ilanlar_tumu(): array
{
    $ilanlar = [];
    foreach (glob(ILAN_DIR . '/*/ilan.json') ?: [] as $dosya) {
        $ilan = json_oku($dosya, null);
        if (is_array($ilan)) {
            $ilanlar[] = $ilan;
        }
    }
    usort($ilanlar, fn($a, $b) => strcmp($b['olusturma'], $a['olusturma']));
    return $ilanlar;
}

/** Bir kullanıcıya ait ilanlar */
function ilanlar_sahibe_gore(string $sahip_id): array
{
    return array_values(array_filter(ilanlar_tumu(), fn($i) => $i['sahip_id'] === $sahip_id));
}

/* ---------- Görseller ---------- */

const GORSEL_MAX_ADET  = 5;
const GORSEL_MAX_BOYUT = 5 * 1024 * 1024; // 5 MB
const GORSEL_TIPLERI   = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_WEBP => 'webp',
    IMAGETYPE_GIF  => 'gif',
];

/**
 * $_FILES['gorseller'] (multiple) dizisini doğrular.
 * Dönüş: ['dosyalar' => [[tmp, uzanti], ...], 'hatalar' => [...]]
 */
function gorselleri_dogrula(array $files): array
{
    $dosyalar = [];
    $hatalar  = [];

    $adet = is_array($files['name'] ?? null) ? count($files['name']) : 0;
    for ($i = 0; $i < $adet; $i++) {
        $hata = $files['error'][$i];
        if ($hata === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $ad = (string)$files['name'][$i];
        if ($hata === UPLOAD_ERR_INI_SIZE || $hata === UPLOAD_ERR_FORM_SIZE) {
            $hatalar[] = "\"$ad\" çok büyük (en fazla 5 MB).";
            continue;
        }
        if ($hata !== UPLOAD_ERR_OK || !is_uploaded_file($files['tmp_name'][$i])) {
            $hatalar[] = "\"$ad\" yüklenemedi.";
            continue;
        }
        if ($files['size'][$i] > GORSEL_MAX_BOYUT) {
            $hatalar[] = "\"$ad\" çok büyük (en fazla 5 MB).";
            continue;
        }
        // Uzantıya değil dosyanın gerçek içeriğine bak
        $bilgi = @getimagesize($files['tmp_name'][$i]);
        if (!$bilgi || !isset(GORSEL_TIPLERI[$bilgi[2]])) {
            $hatalar[] = "\"$ad\" geçerli bir görsel değil (JPG, PNG, WEBP, GIF).";
            continue;
        }
        $dosyalar[] = ['tmp' => $files['tmp_name'][$i], 'uzanti' => GORSEL_TIPLERI[$bilgi[2]]];
    }

    if (count($dosyalar) > GORSEL_MAX_ADET) {
        $hatalar[] = 'En fazla ' . GORSEL_MAX_ADET . ' görsel yükleyebilirsiniz.';
    }
    return ['dosyalar' => $dosyalar, 'hatalar' => $hatalar];
}

/**
 * İlan verme/düzenleme formunu ($_POST) okur ve doğrular.
 * Dönüş: ['v' => formda geri gösterilecek değerler, 'hatalar' => [...], 'veri' => ilana yazılacak alanlar]
 */
function ilan_formu_oku(): array
{
    $v = [];
    foreach (['baslik', 'aciklama', 'fiyat', 'kategori'] as $alan) {
        $v[$alan] = trim((string)($_POST[$alan] ?? ''));
    }
    $fiyat = str_replace(',', '.', $v['fiyat']);
    [$ana, $alt] = array_pad(explode('/', $v['kategori'], 2), 2, '');

    $hatalar = [];
    if (mb_strlen($v['baslik']) < 3 || mb_strlen($v['baslik']) > 100) $hatalar[] = 'Başlık 3-100 karakter olmalı.';
    if (mb_strlen($v['aciklama']) < 10)                                $hatalar[] = 'Açıklama en az 10 karakter olmalı.';
    if (!is_numeric($fiyat) || (float)$fiyat < 0)                      $hatalar[] = 'Geçerli bir fiyat girin.';
    if (!isset(ALT_KATEGORILER[$ana][$alt]))                           $hatalar[] = 'Bir kategori seçin.';

    return [
        'v'       => $v,
        'hatalar' => $hatalar,
        'veri'    => [
            'baslik'       => $v['baslik'],
            'aciklama'     => $v['aciklama'],
            'fiyat'        => is_numeric($fiyat) ? round((float)$fiyat, 2) : 0.0,
            'kategori'     => $ana,
            'alt_kategori' => $alt,
        ],
    ];
}

/** Doğrulanmış görselleri ilanın img klasörüne taşır, dosya adlarını döndürür. */
function gorselleri_kaydet(string $ilan_id, array $dosyalar): array
{
    $klasor = ilan_img_klasoru($ilan_id);
    if (!is_dir($klasor)) {
        mkdir($klasor, 0775, true);
    }
    $adlar = [];
    foreach ($dosyalar as $d) {
        $ad = bin2hex(random_bytes(8)) . '.' . $d['uzanti'];
        if (move_uploaded_file($d['tmp'], $klasor . '/' . $ad)) {
            $adlar[] = $ad;
        }
    }
    return $adlar;
}

function gecerli_gorsel_adi(string $ad): bool
{
    return (bool)preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/', $ad);
}

/** data/ dışarıya kapalı olduğu için görseller gorsel.php üzerinden sunulur */
function gorsel_url(string $ilan_id, string $ad): string
{
    return 'gorsel.php?ilan=' . urlencode($ilan_id) . '&ad=' . urlencode($ad);
}

function fiyat_bicim(float $fiyat): string
{
    // Kuruş yoksa gösterme: 1.250 ₺ / 150,50 ₺
    $ondalik = fmod($fiyat, 1.0) == 0.0 ? 0 : 2;
    return number_format($fiyat, $ondalik, ',', '.') . ' ₺';
}

function fiyat_goster(array $ilan): string
{
    return $ilan['fiyat'] > 0 ? fiyat_bicim((float)$ilan['fiyat']) : 'Ücretsiz';
}

/* ---------- Görünüm yardımcıları ---------- */

const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

/** 2026-12-11T11:36:04+03:00 -> "11 Aralık 2026" */
function tarih_bicim(string $iso, bool $saat = false): string
{
    $t = strtotime($iso);
    $s = date('j', $t) . ' ' . AYLAR[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
    return $saat ? $s . ', ' . date('H:i', $t) : $s;
}

/** Geçen süre: "Az önce", "5 dk önce", "3 saat önce", "Dün", "4 gün önce", "2 hafta önce", sonra tarih */
function gecen_sure(string $iso): string
{
    $fark = time() - strtotime($iso);
    if ($fark < 60)          return 'Az önce';
    if ($fark < 3600)        return intdiv($fark, 60) . ' dk önce';
    if ($fark < 86400)       return intdiv($fark, 3600) . ' saat önce';
    if ($fark < 2 * 86400)   return 'Dün';
    if ($fark < 7 * 86400)   return intdiv($fark, 86400) . ' gün önce';
    if ($fark < 30 * 86400)  return intdiv($fark, 7 * 86400) . ' hafta önce';
    return tarih_bicim($iso);
}

/** İlan son 48 saatte mi verildi */
function yeni_ilan_mi(array $ilan): bool
{
    return time() - strtotime($ilan['olusturma'] ?? '1970-01-01') < 2 * 86400;
}

/* ---------- Arama ----------
   Başlık ve açıklamaya ek olarak ilanın kategori / alt kategori adlarında ve
   aşağıdaki eş anlamlılarda da arar: "araba" yazınca Otomobil ilanları çıkar.
   Türkçe harf ve büyük/küçük farkı yok sayılır (Çanta = canta, IŞIK = ışık = isik). */
const ARAMA_ESANLAMLILAR = [
    'kitap'                 => 'kitap kitaplar yayın',
    'kitap/ders-kitabi'     => 'ders kitabı ders kitabi textbook',
    'kitap/ders-notu'       => 'not notlar ders notu özet slayt',
    'kitap/sinav'           => 'sınav yks kpss ales yds test soru bankası deneme',
    'kitap/roman'           => 'roman hikaye edebiyat şiir',
    'kitap/yabanci-dil'     => 'ingilizce almanca dil english grammar sözlük',
    'elektronik'            => 'elektronik teknoloji cihaz',
    'elektronik/telefon'    => 'telefon cep iphone samsung xiaomi android akıllı telefon',
    'elektronik/bilgisayar' => 'bilgisayar laptop notebook dizüstü masaüstü pc macbook monitör ekran kartı',
    'elektronik/tablet'     => 'tablet ipad',
    'elektronik/ses'        => 'kulaklık hoparlör airpods bluetooth ses sistemi',
    'elektronik/oyun'       => 'oyun konsol playstation ps4 ps5 xbox nintendo switch',
    'elektronik/aksesuar'   => 'şarj kablo kılıf powerbank adaptör mouse klavye',
    'ev'                    => 'ev yurt eşya',
    'ev/mobilya'            => 'mobilya masa sandalye dolap raf koltuk kitaplık',
    'ev/mutfak'             => 'mutfak tencere tava tabak bardak kettle',
    'ev/beyaz-esya'         => 'ev aleti süpürge ütü fön saç kurutma kahve makinesi tost makinesi mini buzdolabı',
    'ev/aydinlatma'         => 'lamba aydınlatma abajur led ışık',
    'ev/dekorasyon'         => 'dekorasyon tablo ayna halı poster',
    'ev/yatak'              => 'yatak yorgan yastık nevresim battaniye tekstil',
    'giyim'                 => 'giyim kıyafet elbise',
    'giyim/kadin'           => 'kadın bayan elbise etek bluz',
    'giyim/erkek'           => 'erkek gömlek takım',
    'giyim/ayakkabi'        => 'ayakkabı bot sneaker spor ayakkabı terlik',
    'giyim/canta'           => 'çanta sırt çantası cüzdan saat gözlük takı',
    'vasita'                => 'vasıta araç taşıt ulaşım',
    'vasita/otomobil'       => 'otomobil araba oto araç binek sedan hatchback',
    'vasita/motosiklet'     => 'motosiklet motor motorsiklet',
    'vasita/scooter'        => 'scooter skuter elektrikli scooter',
    'vasita/bisiklet'       => 'bisiklet bike dağ bisikleti',
    'spor'                  => 'spor hobi',
    'spor/fitness'          => 'fitness dambıl ağırlık spor aleti yoga mat',
    'spor/kamp'             => 'kamp çadır uyku tulumu outdoor doğa',
    'spor/muzik'            => 'müzik gitar piyano klavye bateri keman enstrüman',
    'spor/kirtasiye'        => 'kırtasiye kalem defter boya resim sanat',
    'diger/bilet'           => 'bilet konser etkinlik tiyatro',
];

/** Arama için sadeleştirme: Türkçe küçük harf, harf işaretleri atılır, fazla boşluk tekleşir */
function arama_normal(string $metin): string
{
    $metin = strtr($metin, ['İ' => 'i', 'I' => 'ı']);
    $metin = mb_strtolower($metin, 'UTF-8');
    $metin = strtr($metin, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
    return trim(preg_replace('/\s+/u', ' ', $metin));
}

/** İlanın aranan bütün metni: başlık, açıklama, no, kategori, alt kategori ve eş anlamlılar */
function ilan_arama_metni(array $ilan): string
{
    $kat = $ilan['kategori'] ?? '';
    $alt = $ilan['alt_kategori'] ?? '';
    return arama_normal(implode(' ', [
        $ilan['baslik'] ?? '', $ilan['aciklama'] ?? '', $ilan['id'] ?? '',
        kategori_adi($kat), alt_kategori_adi($kat, $alt),
        ARAMA_ESANLAMLILAR[$kat] ?? '', ARAMA_ESANLAMLILAR[$kat . '/' . $alt] ?? '',
    ]));
}

/** Aramadaki her kelime ilanın metninde geçiyorsa true ("kırmızı bisiklet" ikisini de arar) */
function ilan_aramaya_uyar(array $ilan, string $q): bool
{
    $kelimeler = array_filter(explode(' ', arama_normal($q)), 'strlen');
    if (!$kelimeler) return true;
    $metin = ilan_arama_metni($ilan);
    foreach ($kelimeler as $k) {
        if (!arama_kelime_gecer($metin, $k)) return false;
    }
    return true;
}

/** Kelime metinde geçiyor mu; Türkçe ekler için sonundan 4 harfe kadar kırparak da dener
    ("telefonu" → telefon, "kitapları" → kitap). Kök 4 harften kısaya inmez. */
function arama_kelime_gecer(string $metin, string $kelime): bool
{
    if (str_contains($metin, $kelime)) return true;
    $uzunluk = mb_strlen($kelime);
    for ($kes = 1; $kes <= 4 && $uzunluk - $kes >= 4; $kes++) {
        if (str_contains($metin, mb_substr($kelime, 0, $uzunluk - $kes))) return true;
    }
    return false;
}

/** "Toprak Öz" -> "TÖ" */
function bas_harfler(string $ad): string
{
    $parcalar = preg_split('/\s+/u', trim($ad)) ?: [];
    $harfler = '';
    foreach (array_slice($parcalar, 0, 2) as $p) {
        $harfler .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $harfler ?: '?';
}

function kategori_adi(string $anahtar): string
{
    return KATEGORILER[$anahtar] ?? $anahtar;
}

/** Her kategoride kaç ilan olduğu */
function kategori_sayilari(array $ilanlar): array
{
    $sayilar = array_fill_keys(array_keys(KATEGORILER), 0);
    foreach ($ilanlar as $i) {
        if (isset($sayilar[$i['kategori']])) {
            $sayilar[$i['kategori']]++;
        }
    }
    return $sayilar;
}

function alt_kategori_adi(string $kategori, string $alt): string
{
    return ALT_KATEGORILER[$kategori][$alt] ?? '';
}

/** "Elektronik › Telefon" (alt kategori yoksa sadece ana kategori) */
function kategori_yolu(array $ilan, string $ayrac = ' › '): string
{
    $alt = alt_kategori_adi($ilan['kategori'] ?? '', $ilan['alt_kategori'] ?? '');
    return kategori_adi($ilan['kategori'] ?? '') . ($alt !== '' ? $ayrac . $alt : '');
}

/**
 * İlanı olan kategoriler ve alt kategorileri, ilan sayılarıyla, çoktan aza.
 * Alt kategorisi seçilmemiş (eski) ilanlar '' anahtarında toplanır.
 * Dönüş: [kategori => ['toplam' => n, 'altlar' => [alt => n]]]
 */
function kategori_agaci(array $ilanlar): array
{
    $agac = [];
    foreach ($ilanlar as $i) {
        $k = $i['kategori'] ?? '';
        if (!isset(KATEGORILER[$k])) continue;
        $a = $i['alt_kategori'] ?? '';
        if (!isset(ALT_KATEGORILER[$k][$a])) $a = '';
        $agac[$k] ??= ['toplam' => 0, 'altlar' => []];
        $agac[$k]['toplam']++;
        $agac[$k]['altlar'][$a] = ($agac[$k]['altlar'][$a] ?? 0) + 1;
    }
    foreach ($agac as &$d) {
        uksort($d['altlar'], fn($x, $y) => ($x === '') <=> ($y === '') ?: $d['altlar'][$y] <=> $d['altlar'][$x]);
    }
    unset($d);
    uasort($agac, fn($x, $y) => $y['toplam'] <=> $x['toplam']);
    return $agac;
}

/** Kategori ikonu (<i> etiketi). Alt kategori ikonu yoksa ana kategorininki, o da yoksa genel ikon. */
function kategori_ikon(string $kategori, string $alt = ''): string
{
    $ad = ($alt !== '' ? KATEGORI_IKONLARI[$kategori . '/' . $alt] ?? null : null)
        ?? KATEGORI_IKONLARI[$kategori] ?? 'dots-three-circle';
    return '<i class="ph-light ph-' . e($ad) . '" aria-hidden="true"></i>';
}

/** Logo işareti (satır içi SVG). Rengini kapsayıcının "color" değerinden alır; zemini CSS verir. */
function logo_glif(): string
{
    return '<svg viewBox="0 0 64 64" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="7"><path d="M30 22A12.5 12.5 0 0 0 30 47"/><path d="M34 28A12.5 12.5 0 0 1 34 53"/></g><g fill="currentColor"><circle cx="23.5" cy="12.5" r="3.7"/><circle cx="40.5" cy="17.5" r="3.7"/></g></svg>';
}

/** Mevcut sorgu parametrelerini koruyarak bağlantı üret; null değer parametreyi kaldırır */
function url_ile(array $degisen, string $sayfa = 'index.php'): string
{
    $p = array_merge($_GET, $degisen);
    $p = array_filter($p, fn($v) => $v !== null && $v !== '');
    return $sayfa . ($p ? '?' . http_build_query($p) : '');
}
