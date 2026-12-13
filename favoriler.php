<?php
require __DIR__ . '/includes/init.php';

$kullanici = giris_gerekli();

// Silinmiş ilanları listeden düşür; satılan ya da kaldırılan ilan "artık yayında değil" olarak kalır ki kullanıcı ne olduğunu görsün
$idler    = favoriler($kullanici);
$ilanlar  = array_values(array_filter(array_map('ilan_getir', $idler)));
if (count($ilanlar) !== count($idler)) {
    kullanici_guncelle($kullanici['id'], ['favoriler' => array_column($ilanlar, 'id')]);
}
$yayinda = count(array_filter($ilanlar, fn($i) => ($i['durum'] ?? 'aktif') === 'aktif'));

$sayfa_basligi = 'Favorilerim';
require __DIR__ . '/includes/header.php';
?>
<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span><a href="hesabim.php">Hesabım</a><span>›</span><span>Favorilerim</span>
</nav>

<div class="duzen">
    <aside class="kenar">
        <section class="panel">
            <h3 class="panel-baslik">Hesabım</h3>
            <ul class="kategori-listesi">
                <li><a href="hesabim.php"><span>İlanlarım</span><span class="sayi"><?= count(ilanlar_sahibe_gore($kullanici['id'])) ?></span></a></li>
                <li><a href="favoriler.php" class="aktif"><span>Favorilerim</span><span class="sayi"><?= count($ilanlar) ?></span></a></li>
                <li><a href="ilan-olustur.php"><span>Yeni İlan Ver</span></a></li>
                <li><a href="cikis.php"><span>Çıkış Yap</span></a></li>
            </ul>
        </section>
    </aside>

    <section class="sonuclar">
        <div class="sonuc-ust">
            <div>
                <h1 class="sonuc-baslik">Favorilerim</h1>
                <p class="sonuc-ozet"><strong><?= count($ilanlar) ?></strong> ilan<?php if (count($ilanlar) !== $yayinda): ?> · <?= $yayinda ?> tanesi hâlâ yayında<?php endif; ?></p>
            </div>
        </div>

        <?php if (!$ilanlar): ?>
            <div class="bos-durum">
                <div class="bos-ikon"><i class="ph-light ph-heart" aria-hidden="true"></i></div>
                <h2>Henüz favoriniz yok</h2>
                <p>Beğendiğiniz ilanın sayfasındaki kalbe dokunun; burada toplanır, sonra kolayca dönersiniz.</p>
                <a href="index.php?tum=1" class="btn btn-altin">İlanlara Göz At</a>
            </div>
        <?php else: ?>
            <div class="liste-baslik sahip-baslik" aria-hidden="true">
                <span></span><span>İlan Başlığı</span><span>Fiyat</span><span>İlan Tarihi</span>
            </div>
            <div class="ilan-listesi gorunum-liste">
                <?php foreach ($ilanlar as $ilan): ?>
                    <div class="sahip-satir">
                        <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
                        <div class="sahip-islem">
                            <form method="post" action="favori.php">
                                <?= csrf_alan() ?>
                                <input type="hidden" name="id" value="<?= e($ilan['id']) ?>">
                                <input type="hidden" name="donus" value="favoriler">
                                <button type="submit" class="btn-mini btn-ikonlu" aria-label="“<?= e($ilan['baslik']) ?>” ilanını favorilerden çıkar"><i class="ph-fill ph-heart-break" aria-hidden="true"></i><span>Çıkar</span></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
