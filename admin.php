<?php
/**
 * Yönetim paneli (sadece rol = admin)
 *   admin.php                 -> genel bakış
 *   admin.php?b=ilanlar       -> ilan yönetimi
 *   admin.php?b=onay          -> onay bekleyen ilanlar
 *   admin.php?b=inceleme      -> AI'ın şüpheli / çok düşük puanladığı ilanlar
 *   admin.php?b=sikayetler    -> ilan şikayetleri
 *   admin.php?b=kullanicilar  -> kullanıcı yönetimi
 *   admin.php?b=analiz        -> grafiklerle veri analizi
 *   admin.php?b=veri          -> veri tarayıcısı: JSON verisini tablo/JSON olarak gör, ekle, düzenle, sil
 */
require __DIR__ . '/includes/init.php';

$admin = admin_gerekli();

$BOLUMLER = ['panel' => 'Genel Bakış', 'inceleme' => 'AI Uyarıları', 'onay' => 'Onay Bekleyenler', 'ilanlar' => 'İlanlar', 'sikayetler' => 'Şikayetler', 'kullanicilar' => 'Kullanıcılar', 'analiz' => 'Analiz', 'veri' => 'Veri Tarayıcısı'];
$b = (string)($_GET['b'] ?? 'panel');
if (!isset($BOLUMLER[$b])) $b = 'panel';

