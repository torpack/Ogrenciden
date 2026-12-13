<?php
/** Satıcı profili: puan, değerlendirmeler, aktif ilanlar ve değerlendirme formu. satici.php?id=<kullanici_id> */
require __DIR__ . '/includes/init.php';

$satici = gecerli_id((string)($_GET['id'] ?? '')) ? kullanici_bul_id($_GET['id']) : null;
if (!$satici) {
    http_response_code(404);
    $sayfa_basligi = 'Kullanıcı bulunamadı';
    require __DIR__ . '/includes/header.php';
    echo '<div class="bos-durum"><div class="bos-ikon">◇</div><h2>Kullanıcı bulunamadı</h2><a href="index.php" class="btn btn-altin">Ana Sayfa</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$ben     = mevcut_kullanici();
$kendisi = $ben && $ben['id'] === $satici['id'];
$hata    = '';

/* ---------- İşlemler ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = (string)($_POST['islem'] ?? '');
    if (!$ben) {
        yonlendir('giris.php?donus=' . urlencode('/satici.php?id=' . $satici['id']));
    }
    if ($islem === 'degerlendir') {
        $puan  = (int)($_POST['puan'] ?? 0);
        $yorum = trim((string)($_POST['yorum'] ?? ''));
        if ($kendisi) {
            $hata = 'Kendinizi değerlendiremezsiniz.';
        } elseif ($puan < 1 || $puan > 5) {
            $hata = 'Lütfen 1 ile 5 arasında bir puan seçin.';
        } else {
            degerlendirme_kaydet($satici['id'], $ben['id'], $puan, $yorum);
            flash('basari', 'Değerlendirmeniz kaydedildi. Teşekkürler!');
            yonlendir('satici.php?id=' . $satici['id'] . '#degerlendirmeler');
        }
    } elseif ($islem === 'degerlendirme_sil' && admin_mi($ben)) {
        degerlendirme_sil((string)($_POST['id'] ?? ''));
        flash('basari', 'Değerlendirme silindi.');
        yonlendir('satici.php?id=' . $satici['id'] . '#degerlendirmeler');
    }
}

$puan     = satici_puani($satici['id']);
$yorumlar = satici_degerlendirmeleri($satici['id']);
$ilanlar  = array_values(array_filter(ilanlar_sahibe_gore($satici['id']), fn($i) => ($i['durum'] ?? 'aktif') === 'aktif'));
$satilan  = array_values(array_filter(ilanlar_sahibe_gore($satici['id']), fn($i) => ($i['durum'] ?? 'aktif') === 'satildi'));
$benimki  = null;
foreach ($yorumlar as $y) {
    if ($ben && $y['degerlendiren_id'] === $ben['id']) $benimki = $y;
}
$ad_haritasi = array_column(kullanicilar(), 'ad', 'id');

// Puan dağılımı (5'ten 1'e)
$dagilim = array_fill(1, 5, 0);
foreach ($yorumlar as $y) $dagilim[$y['puan']]++;

$sayfa_basligi = $satici['ad'];
require __DIR__ . '/includes/header.php';
?>
<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span><span>Satıcı: <?= e($satici['ad']) ?></span>
</nav>

<div class="duzen">
    <aside class="kenar">
        <section class="panel profil-kart">
            <span class="avatar avatar-buyuk"><?= e(bas_harfler($satici['ad'])) ?></span>
            <h2><?= e($satici['ad']) ?></h2>
            <p class="soluk kucuk">Üyelik: <?= e(tarih_bicim($satici['olusturma'])) ?></p>
            <?php if ($satilan): ?><p class="satis-sayi"><i class="ph-light ph-seal-check" aria-hidden="true"></i><strong><?= count($satilan) ?></strong> başarılı satış</p><?php endif; ?>
            <?php if (admin_mi($satici)): ?><span class="rozet rozet-koyu profil-rozet">Yönetici</span><?php endif; ?>
        </section>

        <section class="panel puan-ozet">
            <h3 class="panel-baslik">Satıcı Puanı</h3>
            <?php if ($puan['sayi']): ?>
                <div class="puan-buyuk">
                    <strong><?= e(number_format($puan['ortalama'], 1, ',', '')) ?></strong>
                    <div><?= yildiz_html($puan['ortalama']) ?><span class="soluk kucuk"><?= $puan['sayi'] ?> değerlendirme</span></div>
                </div>
                <ul class="puan-dagilim">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <li>
                            <span><?= $i ?> ★</span>
                            <span class="cubuk"><span style="width: <?= round($dagilim[$i] / $puan['sayi'] * 100) ?>%"></span></span>
                            <span class="soluk"><?= $dagilim[$i] ?></span>
                        </li>
                    <?php endfor; ?>
                </ul>
            <?php else: ?>
                <p class="soluk">Henüz değerlendirme yok.</p>
            <?php endif; ?>
        </section>
    </aside>

    <section class="sonuclar">
        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik"><?= e($satici['ad']) ?> · İlanlar</h1>
                <p class="sonuc-ozet"><strong><?= count($ilanlar) ?></strong> aktif ilan</p>
            </div>
        </div>
        <?php if ($ilanlar): ?>
            <div class="liste-baslik" aria-hidden="true"><span></span><span>İlan Başlığı</span><span>Fiyat</span><span>İlan Tarihi</span></div>
            <div class="ilan-listesi gorunum-liste">
                <?php foreach ($ilanlar as $ilan): ?>
                    <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="soluk">Bu satıcının yayında ilanı yok.</p>
        <?php endif; ?>

        <?php if ($satilan): ?>
            <h2 class="bolum-baslik satilan-baslik">Satılanlar <span class="soluk"><?= count($satilan) ?></span></h2>
            <div class="ilan-listesi gorunum-liste satilan-liste">
                <?php foreach ($satilan as $ilan): ?>
                    <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="degerlendirmeler" id="degerlendirmeler">
            <h2 class="bolum-baslik">Değerlendirmeler</h2>

            <?php if (!$kendisi): ?>
                <div class="panel degerlendir-kart">
                    <?php if (!$ben): ?>
                        <p>Bu satıcıyı değerlendirmek için <a href="giris.php?donus=<?= e(urlencode('/satici.php?id=' . $satici['id'])) ?>">giriş yapın</a>.</p>
                    <?php else: ?>
                        <h3><?= $benimki ? 'Değerlendirmenizi güncelleyin' : 'Bu satıcıyı değerlendirin' ?></h3>
                        <?php if ($hata): ?><div class="bildirim bildirim-hata"><?= e($hata) ?></div><?php endif; ?>
                        <form method="post" class="form">
                            <?= csrf_alan() ?>
                            <input type="hidden" name="islem" value="degerlendir">
                            <?php $secili = (int)($_POST['puan'] ?? ($benimki['puan'] ?? 0)); ?>
                            <fieldset class="yildiz-sec" aria-label="Puan">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="puan" id="puan-<?= $i ?>" value="<?= $i ?>" <?= $secili === $i ? 'checked' : '' ?>>
                                    <label for="puan-<?= $i ?>" title="<?= $i ?> yıldız">★</label>
                                <?php endfor; ?>
                            </fieldset>
                            <label class="alan">Yorumunuz <small>(isteğe bağlı)</small>
                                <textarea name="yorum" rows="3" maxlength="600" placeholder="Alışveriş deneyiminiz nasıldı?"><?= e((string)($_POST['yorum'] ?? ($benimki['yorum'] ?? ''))) ?></textarea>
                            </label>
                            <button type="submit" class="btn btn-altin"><?= $benimki ? 'Güncelle' : 'Değerlendirmeyi Gönder' ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!$yorumlar): ?>
                <p class="soluk">Henüz değerlendirme yapılmamış.</p>
            <?php endif; ?>
            <?php foreach ($yorumlar as $y): ?>
                <article class="yorum">
                    <span class="avatar avatar-kucuk"><?= e(bas_harfler($ad_haritasi[$y['degerlendiren_id']] ?? '?')) ?></span>
                    <div class="yorum-govde">
                        <div class="yorum-ust">
                            <strong><?= e($ad_haritasi[$y['degerlendiren_id']] ?? 'Silinmiş kullanıcı') ?></strong>
                            <?= yildiz_html((float)$y['puan']) ?>
                            <span class="soluk kucuk"><?= e(tarih_bicim($y['tarih'])) ?></span>
                        </div>
                        <?php if ($y['yorum'] !== ''): ?><p><?= nl2br(e($y['yorum'])) ?></p><?php endif; ?>
                    </div>
                    <?php if (admin_mi($ben)): ?>
                        <form method="post" data-onay="Bu değerlendirme silinecek. Emin misiniz?">
                            <?= csrf_alan() ?>
                            <input type="hidden" name="islem" value="degerlendirme_sil">
                            <input type="hidden" name="id" value="<?= e($y['id']) ?>">
                            <button class="btn-mini btn-mini-kirmizi">Sil</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
