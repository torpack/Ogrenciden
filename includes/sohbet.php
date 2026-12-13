<?php
/**
 * İlan üzerinden mesajlaşma.
 *
 * Her sohbet bir ilana ve o ilanla ilgilenen bir alıcıya bağlıdır; satıcı ilanın sahibidir.
 * Aynı alıcı aynı ilan için her zaman aynı sohbete düşer (sohbet kimliği ikisinden türetilir).
 *
 *   data/sohbetler/<sohbet_id>.json
 *   {
 *     id, ilan_id, ilan_baslik, satici_id, alici_id, olusturma, guncelleme,
 *     okunan:   { kullanici_id: o kullanıcının gördüğü mesaj sayısı },
 *     mesajlar: [ { id, gonderen_id, metin, tarih } ]
 *   }
 */
declare(strict_types=1);

define('SOHBET_DIR', DATA_DIR . '/sohbetler');

const MESAJ_MAX_UZUNLUK = 1000;
const MESAJ_DAKIKA_SINIRI = 20;   // bir kullanıcının dakikada gönderebileceği en fazla mesaj

function sohbet_id(string $ilan_id, string $alici_id): string
{
    return substr(hash('sha256', $ilan_id . '|' . $alici_id), 0, 12);
}

function sohbet_dosyasi(string $id): string
{
    return SOHBET_DIR . '/' . $id . '.json';
}

function sohbet_getir(string $id): ?array
{
    if (!gecerli_id($id)) return null;
    $s = json_oku(sohbet_dosyasi($id), null);
    return is_array($s) ? $s : null;
}

function sohbet_katilimci_mi(array $sohbet, string $kullanici_id): bool
{
    return $sohbet['satici_id'] === $kullanici_id || $sohbet['alici_id'] === $kullanici_id;
}

/** Sohbetteki diğer kişinin kimliği */
function sohbet_karsi_taraf(array $sohbet, string $kullanici_id): string
{
    return $sohbet['satici_id'] === $kullanici_id ? $sohbet['alici_id'] : $sohbet['satici_id'];
}

/**
 * Dosyayı kilitleyip oku → değiştir → yaz. Aynı anda gelen iki mesajdan biri kaybolmasın diye
 * okuma ile yazma arasında kilit bırakılmaz. $degistir null dönerse dosyaya dokunulmaz.
 */
