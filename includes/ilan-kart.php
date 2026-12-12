<?php
/**
 * Tek bir ilan satırı/kartı. $ilan tanımlıyken include edilir.
 * Aynı HTML, kapsayıcının sınıfına göre liste (.gorunum-liste) ya da galeri (.gorunum-galeri) olarak görünür.
 * @var array $ilan
 */
$kapak = $ilan['gorseller'][0] ?? null;
?>
<a class="ilan" href="ilan.php?id=<?= e($ilan['id']) ?>">
    <div class="ilan-gorsel">
        <?php if ($kapak): ?>
            <img src="<?= e(gorsel_url($ilan['id'], $kapak)) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="gorsel-yok">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>
            </span>
        <?php endif; ?>
        <?php if (count($ilan['gorseller'] ?? []) > 1): ?>
            <span class="gorsel-sayi"><?= count($ilan['gorseller']) ?> foto</span>
        <?php endif; ?>
    </div>
    <div class="ilan-bilgi">
        <h2 class="ilan-baslik"><?= e($ilan['baslik']) ?></h2>
        <span class="ilan-kategori"><?= e(kategori_adi($ilan['kategori'])) ?></span>
        <?php $kd = $ilan['durum'] ?? 'aktif'; if ($kd !== 'aktif'): ?>
            <span class="durum-rozet durum-<?= e($kd) ?>"><?= e(ILAN_DURUMLARI[$kd] ?? $kd) ?></span>
        <?php endif; ?>
    </div>
    <div class="ilan-fiyat"><?= e(fiyat_goster($ilan)) ?></div>
    <div class="ilan-tarih"><?= e(tarih_bicim($ilan['olusturma'])) ?></div>
</a>
