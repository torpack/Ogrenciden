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
            <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
