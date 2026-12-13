<?php
/**
 * Yönetim panelindeki veri tarayıcısı: data/ altındaki JSON "tabloları" tek bir arayüzden
 * okur, doğrular, kaydeder ve siler. Bir veritabanı yöneticisi (phpMyAdmin gibi) ama JSON dosyaları için.
 *
 *   tur 'dosya'  -> tek dosyada kayıt dizisi (users.json gibi)
 *   tur 'klasor' -> her kayıt kendi dosyasında (ilanlar/<id>/ilan.json, sohbetler/<id>.json)
 */

const VERI_KOLEKSIYONLARI = [
    'kullanicilar'     => ['ad' => 'Kullanıcılar',     'dosya' => 'data/users.json',            'ikon' => 'users'],
    'ilanlar'          => ['ad' => 'İlanlar',          'dosya' => 'data/ilanlar/<id>/ilan.json', 'ikon' => 'tag'],
    'sohbetler'        => ['ad' => 'Sohbetler',        'dosya' => 'data/sohbetler/<id>.json',   'ikon' => 'chats'],
    'sikayetler'       => ['ad' => 'Şikayetler',       'dosya' => 'data/sikayetler.json',       'ikon' => 'flag'],
    'degerlendirmeler' => ['ad' => 'Değerlendirmeler', 'dosya' => 'data/degerlendirmeler.json', 'ikon' => 'star'],
];

/** Ekranda ve editörde şifre özeti yerine görünen değer */
const VERI_GIZLI = '[gizli]';

/** Koleksiyondaki tüm kayıtlar */
function veri_kayitlar(string $k): array
{
    return match ($k) {
        'kullanicilar'     => kullanicilar(),
        'ilanlar'          => ilanlar_tumu(),
        'sohbetler'        => veri_sohbetler(),
        'sikayetler'       => sikayetler(),
        'degerlendirmeler' => degerlendirmeler(),
        default            => [],
    };
}

function veri_sohbetler(): array
{
    $liste = [];
    foreach (glob(SOHBET_DIR . '/*.json') ?: [] as $dosya) {
        $s = json_oku($dosya, null);
        if (is_array($s)) $liste[] = $s;
    }
    usort($liste, fn($a, $b) => strcmp($b['guncelleme'] ?? '', $a['guncelleme'] ?? ''));
    return $liste;
}

function veri_kayit_getir(string $k, string $id): ?array
{
    foreach (veri_kayitlar($k) as $kayit) {
        if (($kayit['id'] ?? null) === $id) return $kayit;
    }
    return null;
}

/** Ekranda gösterilecek hali: şifre özeti gizlenir */
function veri_goster(string $k, array $kayit): array
{
    if ($k === 'kullanicilar' && isset($kayit['sifre_hash'])) {
        $kayit['sifre_hash'] = VERI_GIZLI;
    }
    return $kayit;
}

/** Editörde açılacak hali: şifre özeti hiç gösterilmez, "sifre" alanıyla yenisi verilebilir */
function veri_editor_hali(string $k, array $kayit): array
{
    if ($k === 'kullanicilar') unset($kayit['sifre_hash']);
    return $kayit;
}

/** "Yeni kayıt" için başlangıç şablonu */
function veri_sablon(string $k): array
{
    $simdi = date('c');
    return match ($k) {
        'kullanicilar' => ['ad' => '', 'email' => '', 'sifre' => '', 'rol' => 'uye', 'engelli' => false, 'olusturma' => $simdi],
        'ilanlar' => [
            'sahip_id' => '', 'baslik' => '', 'aciklama' => '', 'kategori' => 'diger', 'alt_kategori' => 'diger',
            'fiyat' => 0, 'durum' => 'aktif', 'gorseller' => [], 'olusturma' => $simdi,
        ],
        'sohbetler' => [
            'ilan_id' => '', 'ilan_baslik' => '', 'satici_id' => '', 'alici_id' => '',
            'olusturma' => $simdi, 'guncelleme' => $simdi, 'okunan' => new stdClass(), 'mesajlar' => [],
        ],
        'sikayetler' => [
            'ilan_id' => '', 'ilan_baslik' => '', 'sahip_id' => '', 'sikayet_eden_id' => '',
            'neden' => array_key_first(SIKAYET_NEDENLERI), 'aciklama' => '', 'durum' => 'acik', 'tarih' => $simdi,
        ],
        'degerlendirmeler' => ['satici_id' => '', 'degerlendiren_id' => '', 'puan' => 5, 'yorum' => '', 'tarih' => $simdi],
        default => [],
    };
}