function sohbet_guncelle(string $id, callable $degistir): ?array
{
    if (!is_dir(SOHBET_DIR)) mkdir(SOHBET_DIR, 0775, true);
    $fp = fopen(sohbet_dosyasi($id), 'c+');
    if (!$fp) return null;
    flock($fp, LOCK_EX);
    $icerik = (string)stream_get_contents($fp);
    // Boş = yeni sohbet. Dolu ama bozuksa üzerine yeni sohbet yazma, dur (bkz. json_oku)
    if (trim($icerik) !== '' && !is_array(json_decode($icerik, true))) {
        flock($fp, LOCK_UN);
        fclose($fp);
        veri_dosyasi_hatasi(sohbet_dosyasi($id), 'JSON bozuk');
    }
    $mevcut = json_decode($icerik, true);
    $yeni = $degistir(is_array($mevcut) ? $mevcut : null);
    if (is_array($yeni)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($yeni, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        fflush($fp);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    if (!is_array($yeni) && !is_array($mevcut)) @unlink(sohbet_dosyasi($id)); // boş dosya bırakma
    return is_array($yeni) ? $yeni : $mevcut;
}

/** Mesaj metnini doğrular; hata varsa açıklamasını döndürür */
function mesaj_hatasi(string $metin): ?string
{
    if (!mb_check_encoding($metin, 'UTF-8')) return 'Mesajda geçersiz karakterler var.';
    $uzunluk = mb_strlen($metin);
    if ($uzunluk === 0) return 'Boş mesaj gönderilemez.';
    if ($uzunluk > MESAJ_MAX_UZUNLUK) return 'Mesaj en fazla ' . MESAJ_MAX_UZUNLUK . ' karakter olabilir.';

    // Basit hız sınırı (oturum başına): son bir dakikadaki gönderimler
    $simdi = time();
    $_SESSION['mesaj_zamanlari'] = array_values(array_filter($_SESSION['mesaj_zamanlari'] ?? [], fn($t) => $t > $simdi - 60));
    if (count($_SESSION['mesaj_zamanlari']) >= MESAJ_DAKIKA_SINIRI) return 'Çok hızlı mesaj gönderiyorsunuz, biraz bekleyin.';
    return null;
}

/**
 * Mesaj ekler; sohbet yoksa oluşturur. $alici_id: sohbeti başlatan alıcı (satıcı yazıyorsa sohbetin alıcısı).
 * Dönen dizi güncel sohbettir.
 */
function mesaj_ekle(array $ilan, string $alici_id, string $gonderen_id, string $metin): ?array
{
    $_SESSION['mesaj_zamanlari'][] = time();
    $simdi = date('c');
    return sohbet_guncelle(sohbet_id($ilan['id'], $alici_id), function (?array $s) use ($ilan, $alici_id, $gonderen_id, $metin, $simdi) {
        $s ??= [
            'id'          => sohbet_id($ilan['id'], $alici_id),
            'ilan_id'     => $ilan['id'],
            'ilan_baslik' => $ilan['baslik'],
            'satici_id'   => $ilan['sahip_id'],
            'alici_id'    => $alici_id,
            'olusturma'   => $simdi,
            'okunan'      => [],
            'mesajlar'    => [],
        ];
        $s['ilan_baslik'] = $ilan['baslik']; // başlık değiştiyse güncel kalsın
        $s['mesajlar'][] = ['id' => yeni_id(), 'gonderen_id' => $gonderen_id, 'metin' => $metin, 'tarih' => $simdi];
        $s['guncelleme'] = $simdi;
        $s['okunan'][$gonderen_id] = count($s['mesajlar']); // kendi mesajını okumuş sayılır
        return $s;
    });
}

function sohbet_okundu(string $sohbet_id, string $kullanici_id): void
{
    sohbet_guncelle($sohbet_id, function (?array $s) use ($kullanici_id) {
        if (!$s || !sohbet_katilimci_mi($s, $kullanici_id)) return null;
        if (($s['okunan'][$kullanici_id] ?? 0) === count($s['mesajlar'])) return null; // değişiklik yok
        $s['okunan'][$kullanici_id] = count($s['mesajlar']);
        return $s;
    });
}

function sohbet_okunmamis(array $sohbet, string $kullanici_id): int
{
    $gorulen = (int)($sohbet['okunan'][$kullanici_id] ?? 0);
    $n = 0;
    foreach (array_slice($sohbet['mesajlar'], $gorulen) as $m) {
        if ($m['gonderen_id'] !== $kullanici_id) $n++;
    }
    return $n;
}

/** Kullanıcının dahil olduğu sohbetler, en son yazışılan en üstte */
function kullanici_sohbetleri(string $kullanici_id): array
{
    $liste = [];
    foreach (glob(SOHBET_DIR . '/*.json') ?: [] as $dosya) {
        $s = json_oku($dosya, null);
        if (is_array($s) && !empty($s['mesajlar']) && sohbet_katilimci_mi($s, $kullanici_id)) {
            $liste[] = $s;
        }
    }
    usort($liste, fn($a, $b) => strcmp($b['guncelleme'], $a['guncelleme']));
    return $liste;
}

/** Menüdeki rozet için: okunmamış mesaj toplamı */
function okunmamis_mesaj_sayisi(string $kullanici_id): int
{
    static $onbellek = [];
    if (!isset($onbellek[$kullanici_id])) {
        $onbellek[$kullanici_id] = array_sum(array_map(fn($s) => sohbet_okunmamis($s, $kullanici_id), kullanici_sohbetleri($kullanici_id)));
    }
    return $onbellek[$kullanici_id];
}

/** Bugünse saat, bu yılsa gün ay, değilse tam tarih */
function sohbet_zaman(string $iso): string
{
    $t = strtotime($iso);
    if (date('Y-m-d', $t) === date('Y-m-d')) return date('H:i', $t);
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return 'Dün';
    return tarih_bicim($iso);
}

/** Mesajı JSON'a hazırlar (sayfadaki JavaScript için) */
function mesaj_json(array $m, string $ben_id): array
{
    return ['id' => $m['id'], 'benim' => $m['gonderen_id'] === $ben_id, 'metin' => $m['metin'], 'saat' => date('H:i', strtotime($m['tarih']))];
}

/** Kullanıcı silinirken sohbetlerini de sil */
function sohbet_kullanici_temizle(string $kullanici_id): void
{
    foreach (glob(SOHBET_DIR . '/*.json') ?: [] as $dosya) {
        $s = json_oku($dosya, null);
        if (is_array($s) && sohbet_katilimci_mi($s, $kullanici_id)) @unlink($dosya);
    }
}
