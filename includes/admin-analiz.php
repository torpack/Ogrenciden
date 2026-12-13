<?php
/**
 * Yönetim paneli › Analiz. admin.php içinden include edilir.
 * Veri burada hesaplanır ve sayfaya JSON olarak konur; grafikleri Chart.js çizer (assets/js/analiz.js).
 * Her grafiğin altında aynı verinin tablosu var.
 *   aralik = 7 | 30 | 90  (gün)
 * @var array $ilanlar
 * @var array $kullanicilar
 * @var array $ad_haritasi
 */
$ARALIKLAR = [7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün'];
$aralik = (int)($_GET['aralik'] ?? 30);
if (!isset($ARALIKLAR[$aralik])) $aralik = 30;

const ANALIZ_RENKLER = ['#257de0', '#f47230', '#00b894', '#f2a600']; // doğrulanmış kategorik sıra (açık tema), ILAN_DURUMLARI sırasıyla

/* ---------- Veriyi topla ---------- */
$sohbetler = veri_sohbetler();
$mesajlar  = array_merge(...array_map(fn($s) => $s['mesajlar'] ?? [], $sohbetler ?: [[]]));
$gunler = [];
for ($i = $aralik - 1; $i >= 0; $i--) $gunler[date('Y-m-d', strtotime("-$i day"))] = 0;
$gune_gore = function (array $kayitlar, string $alan) use ($gunler): array {
    foreach ($kayitlar as $r) {
        $g = isset($r[$alan]) ? date('Y-m-d', strtotime($r[$alan])) : null;
        if ($g !== null && isset($gunler[$g])) $gunler[$g]++;
    }
    return $gunler;
};
$seri_ilan   = $gune_gore($ilanlar, 'olusturma');
$seri_uye    = $gune_gore($kullanicilar, 'olusturma');
$seri_mesaj  = $gune_gore($mesajlar, 'tarih');

$fiyatlar = array_map(fn($i) => (float)$i['fiyat'], $ilanlar);
sort($fiyatlar);
$medyan = $fiyatlar ? (count($fiyatlar) % 2 ? $fiyatlar[intdiv(count($fiyatlar), 2)] : ($fiyatlar[count($fiyatlar) / 2 - 1] + $fiyatlar[count($fiyatlar) / 2]) / 2) : 0;

$FIYAT_ARALIKLARI = ['Ücretsiz' => [0, 0], '1–100 ₺' => [0.01, 100], '100–500 ₺' => [100.01, 500], '500–2.000 ₺' => [500.01, 2000], '2.000–10.000 ₺' => [2000.01, 10000], '10.000 ₺ +' => [10000.01, INF]];
$fiyat_dagilim = array_map(fn($a) => count(array_filter($fiyatlar, fn($f) => $f >= $a[0] && $f <= $a[1])), $FIYAT_ARALIKLARI);

$kat_sayi = [];
foreach (kategori_sayilari($ilanlar) as $anahtar => $n) $kat_sayi[KATEGORILER[$anahtar]] = $n;
arsort($kat_sayi);

$durum_sayi = array_map(fn($d) => count(array_filter($ilanlar, fn($i) => ($i['durum'] ?? 'aktif') === $d)), array_combine(array_keys(ILAN_DURUMLARI), array_keys(ILAN_DURUMLARI)));

$ai_hazir = array_values(array_filter($ilanlar, fn($i) => ($i['ai']['durum'] ?? '') === 'hazir'));
$ai_ort = [];
foreach (['durum_puani' => 'Ürün durumu', 'fiyat_puani' => 'Fiyat / piyasa', 'alinabilirlik_puani' => 'Alınabilirlik'] as $alan => $ad) {
    $p = array_filter(array_map(fn($i) => $i['ai'][$alan] ?? null, $ai_hazir), 'is_numeric');
    $ai_ort[$ad] = $p ? round(array_sum($p) / count($p), 1) : 0;
}
$supheli = count(array_filter($ai_hazir, fn($i) => !empty($i['ai']['supheli'])));

$sikayet_neden = array_fill_keys(array_values(SIKAYET_NEDENLERI), 0);
foreach (sikayetler() as $s) $sikayet_neden[SIKAYET_NEDENLERI[$s['neden']] ?? $s['neden']] = ($sikayet_neden[SIKAYET_NEDENLERI[$s['neden']] ?? $s['neden']] ?? 0) + 1;
arsort($sikayet_neden);

$saticilar = [];
foreach ($ilanlar as $i) {
    $saticilar[$i['sahip_id']] ??= ['ad' => $ad_haritasi[$i['sahip_id']] ?? '(silinmiş)', 'ilan' => 0, 'deger' => 0.0];
    $saticilar[$i['sahip_id']]['ilan']++;
    $saticilar[$i['sahip_id']]['deger'] += (float)$i['fiyat'];
}
uasort($saticilar, fn($a, $b) => $b['ilan'] <=> $a['ilan'] ?: $b['deger'] <=> $a['deger']);

$son = fn(array $seri) => array_sum($seri);

// Favoriler: her ilanı kaç kişi favorilemiş
$favori_say = [];
foreach ($kullanicilar as $k) foreach (favoriler($k) as $fid) $favori_say[$fid] = ($favori_say[$fid] ?? 0) + 1;
$ilan_haritasi = array_column($ilanlar, null, 'id');
$favori_say = array_filter($favori_say, fn($n, $fid) => isset($ilan_haritasi[$fid]), ARRAY_FILTER_USE_BOTH);
arsort($favori_say);

/* ---------- Chart.js için veri (çizimi assets/js/analiz.js yapar) ---------- */
$gunluk = fn(array $seri, string $birim) => [
    'tur'       => 'gunluk',
    'etiketler' => array_map(fn($g) => date('j.m', strtotime($g)), array_keys($seri)),
    'tam'       => array_map(fn($g) => tarih_bicim($g), array_keys($seri)),
    'veri'      => array_values($seri),
    'birim'     => $birim,
];
$yatay_veri = fn(array $satirlar, string $birim, ?float $max = null) => [
    'tur' => 'yatay', 'etiketler' => array_map('strval', array_keys($satirlar)), 'veri' => array_values($satirlar), 'birim' => $birim, 'max' => $max,
];
$GRAFIKLER = [
    'ilan'     => $gunluk($seri_ilan, 'ilan'),
    'uye'      => $gunluk($seri_uye, 'üye'),
    'mesaj'    => $gunluk($seri_mesaj, 'mesaj'),
    'kategori' => $yatay_veri($kat_sayi, 'ilan'),
    'fiyat'    => $yatay_veri($fiyat_dagilim, 'ilan'),
    'durum'    => [
        'tur' => 'parca', 'birim' => 'ilan', 'renkler' => ANALIZ_RENKLER,
        'etiketler' => array_map(fn($d) => ILAN_DURUMLARI[$d], array_keys($durum_sayi)),
        'veri' => array_values($durum_sayi),
    ],
    'ai'       => $yatay_veri($ai_ort, '/ 5', 5),
    'sikayet'  => $yatay_veri($sikayet_neden, 'şikayet'),
];

/** Grafik alanı: Chart.js'in çizeceği tuval (ekran okuyucu için özet etiketli) */
$grafik = fn(string $id, string $etiket, int $yukseklik) =>
    '<div class="grafik-kutu" style="height: ' . $yukseklik . 'px"><canvas id="grafik-' . $id . '" role="img" aria-label="' . e($etiket) . '"></canvas></div>';

/** Grafiğin altındaki "tablo olarak göster" */
$tablo = function (array $satirlar, string $s1, string $s2): string {
    $html = '<details class="analiz-tablo"><summary>Tablo olarak göster</summary><table class="tablo"><thead><tr><th>' . e($s1) . '</th><th class="sag">' . e($s2) . '</th></tr></thead><tbody>';
    foreach ($satirlar as $a => $v) $html .= '<tr><td>' . e((string)$a) . '</td><td class="sag kalin">' . e((string)$v) . '</td></tr>';
    return $html . '</tbody></table></details>';
};
?>
<div class="sonuc-ust">
    <div>
        <h1 class="sonuc-baslik">Analiz</h1>
        <p class="sonuc-ozet">Sitenin verisinden canlı hesaplanır · <?= e(tarih_bicim(date('c'), true)) ?></p>
    </div>
    <nav class="veri-gorunum" aria-label="Zaman aralığı">
        <?php foreach ($ARALIKLAR as $g => $ad): ?>
            <a href="admin.php?b=analiz&amp;aralik=<?= $g ?>" class="<?= $g === $aralik ? 'secili' : '' ?>"<?= $g === $aralik ? ' aria-current="true"' : '' ?>><?= e($ad) ?></a>
        <?php endforeach; ?>
    </nav>
</div>

<div class="analiz" id="analiz">
    <div class="analiz-kpi">
        <div class="istatistik"><span>Toplam ilan</span><strong><?= count($ilanlar) ?></strong><small>+<?= $son($seri_ilan) ?> · <?= e(mb_strtolower($ARALIKLAR[$aralik])) ?></small></div>
        <div class="istatistik"><span>Yayında</span><strong><?= $durum_sayi['aktif'] ?></strong><small>ilanların %<?= count($ilanlar) ? round($durum_sayi['aktif'] / count($ilanlar) * 100) : 0 ?>'i · <?= $durum_sayi['satildi'] ?> satıldı</small></div>
        <div class="istatistik"><span>Üye</span><strong><?= count($kullanicilar) ?></strong><small>+<?= $son($seri_uye) ?> · <?= e(mb_strtolower($ARALIKLAR[$aralik])) ?></small></div>
        <div class="istatistik"><span>Mesaj</span><strong><?= count($mesajlar) ?></strong><small><?= count($sohbetler) ?> sohbette</small></div>
        <div class="istatistik"><span>Medyan fiyat</span><strong><?= e(fiyat_bicim($medyan)) ?></strong><small>toplam <?= e(fiyat_bicim(array_sum($fiyatlar))) ?></small></div>
        <div class="istatistik"><span>AI değerlendirmesi</span><strong>%<?= count($ilanlar) ? round(count($ai_hazir) / count($ilanlar) * 100) : 0 ?></strong><small><?= count($ai_hazir) ?> / <?= count($ilanlar) ?> ilan</small></div>
    </div>

    <section class="panel analiz-kart analiz-genis">
        <h3 class="panel-baslik">Günlük hareket <span class="soluk">· <?= e(mb_strtolower($ARALIKLAR[$aralik])) ?></span></h3>
        <div class="analiz-kucukler">
            <div><h4>Yeni ilan <strong><?= $son($seri_ilan) ?></strong></h4><?= $grafik('ilan', 'Günlük yeni ilan sayısı', 150) ?></div>
            <div><h4>Yeni üye <strong><?= $son($seri_uye) ?></strong></h4><?= $grafik('uye', 'Günlük yeni üye sayısı', 150) ?></div>
            <div><h4>Mesaj <strong><?= $son($seri_mesaj) ?></strong></h4><?= $grafik('mesaj', 'Günlük mesaj sayısı', 150) ?></div>
        </div>
        <details class="analiz-tablo"><summary>Tablo olarak göster</summary>
            <table class="tablo"><thead><tr><th>Gün</th><th class="sag">Yeni ilan</th><th class="sag">Yeni üye</th><th class="sag">Mesaj</th></tr></thead><tbody>
            <?php foreach (array_reverse(array_keys($gunler)) as $g): ?>
                <tr><td><?= e(tarih_bicim($g)) ?></td><td class="sag kalin"><?= $seri_ilan[$g] ?></td><td class="sag kalin"><?= $seri_uye[$g] ?></td><td class="sag kalin"><?= $seri_mesaj[$g] ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </details>
    </section>

    <section class="panel analiz-kart">
        <h3 class="panel-baslik">Kategoriye göre ilan</h3>
        <?= $grafik('kategori', 'Kategoriye göre ilan sayısı', 32 * count($kat_sayi) + 16) ?>
        <?= $tablo($kat_sayi, 'Kategori', 'İlan') ?>
    </section>

    <section class="panel analiz-kart">
        <h3 class="panel-baslik">Fiyat aralıkları</h3>
        <?= $grafik('fiyat', 'Fiyat aralıklarına göre ilan sayısı', 32 * count($fiyat_dagilim) + 16) ?>
        <?= $tablo($fiyat_dagilim, 'Fiyat aralığı', 'İlan') ?>
    </section>

    <section class="panel analiz-kart">
        <h3 class="panel-baslik">İlan durumu</h3>
        <?= $grafik('durum', implode(', ', array_map(fn($d, $n) => ILAN_DURUMLARI[$d] . ' ' . $n, array_keys($durum_sayi), $durum_sayi)), 92) ?>
        <?= $tablo(array_combine(array_map(fn($d) => ILAN_DURUMLARI[$d], array_keys($durum_sayi)), $durum_sayi), 'Durum', 'İlan') ?>
    </section>

    <section class="panel analiz-kart">
        <h3 class="panel-baslik">AI puan ortalamaları <span class="soluk">· 5 üzerinden</span></h3>
        <?php if (!$ai_hazir): ?>
            <p class="soluk">Henüz AI ile değerlendirilmiş ilan yok.</p>
        <?php else: ?>
            <?= $grafik('ai', 'AI puan ortalamaları, 5 üzerinden', 120) ?>
            <p class="analiz-not"><strong><?= count($ai_hazir) ?></strong> değerlendirmeye göre · <a href="admin.php?b=inceleme"><?= $supheli ?> ilan şüpheli işaretlendi</a></p>
            <?= $tablo($ai_ort, 'Puan', 'Ortalama') ?>
        <?php endif; ?>
    </section>

    <section class="panel analiz-kart">
        <h3 class="panel-baslik">Şikayet nedenleri</h3>
        <?php if (!array_sum($sikayet_neden)): ?>
            <p class="soluk">Henüz şikayet yok.</p>
        <?php else: ?>
            <?= $grafik('sikayet', 'Şikayet nedenleri', 32 * count($sikayet_neden) + 16) ?>
            <?= $tablo($sikayet_neden, 'Neden', 'Şikayet') ?>
        <?php endif; ?>
    </section>

    <section class="panel analiz-kart">
        <h3 class="panel-baslik">En çok ilan verenler</h3>
        <?php if (!$saticilar): ?>
            <p class="soluk">Henüz ilan yok.</p>
        <?php else: ?>
            <table class="tablo analiz-satici">
                <thead><tr><th>Satıcı</th><th class="sag">İlan</th><th class="sag">Toplam değer</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($saticilar, 0, 6, true) as $sid => $s): ?>
                    <tr><td><a href="satici.php?id=<?= e($sid) ?>"><?= e($s['ad']) ?></a></td><td class="sag kalin"><?= $s['ilan'] ?></td><td class="sag kalin"><?= e(fiyat_bicim($s['deger'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="panel analiz-kart">
        <h3 class="panel-baslik">En çok favorilenenler <span class="soluk">· toplam <?= array_sum($favori_say) ?> favori</span></h3>
        <?php if (!$favori_say): ?>
            <p class="soluk">Henüz favorilenen ilan yok.</p>
        <?php else: ?>
            <table class="tablo analiz-satici">
                <thead><tr><th>İlan</th><th>Durum</th><th class="sag">Favori</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($favori_say, 0, 6, true) as $fid => $n): $fi = $ilan_haritasi[$fid]; $fd = $fi['durum'] ?? 'aktif'; ?>
                    <tr><td><a href="ilan.php?id=<?= e($fid) ?>"><?= e($fi['baslik']) ?></a></td><td><span class="durum-rozet durum-<?= e($fd) ?>"><?= e(ILAN_DURUMLARI[$fd] ?? $fd) ?></span></td><td class="sag kalin"><?= $n ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
<script type="application/json" id="analiz-veri"><?= json_encode($GRAFIKLER, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<?php $ek_scriptler[] = 'assets/js/analiz.js'; ?>