/** Alan bazlı tip kontrolleri. Site bu alanlara güvendiği için bozuk kayıt kaydedilmez. */
function veri_dogrula(string $k, array $r, ?string $eski_id): array
{
    $h = [];
    $metin = function (string $alan, bool $bos_olabilir = false) use ($r, &$h) {
        if (!array_key_exists($alan, $r) || !is_string($r[$alan])) $h[] = "\"$alan\" metin olmalı.";
        elseif (!$bos_olabilir && trim($r[$alan]) === '')          $h[] = "\"$alan\" boş olamaz.";
    };
    $tarih = function (string $alan) use ($r, &$h) {
        if (!is_string($r[$alan] ?? null) || strtotime($r[$alan]) === false) $h[] = "\"$alan\" geçerli bir tarih olmalı (ör. " . date('c') . ").";
    };
    $kullanici = function (string $alan) use ($r, &$h) {
        if (!is_string($r[$alan] ?? null) || !kullanici_bul_id($r[$alan])) $h[] = "\"$alan\" var olan bir kullanıcının id'si olmalı.";
    };
    $secenek = function (string $alan, array $izinli) use ($r, &$h) {
        if (!in_array($r[$alan] ?? null, $izinli, true)) $h[] = "\"$alan\" şunlardan biri olmalı: " . implode(', ', $izinli) . '.';
    };

    if (!gecerli_id((string)($r['id'] ?? ''))) $h[] = '"id" 12 haneli küçük harf onaltılık olmalı (boş bırakırsanız otomatik üretilir).';

    switch ($k) {
        case 'kullanicilar':
            $metin('ad');
            if (!filter_var($r['email'] ?? null, FILTER_VALIDATE_EMAIL)) {
                $h[] = '"email" geçerli bir e-posta olmalı.';
            } else {
                $var = kullanici_bul_email($r['email']);
                if ($var && $var['id'] !== ($r['id'] ?? null)) $h[] = 'Bu e-posta başka bir kullanıcıda kayıtlı.';
            }
            $secenek('rol', ['uye', 'admin']);
            if (isset($r['engelli']) && !is_bool($r['engelli']))           $h[] = '"engelli" true ya da false olmalı.';
            if (isset($r['onay_zorunlu']) && !is_bool($r['onay_zorunlu'])) $h[] = '"onay_zorunlu" true ya da false olmalı.';
            if (isset($r['favoriler']) && (!is_array($r['favoriler']) || !array_is_list($r['favoriler']) || array_filter($r['favoriler'], fn($f) => !is_string($f) || !gecerli_id($f)))) {
                $h[] = '"favoriler" ilan id\'lerinden oluşan bir dizi olmalı.';
            }
            if (array_key_exists('sifre', $r) && $r['sifre'] !== '' && (!is_string($r['sifre']) || strlen($r['sifre']) < 6)) {
                $h[] = '"sifre" en az 6 karakter olmalı (değiştirmeyecekseniz alanı silin).';
            }
            if ($eski_id === null && (!is_string($r['sifre'] ?? null) || $r['sifre'] === '')) {
                $h[] = 'Yeni kullanıcı için "sifre" alanı gerekli.';
            }
            $tarih('olusturma');
            break;

        case 'ilanlar':
            $kullanici('sahip_id');
            $metin('baslik');
            $metin('aciklama', true);
            if (!is_int($r['fiyat'] ?? null) && !is_float($r['fiyat'] ?? null) || ($r['fiyat'] ?? 0) < 0) $h[] = '"fiyat" 0 ya da pozitif bir sayı olmalı.';
            $secenek('kategori', array_keys(KATEGORILER));
            if (isset(ALT_KATEGORILER[$r['kategori'] ?? ''])) $secenek('alt_kategori', array_keys(ALT_KATEGORILER[$r['kategori']]));
            $secenek('durum', array_keys(ILAN_DURUMLARI));
            if (isset($r['satis_tarihi'])) $tarih('satis_tarihi');
            if (!is_array($r['gorseller'] ?? null) || !array_is_list($r['gorseller'])) {
                $h[] = '"gorseller" bir dizi olmalı.';
            } else {
                // Sadece ilanın klasöründe gerçekten olan dosyalar: yeni fotoğraf buradan yüklenemez
                foreach ($r['gorseller'] as $ad) {
                    if (!is_string($ad) || !gecerli_gorsel_adi($ad) || !gecerli_id((string)($r['id'] ?? '')) || !is_file(ilan_img_klasoru($r['id']) . '/' . $ad)) {
                        $h[] = '"gorseller" içindeki ' . json_encode($ad, JSON_UNESCAPED_UNICODE) . ' bu ilanın klasöründe yok. Fotoğraflar ilan düzenleme sayfasından yüklenir.';
                    }
                }
            }
            $tarih('olusturma');
            break;

        case 'sohbetler':
            $metin('ilan_id');
            $kullanici('satici_id');
            $kullanici('alici_id');
            if (!is_array($r['mesajlar'] ?? null) || !array_is_list($r['mesajlar'])) {
                $h[] = '"mesajlar" bir dizi olmalı.';
            } else {
                foreach ($r['mesajlar'] as $i => $m) {
                    if (!is_array($m) || !is_string($m['metin'] ?? null) || !is_string($m['gonderen_id'] ?? null) || !is_string($m['tarih'] ?? null)) {
                        $h[] = "mesajlar[$i] için id, gonderen_id, metin ve tarih alanları gerekli.";
                        break;
                    }
                }
            }
            if (isset($r['okunan']) && !is_array($r['okunan'])) $h[] = '"okunan" bir nesne olmalı ({"kullanici_id": okunan_sayi}).';
            break;

        case 'sikayetler':
            $metin('ilan_id');
            $kullanici('sikayet_eden_id');
            $metin('sahip_id');
            $secenek('neden', array_keys(SIKAYET_NEDENLERI));
            $secenek('durum', array_keys(SIKAYET_DURUMLARI));
            $tarih('tarih');
            break;

        case 'degerlendirmeler':
            $kullanici('satici_id');
            $kullanici('degerlendiren_id');
            if (!is_int($r['puan'] ?? null) || $r['puan'] < 1 || $r['puan'] > 5) $h[] = '"puan" 1 ile 5 arasında tam sayı olmalı.';
            $metin('yorum', true);
            $tarih('tarih');
            break;
    }
    return $h;
}

