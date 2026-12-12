<?php
require __DIR__ . '/includes/init.php';

$tum_ilanlar = array_values(array_filter(ilanlar_tumu(), fn($i) => ($i['durum'] ?? 'aktif') === 'aktif'));

/* ---------- Filtreler (GET) ---------- */
$q        = trim((string)($_GET['q'] ?? ''));
$kategori = (string)($_GET['kategori'] ?? '');
$min      = (string)($_GET['min'] ?? '');
$max      = (string)($_GET['max'] ?? '');
$sira     = (string)($_GET['sira'] ?? 'yeni');

if (!array_key_exists($kategori, KATEGORILER)) $kategori = '';

$SIRALAMALAR = [
    'yeni'         => 'En yeni ilanlar',
    'eski'         => 'En eski ilanlar',
    'fiyat_artan'  => 'Fiyat: düşükten yükseğe',
    'fiyat_azalan' => 'Fiyat: yüksekten düşüğe',
];
if (!isset($SIRALAMALAR[$sira])) $sira = 'yeni';

// Kategori sayıları arama/fiyat filtresinden bağımsız, tüm aktif ilanlardan
$sayilar = kategori_sayilari($tum_ilanlar);

$ilanlar = array_filter($tum_ilanlar, function ($i) use ($q, $kategori, $min, $max) {
    if ($kategori && $i['kategori'] !== $kategori) return false;
    if ($q !== '' && mb_stripos($i['baslik'] . ' ' . $i['aciklama'] . ' ' . $i['id'], $q) === false) return false;
    if (is_numeric($min) && $i['fiyat'] < (float)$min) return false;
    if (is_numeric($max) && $i['fiyat'] > (float)$max) return false;
    return true;
});

usort($ilanlar, match ($sira) {
    'eski'         => fn($a, $b) => strcmp($a['olusturma'], $b['olusturma']),
    'fiyat_artan'  => fn($a, $b) => $a['fiyat'] <=> $b['fiyat'],
    'fiyat_azalan' => fn($a, $b) => $b['fiyat'] <=> $a['fiyat'],
    default        => fn($a, $b) => strcmp($b['olusturma'], $a['olusturma']),
});

$filtre_var = $q !== '' || $kategori || $min !== '' || $max !== '';
$baslik = $kategori ? kategori_adi($kategori) : 'Tüm İlanlar';

$sayfa_basligi = $baslik;
require __DIR__ . '/includes/header.php';
?>

<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a>
    <?php if ($kategori): ?><span>›</span><span><?= e(kategori_adi($kategori)) ?></span><?php endif; ?>
</nav>

<div class="duzen">
    <!-- Kenar çubuğu -->
    <aside class="kenar">
        <section class="panel">
            <h3 class="panel-baslik">Kategoriler</h3>
            <ul class="kategori-listesi">
                <li>
                    <a href="<?= e(url_ile(['kategori' => null])) ?>" class="<?= !$kategori ? 'aktif' : '' ?>">
                        <span>Tüm İlanlar</span><span class="sayi"><?= count($tum_ilanlar) ?></span>
                    </a>
                </li>
                <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                    <li>
                        <a href="<?= e(url_ile(['kategori' => $anahtar])) ?>" class="<?= $kategori === $anahtar ? 'aktif' : '' ?>">
                            <span><?= e($isim) ?></span><span class="sayi"><?= $sayilar[$anahtar] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="panel">
            <h3 class="panel-baslik">Fiyat</h3>
            <form method="get" class="fiyat-filtre">
                <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                <?php if ($kategori): ?><input type="hidden" name="kategori" value="<?= e($kategori) ?>"><?php endif; ?>
                <input type="hidden" name="sira" value="<?= e($sira) ?>">
                <div class="fiyat-araligi">
                    <input type="number" name="min" min="0" placeholder="En az ₺" value="<?= e($min) ?>">
                    <span>–</span>
                    <input type="number" name="max" min="0" placeholder="En çok ₺" value="<?= e($max) ?>">
                </div>
                <button type="submit" class="btn btn-koyu btn-tam">Uygula</button>
            </form>
            <?php if ($filtre_var): ?>
                <a href="index.php" class="filtre-temizle">Tüm filtreleri temizle</a>
            <?php endif; ?>
        </section>

        <!-- localStorage'dan doldurulur (assets/js/app.js) -->
        <section class="panel" id="son-gezilenler" hidden>
            <h3 class="panel-baslik">Son Gezdiğiniz İlanlar</h3>
            <ul class="son-gezilen-listesi"></ul>
        </section>
    </aside>

    <!-- Sonuçlar -->
    <section class="sonuclar">
        <div class="sonuc-ust">
            <div>
                <span class="ust-etiket"><?= $kategori ? 'Kategori Seçkisi' : 'Kampüs Seçkisi' ?></span>
                <h1 class="sonuc-baslik"><?= e($baslik) ?></h1>
                <p class="sonuc-ozet">
                    <?php if ($q !== ''): ?>“<?= e($q) ?>” araması için <?php endif; ?>
                    <strong><?= count($ilanlar) ?></strong> ilan bulundu
                </p>
            </div>
            <div class="sonuc-araclar">
                <form method="get" class="sirala">
                    <?php foreach (['q' => $q, 'kategori' => $kategori, 'min' => $min, 'max' => $max] as $ad => $deger): ?>
                        <?php if ($deger !== ''): ?><input type="hidden" name="<?= $ad ?>" value="<?= e($deger) ?>"><?php endif; ?>
                    <?php endforeach; ?>
                    <label for="sira" class="gizli">Sıralama</label>
                    <select name="sira" id="sira" onchange="this.form.submit()">
                        <?php foreach ($SIRALAMALAR as $deger => $isim): ?>
                            <option value="<?= $deger ?>" <?= $sira === $deger ? 'selected' : '' ?>><?= e($isim) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn btn-koyu">Sırala</button></noscript>
                </form>
                <div class="gorunum-sec" role="group" aria-label="Görünüm">
                    <button type="button" data-gorunum="galeri" title="Galeri görünümü" aria-label="Galeri görünümü">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                    </button>
                    <button type="button" data-gorunum="liste" title="Liste görünümü" aria-label="Liste görünümü">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <?php if (!$ilanlar): ?>
            <div class="bos-durum">
                <div class="bos-ikon">◇</div>
                <h2><?= $filtre_var ? 'Aramanıza uygun ilan bulunamadı' : 'Henüz ilan yok' ?></h2>
                <p><?= $filtre_var ? 'Filtreleri değiştirip tekrar deneyin.' : 'Kampüsteki ilk ilanı sen ver.' ?></p>
                <a href="<?= $filtre_var ? 'index.php' : 'ilan-olustur.php' ?>" class="btn btn-altin">
                    <?= $filtre_var ? 'Filtreleri Temizle' : 'İlan Ver' ?>
                </a>
            </div>
        <?php else: ?>
            <div class="liste-baslik" aria-hidden="true">
                <span></span><span>İlan Başlığı</span><span>Fiyat</span><span>İlan Tarihi</span>
            </div>
            <div class="ilan-listesi gorunum-galeri" id="ilan-listesi">
                <?php foreach ($ilanlar as $ilan): ?>
                    <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
