<?php
require __DIR__ . '/includes/init.php';

$kullanici = giris_gerekli();
$ilanlarim = ilanlar_sahibe_gore($kullanici['id']);
$gorselli  = count(array_filter($ilanlarim, fn($i) => !empty($i['gorseller'])));
$yayinda   = count(array_filter($ilanlarim, fn($i) => ($i['durum'] ?? 'aktif') === 'aktif'));
$satilan   = count(array_filter($ilanlarim, fn($i) => ($i['durum'] ?? 'aktif') === 'satildi'));
$favori_n  = count(favoriler($kullanici));
$puanim    = satici_puani($kullanici['id']);
$onay      = onay_durumu($kullanici);

$sayfa_basligi = 'Hesabım';
require __DIR__ . '/includes/header.php';
?>
<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span><span>Hesabım</span>
</nav>

<div class="duzen">
    <aside class="kenar">
        <section class="panel profil-kart">
            <span class="avatar avatar-buyuk"><?= e(bas_harfler($kullanici['ad'])) ?></span>
            <h2><?= e($kullanici['ad']) ?></h2>
            <p class="soluk"><?= e($kullanici['email']) ?></p>
            <p class="soluk kucuk">Üyelik: <?= e(tarih_bicim($kullanici['olusturma'])) ?></p>
            <div class="profil-puan">
                <?php if ($puanim['sayi']): ?>
                    <?= yildiz_html($puanim['ortalama']) ?>
                    <span><strong><?= e(number_format($puanim['ortalama'], 1, ',', '')) ?></strong> · <?= $puanim['sayi'] ?> değerlendirme</span>
                <?php else: ?>
                    <span class="soluk kucuk">Henüz değerlendirme yok</span>
                <?php endif; ?>
            </div>
            <a href="satici.php?id=<?= e($kullanici['id']) ?>" class="kucuk">Herkese açık profilimi gör →</a>
        </section>
        <section class="panel">
            <h3 class="panel-baslik">Hesabım</h3>
            <ul class="kategori-listesi">
                <li><a href="hesabim.php" class="aktif"><span>İlanlarım</span><span class="sayi"><?= count($ilanlarim) ?></span></a></li>
                <li><a href="favoriler.php"><span>Favorilerim</span><span class="sayi"><?= $favori_n ?></span></a></li>
                <li><a href="ilan-olustur.php"><span>Yeni İlan Ver</span></a></li>
                <li><a href="cikis.php"><span>Çıkış Yap</span></a></li>
            </ul>
        </section>
    </aside>

    <section class="sonuclar">
        <?php if ($onay['gerekli']): ?>
            <div class="bildirim bildirim-uyari">
                <strong>Yeni ilanlarınız yönetici onayından geçiyor.</strong>
                Nedeni: <?= e(implode('; ', $onay['nedenler'])) ?>.
            </div>
        <?php endif; ?>
        <div class="istatistikler istatistikler-4">
            <div class="istatistik"><span>Yayındaki İlan</span><strong><?= $yayinda ?></strong></div>
            <div class="istatistik"><span>Satılan</span><strong><?= $satilan ?></strong></div>
            <div class="istatistik"><span>Fotoğraflı İlan</span><strong><?= $gorselli ?></strong></div>
            <div class="istatistik"><span>Son İlan</span><strong class="kucuk-deger"><?= $ilanlarim ? e(tarih_bicim($ilanlarim[0]['olusturma'])) : '—' ?></strong></div>
        </div>

        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik">İlanlarım</h1>
                <p class="sonuc-ozet"><strong><?= count($ilanlarim) ?></strong> ilan</p>
            </div>
            <a href="ilan-olustur.php" class="btn btn-altin">+ Yeni İlan</a>
        </div>

        <?php if (!$ilanlarim): ?>
            <div class="bos-durum">
                <div class="bos-ikon">◇</div>
                <h2>Henüz ilan vermediniz</h2>
                <p>İlk ilanınızı vermek bir dakikanızı alır.</p>
                <a href="ilan-olustur.php" class="btn btn-altin">İlan Ver</a>
            </div>
        <?php else: ?>
            <div class="liste-baslik sahip-baslik" aria-hidden="true">
                <span></span><span>İlan Başlığı</span><span>Fiyat</span><span>İlan Tarihi</span>
            </div>
            <div class="ilan-listesi gorunum-liste">
                <?php foreach ($ilanlarim as $ilan): ?>
                    <div class="sahip-satir">
                        <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
                        <?php $d = $ilan['durum'] ?? 'aktif'; ?>
                        <?php if ($d !== 'kaldirildi'): ?>
                            <div class="sahip-islem">
                                <?php if ($d === 'aktif' || $d === 'onay_bekliyor'): ?>
                                    <a href="ilan-duzenle.php?id=<?= e($ilan['id']) ?>" class="btn-mini btn-ikonlu" aria-label="“<?= e($ilan['baslik']) ?>” ilanını düzenle"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i><span>Düzenle</span></a>
                                <?php endif; ?>
                                <?php if ($d === 'aktif' || $d === 'satildi'): ?>
                                    <form method="post" action="ilan-satis.php"<?= $d === 'aktif' ? ' data-onay="“' . e($ilan['baslik']) . '” satıldı olarak işaretlenecek ve listelerden kalkacak. Emin misiniz?"' : '' ?>>
                                        <?= csrf_alan() ?>
                                        <input type="hidden" name="id" value="<?= e($ilan['id']) ?>">
                                        <input type="hidden" name="islem" value="<?= $d === 'aktif' ? 'satildi' : 'yayina_al' ?>">
                                        <button type="submit" class="btn-mini btn-ikonlu" aria-label="“<?= e($ilan['baslik']) ?>”: <?= $d === 'aktif' ? 'satıldı olarak işaretle' : 'tekrar yayına al' ?>">
                                            <i class="ph-light <?= $d === 'aktif' ? 'ph-seal-check' : 'ph-arrow-counter-clockwise' ?>" aria-hidden="true"></i><span><?= $d === 'aktif' ? 'Satıldı' : 'Yayına al' ?></span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
