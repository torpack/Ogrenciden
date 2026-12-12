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
<script src="assets/js/app.js?v=<?= filemtime(ROOT_DIR . '/assets/js/app.js') ?>"></script>
<?php foreach ($ek_scriptler ?? [] as $js): ?>
<script src="<?= e($js) ?>?v=<?= filemtime(ROOT_DIR . '/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