/**
 * Editörden gelen JSON metnini kaydeder. Dönüş: ['hatalar' => [...], 'kayit' => ?array]
 * $eski_id null ise yeni kayıt eklenir.
 */
function veri_kaydet(string $k, string $json, ?string $eski_id, array $admin): array
{
    if (!isset(VERI_KOLEKSIYONLARI[$k])) return ['hatalar' => ['Bilinmeyen koleksiyon.'], 'kayit' => null];

    try {
        $r = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $ex) {
        return ['hatalar' => ['JSON okunamadı: ' . $ex->getMessage()], 'kayit' => null];
    }
    if (!is_array($r) || array_is_list($r) && $r !== []) {
        return ['hatalar' => ['Kayıt bir JSON nesnesi olmalı: { "alan": değer, ... }'], 'kayit' => null];
    }

    $eski = $eski_id !== null ? veri_kayit_getir($k, $eski_id) : null;
    if ($eski_id !== null && !$eski) return ['hatalar' => ['Düzenlenen kayıt artık yok (başka biri silmiş olabilir).'], 'kayit' => null];

    if ($eski_id === null && (($r['id'] ?? '') === '' || !isset($r['id']))) $r['id'] = yeni_id();
    if ($eski_id !== null && ($r['id'] ?? null) !== $eski_id) {
        return ['hatalar' => ['"id" değiştirilemez; başka id ile yeni bir kayıt eklemek için "Yeni kayıt" kullanın.'], 'kayit' => null];
    }
    if ($eski_id === null && is_string($r['id']) && veri_kayit_getir($k, $r['id'])) {
        return ['hatalar' => ['Bu id ile bir kayıt zaten var.'], 'kayit' => null];
    }
    if ($k === 'kullanicilar' && isset($r['email']) && is_string($r['email'])) {
        $r['email'] = mb_strtolower(trim($r['email']));
    }

    $hatalar = veri_dogrula($k, $r, $eski_id);

    // Yönetici kendini kilitleyemesin
    if ($k === 'kullanicilar' && $eski_id === $admin['id'] && (($r['rol'] ?? '') !== 'admin' || !empty($r['engelli']))) {
        $hatalar[] = 'Kendi hesabınızın yönetici rolünü kaldıramaz, kendinizi engelleyemezsiniz.';
    }
    if ($hatalar) return ['hatalar' => $hatalar, 'kayit' => null];

    // Şifre: düz "sifre" alanı özetlenip saklanır, yoksa eskisi korunur
    if ($k === 'kullanicilar') {
        $sifre = $r['sifre'] ?? '';
        unset($r['sifre']);
        if (($r['sifre_hash'] ?? '') === VERI_GIZLI) unset($r['sifre_hash']);
        $r['sifre_hash'] = $sifre !== '' ? password_hash($sifre, PASSWORD_DEFAULT) : ($eski['sifre_hash'] ?? '');
    }

    match ($k) {
        'kullanicilar'     => veri_listeye_yaz(USERS_FILE, kullanicilar(), $r, $eski_id),
        'sikayetler'       => veri_listeye_yaz(SIKAYET_FILE, sikayetler(), $r, $eski_id),
        'degerlendirmeler' => veri_listeye_yaz(DEGERLENDIRME_FILE, degerlendirmeler(), $r, $eski_id),
        'ilanlar'          => ilan_kaydet($r),
        'sohbetler'        => json_yaz(sohbet_dosyasi($r['id']), $r),
    };

    // Yönetici ilanın başlığını, fiyatını vb. elle değiştirdiyse eski AI değerlendirmesi artık geçerli değil
    $ai_yenilendi = false;
    if ($k === 'ilanlar' && $eski && ai_icerik_degisti($eski, $r)) {
        $ai_yenilendi = ai_icerik_degisince($r['id']);
    }
    return ['hatalar' => [], 'kayit' => $r, 'ai_yenilendi' => $ai_yenilendi];
}

