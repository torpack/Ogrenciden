<?php
require __DIR__ . '/includes/init.php';

$ilanlar = array_filter(ilanlar_tumu(), fn($i) => ($i['durum'] ?? 'aktif') === 'aktif');

$sayfa_basligi = 'İlanlar';
require __DIR__ . '/includes/header.php';
?>
<section class="baslik-satiri">
    <h1>Son İlanlar</h1>
    <!-- Seçilen kategori localStorage'da saklanır (assets/js/app.js) -->
    <select id="kategori-filtre" aria-label="Kategoriye göre filtrele">
        <option value="">Tüm kategoriler</option>
        <?php foreach (KATEGORILER as $anahtar => $isim): ?>
            <option value="<?= e($anahtar) ?>"><?= e($isim) ?></option>
        <?php endforeach; ?>
    </select>
</section>

<?php if (!$ilanlar): ?>
    <div class="kart bos">
        <p>Henüz ilan yok.</p>
        <a href="ilan-olustur.php" class="btn">İlk ilanı sen ver</a>
    </div>
<?php else: ?>
    <div class="ilan-izgara">
        <?php foreach ($ilanlar as $ilan): ?>
            <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
        <?php endforeach; ?>
    </div>
    <p id="filtre-bos" class="soluk" hidden>Bu kategoride ilan yok.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
