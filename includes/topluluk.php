<?php
/**
 * Topluluk güvenliği: ilan şikayetleri, satıcı değerlendirmeleri ve güven kuralı.
 *
 *   data/sikayetler.json        -> ilan şikayetleri
 *   data/degerlendirmeler.json  -> kullanıcıların satıcılara verdiği puanlar
 *
 * Güven kuralı: Bir kullanıcının puan ortalaması düşükse YA DA ilanları birden fazla kişi
 * tarafından şikayet edildiyse (ya da yönetici elle işaretlediyse) yeni ilanları
 * yayına girmeden önce yönetici onayından geçer.
 */
declare(strict_types=1);

define('SIKAYET_FILE', DATA_DIR . '/sikayetler.json');
define('DEGERLENDIRME_FILE', DATA_DIR . '/degerlendirmeler.json');

const PUAN_ESIGI          = 2.5; // bu ortalamanın altı "kötü"
const PUAN_MIN_SAYI       = 2;   // ortalamanın dikkate alınması için en az değerlendirme sayısı
const SIKAYET_ESIGI       = 2;   // bu kadar farklı kişiden şikayet (reddedilenler hariç) = riskli

const SIKAYET_NEDENLERI = [
    'yaniltici'   => 'Yanıltıcı / sahte ilan',
    'dolandirici' => 'Dolandırıcılık şüphesi',
    'yasakli'     => 'Yasaklı veya uygunsuz ürün',
    'uygunsuz'    => 'Uygunsuz içerik veya görsel',
    'diger'       => 'Diğer',
];
const SIKAYET_DURUMLARI = ['acik' => 'Açık', 'kabul' => 'Haklı bulundu', 'red' => 'Geçersiz'];

/* ---------- Şikayetler ---------- */

function sikayetler(): array
{
    return json_oku(SIKAYET_FILE, []);
}

function sikayet_var_mi(string $ilan_id, string $kullanici_id): bool
{
    foreach (sikayetler() as $s) {
        if ($s['ilan_id'] === $ilan_id && $s['sikayet_eden_id'] === $kullanici_id) return true;
    }
    return false;
}

function sikayet_ekle(array $ilan, string $kullanici_id, string $neden, string $aciklama): void
{
    $liste = sikayetler();
    $liste[] = [
        'id'              => yeni_id(),
        'ilan_id'         => $ilan['id'],
        'ilan_baslik'     => $ilan['baslik'],   // ilan silinse de kayıt anlaşılır kalsın
        'sahip_id'        => $ilan['sahip_id'], // şikayet satıcının güvenine sayılır
        'sikayet_eden_id' => $kullanici_id,
        'neden'           => $neden,
        'aciklama'        => mb_substr(trim($aciklama), 0, 1000),
        'durum'           => 'acik',
        'tarih'           => date('c'),
    ];
    json_yaz(SIKAYET_FILE, $liste);
}

function sikayet_durum_degistir(string $id, string $durum): ?array
{
    $liste = sikayetler();
    foreach ($liste as &$s) {
        if ($s['id'] === $id) {
            $s['durum'] = $durum;
            $s['karar_tarihi'] = date('c');
            json_yaz(SIKAYET_FILE, $liste);
            return $s;
        }
    }
    return null;
}

/** Satıcının ilanlarını şikayet eden farklı kişi sayısı (reddedilen şikayetler sayılmaz) */
function sikayet_eden_sayisi(string $sahip_id): int
{
    $kisiler = [];
    foreach (sikayetler() as $s) {
        if ($s['sahip_id'] === $sahip_id && $s['durum'] !== 'red') {
            $kisiler[$s['sikayet_eden_id']] = true;
        }
    }
    return count($kisiler);
}

/* ---------- Satıcı değerlendirmeleri ---------- */

function degerlendirmeler(): array
{
    return json_oku(DEGERLENDIRME_FILE, []);
}

function satici_degerlendirmeleri(string $satici_id): array
{
    $liste = array_values(array_filter(degerlendirmeler(), fn($d) => $d['satici_id'] === $satici_id));
    usort($liste, fn($a, $b) => strcmp($b['tarih'], $a['tarih']));
    return $liste;
}

