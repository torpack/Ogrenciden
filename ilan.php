<?php
require __DIR__ . '/includes/init.php';

$ilan = ilan_getir((string)($_GET['id'] ?? ''));
if (!$ilan) {
    http_response_code(404);
    $sayfa_basligi = 'İlan bulunamadı';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="bos-durum">
        <div class="bos-ikon">◇</div>
        <h2>İlan bulunamadı</h2>
        <p>Bu ilan kaldırılmış ya da hiç var olmamış olabilir.</p>
        <a href="index.php" class="btn btn-altin">İlanlara Dön</a>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$sahip       = kullanici_bul_id($ilan['sahip_id']);
$benim       = ($k = mevcut_kullanici()) && $k['id'] === $ilan['sahip_id'];
$gorseller   = $ilan['gorseller'] ?? [];
$sahip_ilan  = count(ilanlar_sahibe_gore($ilan['sahip_id']));

$sayfa_basligi = $ilan['baslik'];
require __DIR__ . '/includes/header.php';
?>

<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span>
    <a href="index.php?kategori=<?= e($ilan['kategori']) ?>"><?= e(kategori_adi($ilan['kategori'])) ?></a><span>›</span>
    <span><?= e($ilan['baslik']) ?></span>
</nav>

<!-- data-* alanları "son gezilenler" için localStorage'a yazılır -->
<article class="detay"
         id="ilan-detay"
         data-id="<?= e($ilan['id']) ?>"
         data-baslik="<?= e($ilan['baslik']) ?>"
         data-fiyat="<?= e(fiyat_goster($ilan)) ?>"
         data-kapak="<?= $gorseller ? e(gorsel_url($ilan['id'], $gorseller[0])) : '' ?>">

    <header class="detay-ust">
        <h1><?= e($ilan['baslik']) ?></h1>
        <?php if ($benim): ?><span class="rozet rozet-altin">Sizin ilanınız</span><?php endif; ?>
    </header>

    <div class="detay-izgara">
        <!-- Galeri -->
        <div class="galeri">
            <div class="galeri-ana">
                <?php if ($gorseller): ?>
                    <img id="galeri-ana" src="<?= e(gorsel_url($ilan['id'], $gorseller[0])) ?>" alt="<?= e($ilan['baslik']) ?>">
                    <?php if (count($gorseller) > 1): ?>
                        <span class="galeri-sayac"><span id="galeri-no">1</span> / <?= count($gorseller) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="gorsel-yok gorsel-yok-buyuk">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>
                        Bu ilana görsel eklenmemiş
                    </span>
                <?php endif; ?>
            </div>
            <?php if (count($gorseller) > 1): ?>
                <div class="galeri-kucukler">
                    <?php foreach ($gorseller as $i => $g): ?>
                        <button type="button" class="galeri-kucuk<?= $i === 0 ? ' secili' : '' ?>"
                                data-src="<?= e(gorsel_url($ilan['id'], $g)) ?>" data-no="<?= $i + 1 ?>"
                                aria-label="Görsel <?= $i + 1 ?>">
                            <img src="<?= e(gorsel_url($ilan['id'], $g)) ?>" alt="" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- İlan bilgileri -->
        <div class="detay-bilgi">
            <div class="detay-fiyat"><?= e(fiyat_goster($ilan)) ?></div>
            <dl class="bilgi-tablo">
                <div><dt>İlan No</dt><dd class="ilan-no"><?= e($ilan['id']) ?></dd></div>
                <div><dt>İlan Tarihi</dt><dd><?= e(tarih_bicim($ilan['olusturma'])) ?></dd></div>
                <div><dt>Kategori</dt><dd><?= e(kategori_adi($ilan['kategori'])) ?></dd></div>
                <div><dt>Görsel</dt><dd><?= count($gorseller) ?: 'Yok' ?></dd></div>
                <div><dt>Durum</dt><dd><span class="durum-nokta"></span>Yayında</dd></div>
            </dl>
        </div>

        <!-- Satıcı -->
        <aside class="satici-kart">
            <div class="satici-ust">
                <span class="avatar"><?= e(bas_harfler($sahip['ad'] ?? '?')) ?></span>
                <div>
                    <div class="satici-ad"><?= e($sahip['ad'] ?? 'Bilinmeyen kullanıcı') ?></div>
                    <?php if ($sahip): ?>
                        <div class="satici-alt">Üyelik: <?= e(tarih_bicim($sahip['olusturma'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="satici-istatistik">
                <span><strong><?= $sahip_ilan ?></strong> aktif ilan</span>
            </div>
            <?php if ($benim): ?>
                <a href="hesabim.php" class="btn btn-koyu btn-tam">İlanlarımı Yönet</a>
            <?php endif; ?>
            <div class="guvenlik-notu">
                <strong>Güvenli alışveriş</strong>
                Ürünü görmeden ödeme yapmayın; buluşmayı kampüste, kalabalık bir yerde ayarlayın.
            </div>
        </aside>
    </div>

    <section class="aciklama-bolum">
        <div class="sekme-baslik"><span class="aktif">İlan Açıklaması</span></div>
        <div class="aciklama-metin"><?= nl2br(e($ilan['aciklama'])) ?></div>
    </section>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