function veri_listeye_yaz(string $dosya, array $liste, array $kayit, ?string $eski_id): void
{
    if ($eski_id === null) {
        $liste[] = $kayit;
    } else {
        foreach ($liste as &$satir) {
            if (($satir['id'] ?? null) === $eski_id) $satir = $kayit;
        }
        unset($satir);
    }
    json_yaz($dosya, array_values($liste));
}

/** Kaydı siler. Kullanıcı ve ilan silmede sitenin kendi temizliği kullanılır (ilanları, fotoğrafları vb.). */
function veri_sil(string $k, string $id, array $admin): ?string
{
    $kayit = veri_kayit_getir($k, $id);
    if (!$kayit) return 'Kayıt bulunamadı.';

    switch ($k) {
        case 'kullanicilar':
            if ($id === $admin['id']) return 'Kendi hesabınızı silemezsiniz.';
            kullanici_sil($id);
            break;
        case 'ilanlar':
            ilan_sil($id);
            break;
        case 'sohbetler':
            if (gecerli_id($id)) @unlink(sohbet_dosyasi($id));
            break;
        case 'sikayetler':
            json_yaz(SIKAYET_FILE, array_values(array_filter(sikayetler(), fn($s) => $s['id'] !== $id)));
            break;
        case 'degerlendirmeler':
            degerlendirme_sil($id);
            break;
    }
    return null;
}

/** Tablo hücresi: düz değer olduğu gibi, dizi/nesne kısaltılmış JSON */
function veri_hucre(mixed $deger): string
{
    if ($deger === null)   return '<span class="vh-null">null</span>';
    if (is_bool($deger))   return '<span class="vh-bool">' . ($deger ? 'true' : 'false') . '</span>';
    if (is_int($deger) || is_float($deger)) return '<span class="vh-sayi">' . e((string)$deger) . '</span>';
    if (is_array($deger)) {
        $json = json_encode($deger, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ozet = array_is_list($deger) ? '[' . count($deger) . ' öğe]' : '{' . count($deger) . ' alan}';
        return '<span class="vh-json" title="' . e(mb_strimwidth((string)$json, 0, 600, '…')) . '">' . e($ozet) . '</span>';
    }
    $s = (string)$deger;
    return '<span title="' . e(mb_strimwidth($s, 0, 600, '…')) . '">' . e(mb_strimwidth($s, 0, 60, '…')) . '</span>';
}

/** JSON'u sözdizimi renkli HTML olarak döndürür */
function veri_json_html(mixed $veri): string
{
    $json = e((string)json_encode($veri, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    return preg_replace_callback(
        // metin: &quot; ... &quot; (içinde kaçışlı \&quot; olabilir) | true/false | null | sayı
        '/(&quot;(?:\\\\&quot;|\\\\[^&]|[^\\\\&]|&(?!quot;))*&quot;)(\s*:)?|\b(true|false)\b|\bnull\b|-?\b\d+(?:\.\d+)?(?:[eE][+-]?\d+)?\b/u',
        function ($m) {
            if (!empty($m[1])) return '<span class="' . (!empty($m[2]) ? 'js-anahtar' : 'js-metin') . '">' . $m[1] . '</span>' . ($m[2] ?? '');
            if (!empty($m[3])) return '<span class="js-bool">' . $m[0] . '</span>';
            if ($m[0] === 'null') return '<span class="js-null">null</span>';
            return '<span class="js-sayi">' . $m[0] . '</span>';
        },
        $json
    );
}
