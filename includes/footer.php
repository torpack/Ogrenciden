</main>

<footer class="alt">
    <div class="kap alt-izgara">
        <div class="alt-marka">
            <a href="index.php" class="logo logo-acik">
                <span class="logo-isaret">Ö</span>
                <span class="logo-yazi"><?= e(SITE_ADI) ?></span>
            </a>
            <p>Kampüsteki ikinci el pazarı. Kitabını, eşyanı, elektroniğini bir sonraki öğrenciye devret.</p>
        </div>
        <div>
            <h4>Kategoriler</h4>
            <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                <a href="index.php?kategori=<?= e($anahtar) ?>"><?= e($isim) ?></a>
            <?php endforeach; ?>
        </div>
        <div>
            <h4>Hesap</h4>
            <a href="ilan-olustur.php">İlan Ver</a>
            <a href="hesabim.php">İlanlarım</a>
            <a href="giris.php">Giriş Yap</a>
            <a href="kayit.php">Hesap Aç</a>
        </div>
        <div>
            <h4>Güvenli Alışveriş</h4>
            <p class="alt-not">Alışverişi kampüste, herkese açık bir yerde yapın. Ürünü görmeden ödeme yapmayın.</p>
        </div>
    </div>
    <div class="alt-cizgi">
        <div class="kap">© <?= date('Y') ?> <?= e(SITE_ADI) ?> · İzmir Ekonomi Üniversitesi · İnternet Programcılığı II dönem projesi</div>
    </div>
</footer>
<script src="assets/js/app.js?v=<?= filemtime(ROOT_DIR . '/assets/js/app.js') ?>"></script>
</body>
</html>
