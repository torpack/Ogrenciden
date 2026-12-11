<?php
require __DIR__ . '/includes/init.php';

$kullanici = giris_gerekli();
$ilanlarim = ilanlar_sahibe_gore($kullanici['id']);

$sayfa_basligi = 'Hesabım';
require __DIR__ . '/includes/header.php';
?>
<section class="kart">
    <h1>Hesabım</h1>
    <p><strong><?= e($kullanici['ad']) ?></strong> · <?= e($kullanici['email']) ?></p>
</section>

<section class="baslik-satiri">
    <h2>İlanlarım (<?= count($ilanlarim) ?>)</h2>
    <a href="ilan-olustur.php" class="btn btn-kucuk">+ Yeni İlan</a>
</section>

<?php if (!$ilanlarim): ?>
    <p class="soluk">Henüz ilan vermediniz.</p>
<?php else: ?>
    <div class="ilan-izgara">
        <?php foreach ($ilanlarim as $ilan): ?>
            <a class="kart ilan-kart" href="ilan.php?id=<?= e($ilan['id']) ?>">
                <span class="etiket"><?= e(KATEGORILER[$ilan['kategori']] ?? $ilan['kategori']) ?></span>
                <h2><?= e($ilan['baslik']) ?></h2>
                <p class="fiyat"><?= $ilan['fiyat'] > 0 ? e(fiyat_bicim($ilan['fiyat'])) : 'Ücretsiz' ?></p>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
