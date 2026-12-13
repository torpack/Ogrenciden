</main>

<footer class="alt">
    <div class="kap">
        <div class="alt-izgara">
            <div class="alt-marka">
                <a href="index.php" class="logo">
                    <span class="logo-isaret"><?= logo_glif() ?></span>
                    <span class="logo-yazi"><?= e(SITE_ADI) ?></span>
                </a>
                <p>Kampüsün ikinci el pazarı. Kitabını, eşyanı, elektroniğini bir sonraki öğrenciye devret.</p>
            </div>
            <div>
                <h4>Kategoriler</h4>
                <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                    <a href="index.php?kategori=<?= e($anahtar) ?>"><?= e($isim) ?></a>
                <?php endforeach; ?>
            </div>
            <div>
                <h4>Hesap</h4>
                <a href="ilan-olustur.php">İlan ver</a>
                <a href="hesabim.php">İlanlarım</a>
                <a href="giris.php">Giriş yap</a>
                <a href="kayit.php">Hesap aç</a>
            </div>
            <div>
                <h4>Güvenli alışveriş</h4>
                <p class="alt-not">Alışverişi kampüste, herkese açık bir yerde yapın. Ürünü görmeden ödeme yapmayın.</p>
            </div>
        </div>
        <div class="alt-cizgi">
            © <?= date('Y') ?> <?= e(SITE_ADI) ?> · İzmir Ekonomi Üniversitesi · İnternet Programcılığı II dönem projesi
        </div>
    </div>
</footer>
<?php
// Mobil alt sekme çubuğu (sadece dar ekranda görünür). İç sayfalar ($sekmeleri_gizle) kendi alt çubuğunu kullanır.
if (empty($sekmeleri_gizle)):
    $sayfa = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $k_alt = mevcut_kullanici();
    $aktif_sekme = match (true) {
        $sayfa === 'index.php' && !empty($acilis)             => 'kesfet',
        $sayfa === 'index.php'                                 => 'ilanlar',
        $sayfa === 'ilan-olustur.php'                          => 'ver',
        $sayfa === 'mesajlar.php'                              => 'mesaj',
        in_array($sayfa, ['hesabim.php', 'giris.php', 'kayit.php', 'satici.php', 'admin.php'], true) => 'hesap',
        default                                                => '',
    };
    $sekme_okunmamis = $k_alt ? okunmamis_mesaj_sayisi($k_alt['id']) : 0;
    $sekmeler = [
        'kesfet'  => ['index.php', 'house', 'Keşfet'],
        'ilanlar' => ['index.php?tum=1', 'squares-four', 'İlanlar'],
        'mesaj'   => ['mesajlar.php', 'chat-circle-text', 'Mesajlar'],
        'hesap'   => [$k_alt ? 'hesabim.php' : 'giris.php', 'user-circle', $k_alt ? 'Hesabım' : 'Giriş'],
    ];
    $aktif_no = array_search($aktif_sekme, array_keys($sekmeler), true);
?>
<!-- Mobil alt menü: yüzen cam hap + ayrı "İlan ver" dairesi. Hareketler assets/js/sekme.js'de -->
<nav class="alt-sekmeler" aria-label="Uygulama menüsü">
    <div class="sekme-hap" id="sekme-hap" data-aktif="<?= $aktif_no === false ? -1 : $aktif_no ?>">
        <span class="sekme-gosterge" aria-hidden="true"></span>
        <?php foreach ($sekmeler as $ad => [$url, $ikon, $etiket]): $secili = $aktif_sekme === $ad; ?>
            <a href="<?= e($url) ?>" class="alt-sekme<?= $secili ? ' aktif' : '' ?>"<?= $secili ? ' aria-current="page"' : '' ?>>
                <span class="alt-sekme-ikon">
                    <i class="<?= $secili ? 'ph-fill' : 'ph-light' ?> ph-<?= $ikon ?>" aria-hidden="true"></i>
                    <?php if ($ad === 'mesaj' && $sekme_okunmamis): ?><span class="alt-sekme-rozet"><?= $sekme_okunmamis ?></span><?php endif; ?>
                </span>
                <span class="alt-sekme-etiket"><?= e($etiket) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <a href="ilan-olustur.php" class="sekme-arti<?= $aktif_sekme === 'ver' ? ' aktif' : '' ?>" aria-label="İlan ver"<?= $aktif_sekme === 'ver' ? ' aria-current="page"' : '' ?>>
        <i class="ph-light ph-plus" aria-hidden="true"></i>
    </a>
</nav>
<script src="assets/js/sekme.js?v=<?= filemtime(ROOT_DIR . '/assets/js/sekme.js') ?>" defer></script>
<?php endif; ?>
<script src="assets/js/app.js?v=<?= filemtime(ROOT_DIR . '/assets/js/app.js') ?>"></script>
<?php foreach ($ek_scriptler ?? [] as $js): ?>
<script src="<?= e($js) ?>?v=<?= filemtime(ROOT_DIR . '/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