/* ---------- Veri tarayıcısı: koleksiyonu JSON dosyası olarak indir ---------- */
if ($b === 'veri' && isset($_GET['indir']) && isset(VERI_KOLEKSIYONLARI[$_GET['k'] ?? ''])) {
    $k = $_GET['k'];
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="ogrenciden-' . $k . '-' . date('Ymd-His') . '.json"');
    echo json_encode(array_map(fn($r) => veri_goster($k, $r), veri_kayitlar($k)), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/* ---------- İşlemler (POST → işlem → aynı sayfaya dön) ---------- */
$veri_form = null; // veri tarayıcısında kaydetme hatası olursa editör yeniden gösterilir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = (string)($_POST['islem'] ?? '');
    $id    = (string)($_POST['id'] ?? '');
    $donus = 'admin.php?' . http_build_query(array_filter(['b' => $b, 'q' => $_GET['q'] ?? null]));

    switch ($islem) {
        case 'ilan_durum':
            $ilan = ilan_getir($id);
            $durum = (string)($_POST['durum'] ?? '');
            if ($ilan && isset(ILAN_DURUMLARI[$durum])) {
                $ilan['durum'] = $durum;
                if ($durum === 'kaldirildi') inceleme_kapat($ilan, 'kaldirildi', $admin['id']);
                ilan_kaydet($ilan);
                flash('basari', '“' . $ilan['baslik'] . '” ilanı: ' . ILAN_DURUMLARI[$durum] . '.');
            }
            break;

        case 'inceleme_temiz':
            $ilan = ilan_getir($id);
            if ($ilan && ($ilan['inceleme']['durum'] ?? '') === 'acik') {
                inceleme_kapat($ilan, 'temiz', $admin['id']);
                ilan_kaydet($ilan);
                flash('basari', '“' . $ilan['baslik'] . '” incelendi, sorun yok olarak işaretlendi.');
            }
            break;

        case 'sikayet_karar':
            $karar = (string)($_POST['karar'] ?? '');
            if (!in_array($karar, ['kabul', 'red'], true)) break;
            $s = sikayet_durum_degistir($id, $karar);
            if (!$s) break;
            if ($karar === 'kabul' && ($ilan = ilan_getir($s['ilan_id']))) {
                $ilan['durum'] = 'kaldirildi';
                ilan_kaydet($ilan);
                flash('basari', 'Şikayet haklı bulundu; “' . $ilan['baslik'] . '” yayından kaldırıldı.');
            } else {
                flash('basari', $karar === 'kabul' ? 'Şikayet haklı bulundu.' : 'Şikayet geçersiz sayıldı; satıcının güven durumuna işlenmeyecek.');
            }
            break;

        case 'ai_yeniden':
            $ilan = ilan_getir($id);
            if (($_POST['donus'] ?? '') === 'ilan' && $ilan) {
                $donus = 'ilan.php?id=' . urlencode($id) . '#ai';
            }
            if (!$ilan) {
                flash('hata', 'İlan bulunamadı.');
            } elseif (!ai_aktif()) {
                flash('hata', 'Gemini API anahtarı tanımlı değil (config.local.php).');
            } elseif (ai_suruyor($ilan)) {
                flash('uyari', '“' . $ilan['baslik'] . '” için AI değerlendirmesi zaten sürüyor; bitince sonuç ilan sayfasında görünecek.');
            } else {
                ai_arkaplan_baslat($id);
                flash('basari', '“' . $ilan['baslik'] . '” için AI değerlendirmesi ' . (isset($ilan['ai']) ? 'yeniden ' : '') . 'başlatıldı. Sonuç birkaç saniye içinde ilan sayfasında görünür.');
            }
            break;

        case 'ilan_sil':
            $ilan = ilan_getir($id);
            if ($ilan && ilan_sil($id)) {
                flash('basari', '“' . $ilan['baslik'] . '” ilanı ve görselleri silindi.');
            }
            break;

        case 'veri_kaydet':
            $vk = (string)($_POST['k'] ?? '');
            $eski_id = (string)($_POST['eski_id'] ?? '') ?: null;
            $metin = (string)($_POST['json'] ?? '');
            $sonuc = veri_kaydet($vk, $metin, $eski_id, $admin);
            if ($sonuc['hatalar']) {
                $veri_form = ['hatalar' => $sonuc['hatalar'], 'metin' => $metin, 'eski_id' => $eski_id];
                $_GET['k'] = $vk;
                break;
            }
            flash('basari', (VERI_KOLEKSIYONLARI[$vk]['ad']) . ': ' . $sonuc['kayit']['id'] . ($eski_id ? ' kaydı güncellendi.' : ' kaydı eklendi.')
                . (!empty($sonuc['ai_yenilendi']) ? ' İçerik değiştiği için AI değerlendirmesi yenileniyor.' : ''));
            $donus = 'admin.php?b=veri&k=' . urlencode($vk);
            break;

        case 'veri_sil':
            $vk = (string)($_POST['k'] ?? '');
            if (isset(VERI_KOLEKSIYONLARI[$vk])) {
                $hata = veri_sil($vk, $id, $admin);
                $hata ? flash('hata', $hata) : flash('basari', VERI_KOLEKSIYONLARI[$vk]['ad'] . ': ' . $id . ' kaydı silindi.');
                $donus = 'admin.php?b=veri&k=' . urlencode($vk);
            }
            break;

        case 'kullanici_onay':
            if ($k = kullanici_bul_id($id)) {
                $zorunlu = empty($k['onay_zorunlu']);
                kullanici_guncelle($id, ['onay_zorunlu' => $zorunlu]);
                flash('basari', $k['ad'] . ($zorunlu ? ' artık her ilanı için onay gerektiriyor.' : ' için elle konan onay zorunluluğu kaldırıldı.'));
            }
            break;

        case 'kullanici_rol':
        case 'kullanici_engel':
        case 'kullanici_sil':
            $k = kullanici_bul_id($id);
            if (!$k) break;
            // Kendini kilitlemeyi önle
            if ($k['id'] === $admin['id']) {
                flash('hata', 'Kendi hesabınızda bu işlemi yapamazsınız.');
                break;
            }
            if ($islem === 'kullanici_rol') {
                $yeni = admin_mi($k) ? 'uye' : 'admin';
                kullanici_guncelle($id, ['rol' => $yeni]);
                flash('basari', $k['ad'] . ($yeni === 'admin' ? ' artık yönetici.' : ' artık normal üye.'));
            } elseif ($islem === 'kullanici_engel') {
                $engelli = empty($k['engelli']);
                kullanici_guncelle($id, ['engelli' => $engelli]);
                flash('basari', $k['ad'] . ($engelli ? ' engellendi; giriş yapamaz.' : ' engeli kaldırıldı.'));
            } else {
                $adet = count(ilanlar_sahibe_gore($id));
                kullanici_sil($id);
                flash('basari', $k['ad'] . " ve $adet ilanı silindi.");
            }
            break;
    }
    if (!$veri_form) yonlendir($donus);
}

/* ---------- Veriler ---------- */
$ilanlar      = ilanlar_tumu();
$kullanicilar = kullanicilar();
$ad_haritasi  = array_column($kullanicilar, 'ad', 'id');

$q = trim((string)($_GET['q'] ?? ''));
$ara = fn(string $metin) => $q === '' || mb_stripos($metin, $q) !== false;

$aktif_ilan  = count(array_filter($ilanlar, fn($i) => ($i['durum'] ?? 'aktif') === 'aktif'));
$bekleyenler = array_values(array_filter($ilanlar, fn($i) => ($i['durum'] ?? '') === 'onay_bekliyor'));
$uyarilar    = ai_uyarili_ilanlar($ilanlar);
$tum_sikayet = sikayetler();
usort($tum_sikayet, fn($a, $b) => strcmp($b['tarih'], $a['tarih']));
$acik_sikayet = array_values(array_filter($tum_sikayet, fn($s) => $s['durum'] === 'acik'));
$ilan_sayisi = [];
foreach ($ilanlar as $i) {
    $ilan_sayisi[$i['sahip_id']] = ($ilan_sayisi[$i['sahip_id']] ?? 0) + 1;
}

$sayfa_basligi = 'Yönetim · ' . $BOLUMLER[$b];
require __DIR__ . '/includes/header.php';

/** Küçük bir POST butonu üretir (her işlem CSRF korumalı) */
function islem_butonu(string $islem, string $id, string $yazi, string $sinif = '', array $ek = [], string $onay = ''): string
{
    $html = '<form method="post" class="satir-form"' . ($onay ? ' data-onay="' . e($onay) . '"' : '') . '>' . csrf_alan()
          . '<input type="hidden" name="islem" value="' . e($islem) . '">'
          . '<input type="hidden" name="id" value="' . e($id) . '">';
    foreach ($ek as $ad => $deger) {
        $html .= '<input type="hidden" name="' . e($ad) . '" value="' . e($deger) . '">';
    }
    return $html . '<button type="submit" class="btn-mini ' . e($sinif) . '">' . e($yazi) . '</button></form>';
}
?>
<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span><a href="admin.php">Yönetim Paneli</a>
    <?php if ($b !== 'panel'): ?><span>›</span><span><?= e($BOLUMLER[$b]) ?></span><?php endif; ?>
</nav>

<div class="duzen">
    <aside class="kenar">
        <section class="panel admin-kimlik">
            <span class="rozet rozet-koyu">Yönetici</span>
            <strong><?= e($admin['ad']) ?></strong>
            <span class="soluk kucuk"><?= e($admin['email']) ?></span>
        </section>
        <section class="panel">
            <h3 class="panel-baslik">Yönetim Paneli</h3>
            <ul class="kategori-listesi">
                <li><a href="admin.php" class="<?= $b === 'panel' ? 'aktif' : '' ?>"><span>Genel Bakış</span></a></li>
                <li><a href="admin.php?b=inceleme" class="<?= $b === 'inceleme' ? 'aktif' : '' ?>"><span>AI Uyarıları</span><span class="sayi <?= $uyarilar ? 'sayi-uyari' : '' ?>"><?= count($uyarilar) ?></span></a></li>
                <li><a href="admin.php?b=onay" class="<?= $b === 'onay' ? 'aktif' : '' ?>"><span>Onay Bekleyenler</span><span class="sayi <?= $bekleyenler ? 'sayi-uyari' : '' ?>"><?= count($bekleyenler) ?></span></a></li>
                <li><a href="admin.php?b=sikayetler" class="<?= $b === 'sikayetler' ? 'aktif' : '' ?>"><span>Şikayetler</span><span class="sayi <?= $acik_sikayet ? 'sayi-uyari' : '' ?>"><?= count($acik_sikayet) ?></span></a></li>
                <li><a href="admin.php?b=ilanlar" class="<?= $b === 'ilanlar' ? 'aktif' : '' ?>"><span>İlanlar</span><span class="sayi"><?= count($ilanlar) ?></span></a></li>
                <li><a href="admin.php?b=kullanicilar" class="<?= $b === 'kullanicilar' ? 'aktif' : '' ?>"><span>Kullanıcılar</span><span class="sayi"><?= count($kullanicilar) ?></span></a></li>
            </ul>
        </section>
        <section class="panel">
            <h3 class="panel-baslik">Veri</h3>
            <ul class="kategori-listesi">
                <li><a href="admin.php?b=analiz" class="<?= $b === 'analiz' ? 'aktif' : '' ?>"><span>Analiz</span><i class="ph-light ph-chart-bar" aria-hidden="true"></i></a></li>
                <li><a href="admin.php?b=veri" class="<?= $b === 'veri' ? 'aktif' : '' ?>"><span>Veri Tarayıcısı</span><i class="ph-light ph-database" aria-hidden="true"></i></a></li>
            </ul>
        </section>
    </aside>

    <section class="sonuclar">

    <?php if ($b === 'panel'): ?>
        <div class="sonuc-ust"><h1 class="sonuc-baslik">Genel Bakış</h1></div>
        <?php if ($uyarilar): ?>
            <a href="admin.php?b=inceleme" class="ai-uyari-serit">
                <i class="ph-light ph-warning-circle" aria-hidden="true"></i>
                <span><strong><?= count($uyarilar) ?> ilan</strong> yapay zekâ tarafından incelemeye işaretlendi: şüpheli ya da çok düşük puanlı.</span>
                <span class="ai-uyari-git">İncele →</span>
            </a>
        <?php endif; ?>
        <div class="istatistikler istatistikler-4">
            <div class="istatistik"><span>Toplam İlan</span><strong><?= count($ilanlar) ?></strong></div>
            <div class="istatistik"><span>Yayında</span><strong><?= $aktif_ilan ?></strong></div>
            <a href="admin.php?b=onay" class="istatistik <?= $bekleyenler ? 'istatistik-uyari' : '' ?>"><span>Onay Bekleyen</span><strong><?= count($bekleyenler) ?></strong></a>
            <a href="admin.php?b=sikayetler" class="istatistik <?= $acik_sikayet ? 'istatistik-uyari' : '' ?>"><span>Açık Şikayet</span><strong><?= count($acik_sikayet) ?></strong></a>
        </div>

        <div class="admin-izgara">
            <section class="panel">
                <h3 class="panel-baslik">Son İlanlar</h3>
                <?php if (!$ilanlar): ?><p class="soluk">Henüz ilan yok.</p><?php endif; ?>
                <ul class="admin-mini-liste">
                    <?php foreach (array_slice($ilanlar, 0, 6) as $i): ?>
                        <li>
                            <a href="ilan.php?id=<?= e($i['id']) ?>"><?= e($i['baslik']) ?></a>
                            <span><?= e(fiyat_goster($i)) ?> · <?= e(tarih_bicim($i['olusturma'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="admin.php?b=ilanlar" class="panel-alt-link">Tüm ilanları yönet →</a>
            </section>
            <section class="panel">
                <h3 class="panel-baslik">Son Üyeler</h3>
                <ul class="admin-mini-liste">
                    <?php foreach (array_slice(array_reverse($kullanicilar), 0, 6) as $k): ?>
                        <li>
                            <strong><?= e($k['ad']) ?></strong>
                            <span><?= e($k['email']) ?> · <?= e(tarih_bicim($k['olusturma'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="admin.php?b=kullanicilar" class="panel-alt-link">Tüm kullanıcıları yönet →</a>
            </section>
            <section class="panel">
                <h3 class="panel-baslik">Yapay Zeka (Gemini)</h3>
                <?php $ayar = ai_ayarlar(); $ai_hazir = count(array_filter($ilanlar, fn($i) => ($i['ai']['durum'] ?? '') === 'hazir')); ?>
                <ul class="admin-mini-liste">
                    <li><strong>Durum</strong><span><?= ai_aktif() ? 'Açık — API anahtarı tanımlı' : 'Kapalı — config.local.php içinde gemini_api_key boş' ?></span></li>
                    <li><strong>Model</strong><span><?= e($ayar['model']) ?> · internet araştırması <?= $ayar['arama'] ? 'açık' : 'kapalı' ?></span></li>
                    <li><strong>Değerlendirilen ilan</strong><span><?= $ai_hazir ?> / <?= count($ilanlar) ?></span></li>
                </ul>
            </section>
            <section class="panel">
                <h3 class="panel-baslik">Kategorilere Göre İlanlar</h3>
                <?php $sayilar = kategori_sayilari($ilanlar); $en_cok = max(1, max($sayilar)); ?>
                <ul class="cubuk-liste">
                    <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                        <li>
                            <span class="cubuk-etiket"><?= e($isim) ?></span>
                            <span class="cubuk"><span style="width: <?= round($sayilar[$anahtar] / $en_cok * 100) ?>%"></span></span>
                            <span class="cubuk-deger"><?= $sayilar[$anahtar] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>

    <?php elseif ($b === 'inceleme'): ?>
        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik">AI Uyarıları</h1>
                <p class="sonuc-ozet">Yapay zekânın garip ya da şüpheli bulduğu veya çok düşük puanladığı ilanlar. İlanlar yayında kalır; incelemek size kalmış.</p>
            </div>
        </div>
        <?php if (!$uyarilar): ?>
            <div class="bos-durum"><div class="bos-ikon">✓</div><h2>İncelenecek ilan yok</h2><p>Yapay zekâ şu an şüpheli bir ilan görmüyor.</p></div>
        <?php endif; ?>
        <?php foreach ($uyarilar as $i):
            $sahip = kullanici_bul_id($i['sahip_id']);
            $ai = $i['ai'] ?? [];
            $kapak = $i['gorseller'][0] ?? null; ?>
            <article class="onay-kart ai-uyari-kart">
                <a href="ilan.php?id=<?= e($i['id']) ?>" class="onay-gorsel">
                    <?php if ($kapak): ?><img src="<?= e(gorsel_url($i['id'], $kapak)) ?>" alt=""><?php else: ?><span class="gorsel-yok">Görsel yok</span><?php endif; ?>
                </a>
                <div class="onay-bilgi">
                    <a href="ilan.php?id=<?= e($i['id']) ?>" class="tablo-baslik"><?= e($i['baslik']) ?></a>
                    <span class="tablo-alt"><?= e(kategori_yolu($i, ' · ')) ?> · <?= e(fiyat_goster($i)) ?> · <?= e(ILAN_DURUMLARI[$i['durum'] ?? 'aktif'] ?? '') ?> · işaret: <?= e(gecen_sure($i['inceleme']['tarih'])) ?></span>
                    <ul class="ai-uyari-nedenler">
                        <?php foreach ($i['inceleme']['nedenler'] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
                    </ul>
                    <?php if ($ai): ?>
                        <div class="onay-ai">✦ AI: Durum <?= (int)($ai['durum_puani'] ?? 0) ?>/5 · Fiyat <?= (int)($ai['fiyat_puani'] ?? 0) ?>/5 · Alınabilirlik <?= (int)($ai['alinabilirlik_puani'] ?? 0) ?>/5<?= ($ai['piyasa_fiyat_araligi'] ?? '') !== '' ? ' · Piyasa: ' . e($ai['piyasa_fiyat_araligi']) : '' ?> — <?= e($ai['ozet'] ?? '') ?></div>
                    <?php endif; ?>
                    <p class="onay-aciklama"><?= e(mb_strimwidth($i['aciklama'], 0, 220, '…')) ?></p>
                    <div class="onay-satici">
                        <a href="satici.php?id=<?= e($i['sahip_id']) ?>"><strong><?= e($sahip['ad'] ?? 'Silinmiş kullanıcı') ?></strong></a>
                        <span class="soluk kucuk"><?= $ilan_sayisi[$i['sahip_id']] ?? 0 ?> ilan</span>
                    </div>
                </div>
                <div class="onay-islem">
                    <?= islem_butonu('inceleme_temiz', $i['id'], 'Sorun yok', 'btn-mini-yesil') ?>
                    <?php if (($i['durum'] ?? 'aktif') !== 'kaldirildi'): ?>
                        <?= islem_butonu('ilan_durum', $i['id'], 'Yayından kaldır', 'btn-mini-kirmizi', ['durum' => 'kaldirildi']) ?>
                    <?php endif; ?>
                    <a href="ilan.php?id=<?= e($i['id']) ?>" class="btn-mini">İlanı aç</a>
                </div>
            </article>
        <?php endforeach; ?>

    <?php elseif ($b === 'onay'): ?>
        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik">Onay Bekleyen İlanlar</h1>
                <p class="sonuc-ozet">Düşük puanlı veya şikayet almış kullanıcıların ilanları yayına girmeden önce burada bekler.</p>
            </div>
        </div>
        <?php if (!$bekleyenler): ?>
            <div class="bos-durum"><div class="bos-ikon">✓</div><h2>Onay bekleyen ilan yok</h2><p>Her şey yolunda.</p></div>
        <?php endif; ?>
        <?php foreach ($bekleyenler as $i):
            $sahip = kullanici_bul_id($i['sahip_id']);
            $od = $sahip ? onay_durumu($sahip) : ['nedenler' => []];
            $sp = satici_puani($i['sahip_id']);
            $kapak = $i['gorseller'][0] ?? null; ?>
            <article class="onay-kart">
                <a href="ilan.php?id=<?= e($i['id']) ?>" class="onay-gorsel">
                    <?php if ($kapak): ?><img src="<?= e(gorsel_url($i['id'], $kapak)) ?>" alt=""><?php else: ?><span class="gorsel-yok">Görsel yok</span><?php endif; ?>
                </a>
                <div class="onay-bilgi">
                    <a href="ilan.php?id=<?= e($i['id']) ?>" class="tablo-baslik"><?= e($i['baslik']) ?></a>
                    <span class="tablo-alt"><?= e(kategori_yolu($i, ' · ')) ?> · <?= e(fiyat_goster($i)) ?> · <?= e(tarih_bicim($i['olusturma'], true)) ?></span>
                    <p class="onay-aciklama"><?= e(mb_strimwidth($i['aciklama'], 0, 220, '…')) ?></p>
                    <div class="onay-satici">
                        <a href="satici.php?id=<?= e($i['sahip_id']) ?>"><strong><?= e($sahip['ad'] ?? 'Silinmiş kullanıcı') ?></strong></a>
                        <?php if ($sp['sayi']): ?><?= yildiz_html($sp['ortalama']) ?> <span class="soluk kucuk"><?= e(number_format($sp['ortalama'], 1, ',', '')) ?> (<?= $sp['sayi'] ?>)</span><?php endif; ?>
                        <?php foreach ($od['nedenler'] as $n): ?><span class="durum-rozet durum-kaldirildi"><?= e($n) ?></span><?php endforeach; ?>
                    </div>
                    <?php if (($i['ai']['durum'] ?? '') === 'hazir'): ?>
                        <div class="onay-ai">✦ AI: Durum <?= (int)$i['ai']['durum_puani'] ?>/5 · Fiyat <?= (int)$i['ai']['fiyat_puani'] ?>/5 · Alınabilirlik <?= (int)$i['ai']['alinabilirlik_puani'] ?>/5 — <?= e($i['ai']['ozet']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="onay-islem">
                    <?= islem_butonu('ilan_durum', $i['id'], 'Onayla ve yayınla', 'btn-mini-yesil', ['durum' => 'aktif']) ?>
                    <?= islem_butonu('ilan_durum', $i['id'], 'Reddet', '', ['durum' => 'kaldirildi']) ?>
                </div>
            </article>
        <?php endforeach; ?>

    <?php elseif ($b === 'sikayetler'): ?>
        <?php $goster = ($_GET['tum'] ?? '') === '1' ? $tum_sikayet : $acik_sikayet; ?>
        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik">Şikayetler</h1>
                <p class="sonuc-ozet"><strong><?= count($acik_sikayet) ?></strong> açık şikayet · toplam <?= count($tum_sikayet) ?></p>
            </div>
            <a href="admin.php?b=sikayetler<?= ($_GET['tum'] ?? '') === '1' ? '' : '&tum=1' ?>" class="btn btn-cizgi">
                <?= ($_GET['tum'] ?? '') === '1' ? 'Sadece açıkları göster' : 'Tümünü göster' ?>
            </a>
        </div>
        <div class="tablo-kap">
            <table class="tablo">
                <thead><tr><th>İlan</th><th>Neden</th><th>Şikayet eden</th><th>Satıcı</th><th>Tarih</th><th>Durum</th><th class="sag">Karar</th></tr></thead>
                <tbody>
                <?php foreach ($goster as $s): $ilan_var = ilan_getir($s['ilan_id']) !== null; ?>
                    <tr>
                        <td>
                            <?php if ($ilan_var): ?>
                                <a href="ilan.php?id=<?= e($s['ilan_id']) ?>" class="tablo-baslik"><?= e($s['ilan_baslik']) ?></a>
                            <?php else: ?>
                                <span class="tablo-baslik"><?= e($s['ilan_baslik']) ?></span><span class="tablo-alt">İlan silinmiş</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= e(SIKAYET_NEDENLERI[$s['neden']] ?? $s['neden']) ?></strong>
                            <?php if ($s['aciklama'] !== ''): ?><span class="tablo-alt sikayet-not">“<?= e($s['aciklama']) ?>”</span><?php endif; ?>
                        </td>
                        <td><?= e($ad_haritasi[$s['sikayet_eden_id']] ?? 'Silinmiş') ?></td>
                        <td><a href="satici.php?id=<?= e($s['sahip_id']) ?>"><?= e($ad_haritasi[$s['sahip_id']] ?? 'Silinmiş') ?></a></td>
                        <td><?= e(tarih_bicim($s['tarih'])) ?></td>
                        <td><span class="durum-rozet durum-sikayet-<?= e($s['durum']) ?>"><?= e(SIKAYET_DURUMLARI[$s['durum']] ?? $s['durum']) ?></span></td>
                        <td class="sag islemler">
                            <?php if ($s['durum'] === 'acik'): ?>
                                <?= islem_butonu('sikayet_karar', $s['id'], $ilan_var ? 'Haklı · ilanı kaldır' : 'Haklı', 'btn-mini-kirmizi', ['karar' => 'kabul']) ?>
                                <?= islem_butonu('sikayet_karar', $s['id'], 'Geçersiz', '', ['karar' => 'red']) ?>
                            <?php else: ?>
                                <span class="soluk kucuk">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$goster): ?><tr><td colspan="7" class="tablo-bos">Şikayet yok.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($b === 'ilanlar'): ?>
        <?php $liste = array_filter($ilanlar, fn($i) => $ara($i['baslik'] . ' ' . $i['id'] . ' ' . ($ad_haritasi[$i['sahip_id']] ?? ''))); ?>
        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik">İlanlar</h1>
                <p class="sonuc-ozet"><strong><?= count($liste) ?></strong> ilan</p>
            </div>
            <form method="get" class="admin-ara">
                <input type="hidden" name="b" value="ilanlar">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Başlık, ilan no veya satıcı">
                <button class="btn btn-koyu">Ara</button>
            </form>
        </div>
        <div class="tablo-kap">
            <table class="tablo">
                <thead><tr><th>İlan</th><th>Satıcı</th><th>Fiyat</th><th>Tarih</th><th>Durum</th><th>AI</th><th class="sag">İşlemler</th></tr></thead>
                <tbody>
                <?php foreach ($liste as $i): $durum = $i['durum'] ?? 'aktif'; ?>
                    <tr>
                        <td>
                            <a href="ilan.php?id=<?= e($i['id']) ?>" class="tablo-baslik"><?= e($i['baslik']) ?></a>
                            <span class="tablo-alt">#<?= e($i['id']) ?> · <?= e(kategori_yolu($i, ' · ')) ?> · <?= count($i['gorseller'] ?? []) ?> foto</span>
                        </td>
                        <td><?= e($ad_haritasi[$i['sahip_id']] ?? 'Silinmiş kullanıcı') ?></td>
                        <td class="kalin"><?= e(fiyat_goster($i)) ?></td>
                        <td><?= e(tarih_bicim($i['olusturma'])) ?></td>
                        <td><span class="durum-rozet durum-<?= e($durum) ?>"><?= e(ILAN_DURUMLARI[$durum] ?? $durum) ?></span></td>
                        <td>
                            <?php $ai_d = $i['ai']['durum'] ?? null; ?>
                            <?php if ($ai_d === 'hazir'): ?>
                                <span class="durum-rozet durum-aktif" title="Durum / Fiyat / Alınabilirlik">★ <?= (int)$i['ai']['durum_puani'] ?> · <?= (int)$i['ai']['fiyat_puani'] ?> · <?= (int)$i['ai']['alinabilirlik_puani'] ?></span>
                            <?php elseif ($ai_d === 'hata'): ?>
                                <span class="durum-rozet durum-kaldirildi" title="<?= e($i['ai']['hata'] ?? '') ?>">Hata</span>
                            <?php elseif ($ai_d): ?>
                                <span class="durum-rozet durum-uye">Çalışıyor</span>
                            <?php else: ?>
                                <span class="soluk kucuk">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="sag islemler">
                            <?php if (ai_aktif()): ?>
                                <?= islem_butonu('ai_yeniden', $i['id'], $ai_d ? 'AI yenile' : 'AI çalıştır') ?>
                            <?php endif; ?>
                            <?php if ($durum === 'aktif' || $durum === 'satildi'): ?>
                                <?= islem_butonu('ilan_durum', $i['id'], 'Yayından kaldır', '', ['durum' => 'kaldirildi']) ?>
                            <?php elseif ($durum === 'onay_bekliyor'): ?>
                                <?= islem_butonu('ilan_durum', $i['id'], 'Onayla', 'btn-mini-yesil', ['durum' => 'aktif']) ?>
                                <?= islem_butonu('ilan_durum', $i['id'], 'Reddet', '', ['durum' => 'kaldirildi']) ?>
                            <?php else: ?>
                                <?= islem_butonu('ilan_durum', $i['id'], 'Yayınla', 'btn-mini-yesil', ['durum' => 'aktif']) ?>
                            <?php endif; ?>
                            <?= islem_butonu('ilan_sil', $i['id'], 'Sil', 'btn-mini-kirmizi', [], '“' . $i['baslik'] . '” ilanı görselleriyle birlikte kalıcı olarak silinecek. Emin misiniz?') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$liste): ?><tr><td colspan="7" class="tablo-bos">İlan bulunamadı.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($b === 'kullanicilar'): ?>
        <?php $liste = array_filter($kullanicilar, fn($k) => $ara($k['ad'] . ' ' . $k['email'])); ?>
        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik">Kullanıcılar</h1>
                <p class="sonuc-ozet"><strong><?= count($liste) ?></strong> kullanıcı</p>
            </div>
            <form method="get" class="admin-ara">
                <input type="hidden" name="b" value="kullanicilar">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Ad veya e-posta">
                <button class="btn btn-koyu">Ara</button>
            </form>
        </div>
        <div class="tablo-kap">
            <table class="tablo">
                <thead><tr><th>Kullanıcı</th><th>Rol</th><th>İlan</th><th>Güven</th><th>Üyelik</th><th>Durum</th><th class="sag">İşlemler</th></tr></thead>
                <tbody>
                <?php foreach ($liste as $k): $ben = $k['id'] === $admin['id']; ?>
                    <tr>
                        <td>
                            <div class="tablo-kisi">
                                <span class="avatar avatar-kucuk"><?= e(bas_harfler($k['ad'])) ?></span>
                                <div>
                                    <span class="tablo-baslik"><?= e($k['ad']) ?><?= $ben ? ' <em class="soluk">(siz)</em>' : '' ?></span>
                                    <span class="tablo-alt"><?= e($k['email']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="durum-rozet <?= admin_mi($k) ? 'durum-admin' : 'durum-uye' ?>"><?= admin_mi($k) ? 'Yönetici' : 'Üye' ?></span></td>
                        <td><?= $ilan_sayisi[$k['id']] ?? 0 ?></td>
                        <td>
                            <?php $sp = satici_puani($k['id']); $od = onay_durumu($k); ?>
                            <span class="tablo-alt guven-satir">
                                <?= $sp['sayi'] ? '★ ' . e(number_format($sp['ortalama'], 1, ',', '')) . ' (' . $sp['sayi'] . ')' : 'Puan yok' ?>
                                · <?= sikayet_eden_sayisi($k['id']) ?> şikayet
                            </span>
                            <?php if ($od['gerekli']): ?>
                                <span class="durum-rozet durum-onay_bekliyor" title="<?= e(implode('; ', $od['nedenler'])) ?>">Onaya tabi</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(tarih_bicim($k['olusturma'])) ?></td>
                        <td><span class="durum-rozet <?= empty($k['engelli']) ? 'durum-aktif' : 'durum-kaldirildi' ?>"><?= empty($k['engelli']) ? 'Aktif' : 'Engelli' ?></span></td>
                        <td class="sag islemler">
                            <?php if ($ben): ?>
                                <span class="soluk kucuk">—</span>
                            <?php else: ?>
                                <?php if (!admin_mi($k)): ?>
                                    <?= islem_butonu('kullanici_onay', $k['id'], empty($k['onay_zorunlu']) ? 'Onaya tabi tut' : 'Elle onayı kaldır') ?>
                                <?php endif; ?>
                                <?= islem_butonu('kullanici_rol', $k['id'], admin_mi($k) ? 'Yöneticiliği al' : 'Yönetici yap') ?>
                                <?= islem_butonu('kullanici_engel', $k['id'], empty($k['engelli']) ? 'Engelle' : 'Engeli kaldır', empty($k['engelli']) ? '' : 'btn-mini-yesil') ?>
                                <?= islem_butonu('kullanici_sil', $k['id'], 'Sil', 'btn-mini-kirmizi', [], $k['ad'] . ' ve tüm ilanları kalıcı olarak silinecek. Emin misiniz?') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$liste): ?><tr><td colspan="7" class="tablo-bos">Kullanıcı bulunamadı.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($b === 'analiz'): ?>
        <?php require __DIR__ . '/includes/admin-analiz.php'; ?>

    <?php elseif ($b === 'veri'): ?>
        <?php require __DIR__ . '/includes/admin-veri.php'; ?>
    <?php endif; ?>

    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
