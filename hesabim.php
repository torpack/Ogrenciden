<?php
require __DIR__ . '/includes/init.php';

$kullanici = giris_gerekli();
$ilanlarim = ilanlar_sahibe_gore($kullanici['id']);
$gorselli  = count(array_filter($ilanlarim, fn($i) => !empty($i['gorseller'])));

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
        </section>
        <section class="panel">
            <h3 class="panel-baslik">Hesabım</h3>
            <ul class="kategori-listesi">
                <li><a href="hesabim.php" class="aktif"><span>İlanlarım</span><span class="sayi"><?= count($ilanlarim) ?></span></a></li>
                <li><a href="ilan-olustur.php"><span>Yeni İlan Ver</span></a></li>
                <li><a href="cikis.php"><span>Çıkış Yap</span></a></li>
            </ul>
        </section>
    </aside>

    <section class="sonuclar">
        <div class="istatistikler">
            <div class="istatistik"><span>Aktif İlan</span><strong><?= count($ilanlarim) ?></strong></div>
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
            <div class="liste-baslik" aria-hidden="true">
                <span></span><span>İlan Başlığı</span><span>Fiyat</span><span>İlan Tarihi</span>
            </div>
            <div class="ilan-listesi gorunum-liste">
                <?php foreach ($ilanlarim as $ilan): ?>
                    <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
