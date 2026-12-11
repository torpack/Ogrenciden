<?php
/** Listede tek bir ilan kartı. Kullanım: $ilan tanımlıyken include edilir. */
/** @var array $ilan */
$kapak = $ilan['gorseller'][0] ?? null;
?>
<a class="kart ilan-kart" href="ilan.php?id=<?= e($ilan['id']) ?>" data-kategori="<?= e($ilan['kategori']) ?>">
    <div class="ilan-kapak">
        <?php if ($kapak): ?>
            <img src="<?= e(gorsel_url($ilan['id'], $kapak)) ?>" alt="<?= e($ilan['baslik']) ?>" loading="lazy">
        <?php else: ?>
            <span class="gorsel-yok">Görsel yok</span>
        <?php endif; ?>
    </div>
    <div class="ilan-kart-govde">
        <span class="etiket"><?= e(KATEGORILER[$ilan['kategori']] ?? $ilan['kategori']) ?></span>
        <h2><?= e($ilan['baslik']) ?></h2>
        <p class="fiyat"><?= $ilan['fiyat'] > 0 ? e(fiyat_bicim($ilan['fiyat'])) : 'Ücretsiz' ?></p>
    </div>
</a>