/** ['ortalama' => float|null, 'sayi' => int] */
function satici_puani(string $satici_id): array
{
    $liste = satici_degerlendirmeleri($satici_id);
    if (!$liste) return ['ortalama' => null, 'sayi' => 0];
    return ['ortalama' => round(array_sum(array_column($liste, 'puan')) / count($liste), 1), 'sayi' => count($liste)];
}

/** Bir kişi bir satıcıya tek değerlendirme yapar; tekrar gönderirse güncellenir */
function degerlendirme_kaydet(string $satici_id, string $degerlendiren_id, int $puan, string $yorum): void
{
    $liste = degerlendirmeler();
    $kayit = [
        'satici_id'        => $satici_id,
        'degerlendiren_id' => $degerlendiren_id,
        'puan'             => max(1, min(5, $puan)),
        'yorum'            => mb_substr(trim($yorum), 0, 600),
        'tarih'            => date('c'),
    ];
    foreach ($liste as &$d) {
        if ($d['satici_id'] === $satici_id && $d['degerlendiren_id'] === $degerlendiren_id) {
            $d = ['id' => $d['id']] + $kayit;
            json_yaz(DEGERLENDIRME_FILE, $liste);
            return;
        }
    }
    unset($d);
    $liste[] = ['id' => yeni_id()] + $kayit;
    json_yaz(DEGERLENDIRME_FILE, $liste);
}

function degerlendirme_sil(string $id): void
{
    json_yaz(DEGERLENDIRME_FILE, array_values(array_filter(degerlendirmeler(), fn($d) => $d['id'] !== $id)));
}

/* ---------- Güven kuralı ---------- */

/**
 * Kullanıcının ilanları onaya tabi mi? Nedenleriyle birlikte döner.
 * @return array{gerekli: bool, nedenler: string[]}
 */
function onay_durumu(array $kullanici): array
{
    if (admin_mi($kullanici)) {
        return ['gerekli' => false, 'nedenler' => []];
    }
    $nedenler = [];
    if (!empty($kullanici['onay_zorunlu'])) {
        $nedenler[] = 'Yönetici tarafından onaya tabi tutuldu';
    }
    $p = satici_puani($kullanici['id']);
    if ($p['sayi'] >= PUAN_MIN_SAYI && $p['ortalama'] < PUAN_ESIGI) {
        $nedenler[] = 'Satıcı puanı düşük (' . number_format($p['ortalama'], 1, ',', '') . ' / 5)';
    }
    $s = sikayet_eden_sayisi($kullanici['id']);
    if ($s >= SIKAYET_ESIGI) {
        $nedenler[] = "İlanları $s farklı kişi tarafından şikayet edildi";
    }
    return ['gerekli' => $nedenler !== [], 'nedenler' => $nedenler];
}

/** Kullanıcı silinirken topluluk kayıtlarını da temizle */
function topluluk_kullanici_temizle(string $kullanici_id): void
{
    json_yaz(DEGERLENDIRME_FILE, array_values(array_filter(degerlendirmeler(),
        fn($d) => $d['satici_id'] !== $kullanici_id && $d['degerlendiren_id'] !== $kullanici_id)));
    json_yaz(SIKAYET_FILE, array_values(array_filter(sikayetler(),
        fn($s) => $s['sahip_id'] !== $kullanici_id && $s['sikayet_eden_id'] !== $kullanici_id)));
}

/** Yıldız çizimi (1-5, ondalıklı ortalama için en yakın tam sayıya yuvarlar) */
function yildiz_html(float $puan, string $ek_sinif = ''): string
{
    $tam = (int)round($puan);
    $html = '<span class="yildizlar ' . e($ek_sinif) . '" role="img" aria-label="5 üzerinden ' . e(number_format($puan, 1, ',', '')) . ' yıldız">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<span class="yildiz' . ($i <= $tam ? ' dolu' : '') . '">★</span>';
    }
    return $html . '</span>';
}
